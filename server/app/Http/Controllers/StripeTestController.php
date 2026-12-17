<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeTestController extends Controller
{
    private function client(): StripeClient
    {
        abort_unless(config('stripe_test.enabled') === true, 404);
        $key = (string) config('stripe_test.key');
        abort_unless(str_starts_with($key, 'sk_test_') && str_starts_with((string) config('stripe_test.webhook'), 'whsec_'), 503);

        return new StripeClient($key);
    }

    private function attempts(Sale $sale)
    {
        return DB::table('stripe_test_checkouts')->where('sale_id', $sale->id);
    }

    private function remaining(Sale $sale): int
    {
        abort_unless($sale->status === 'posted' && in_array($sale->currency_code, ['USD', 'AFN'], true), 422);
        $returns = $sale->returns()->where('status', 'posted')->sum('total_amount');
        $allocated = $sale->paymentAllocations()->whereHas('payment', fn ($q) => $q->where('status', 'posted'))->sum('amount');
        $due = bcsub(bcsub($sale->total_amount, (string) $returns, 2), (string) $allocated, 2);
        $paid = $this->attempts($sale)->where('status', 'paid')->sum('minor');

        return max(0, (int) bcmul($due, '100', 0) - (int) $paid);
    }

    public function show(Sale $sale)
    {
        $this->client();
        $remaining = $this->remaining($sale);
        $history = $this->attempts($sale)->latest()->get();
        $open = $history->first(fn ($row) => in_array($row->status, ['pending', 'declined'], true));

        return view('business.stripe-test', compact('sale', 'remaining', 'history', 'open'));
    }

    public function start(Sale $sale)
    {
        $client = $this->client();
        $row = DB::transaction(function () use ($sale) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);
            $minor = $this->remaining($sale);
            abort_unless($minor > 0 && $minor <= 99999999, 422);
            $current = $this->attempts($sale)->whereIn('status', ['pending', 'declined'])->first();
            if ($current) {
                abort_if($current->minor != $minor || $current->currency !== strtolower($sale->currency_code), 409);

                return $current;
            }
            $id = (string) Str::uuid();
            DB::table('stripe_test_checkouts')->insert([
                'id' => $id, 'sale_id' => $sale->id, 'user_id' => auth()->id(),
                'minor' => $minor, 'currency' => strtolower($sale->currency_code),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $this->attempts($sale)->where('id', $id)->first();
        });
        $url = route('business.stripe.show', $sale);
        try {
            $session = $row->session_id
                ? $client->checkout->sessions->retrieve($row->session_id)
                : $client->checkout->sessions->create([
                    'mode' => 'payment', 'allowed_payment_method_types' => ['card'],
                    'success_url' => $url, 'cancel_url' => $url.'?back=1',
                    'metadata' => ['attempt' => $row->id],
                    'payment_intent_data' => ['metadata' => ['attempt' => $row->id]],
                    'line_items' => [['quantity' => 1, 'price_data' => [
                        'currency' => $row->currency, 'unit_amount' => $row->minor,
                        'product_data' => ['name' => 'Atlantic test invoice '.$sale->id],
                    ]]],
                ], ['idempotency_key' => $row->id]);
        } catch (ApiErrorException $e) {
            if (! $row->session_id && $e->getHttpStatus() === 400) {
                $this->attempts($sale)->where('id', $row->id)->whereNull('session_id')->update(['status' => 'failed', 'updated_at' => now()]);
            }

            return redirect($url)->with('stripe_error', 'Checkout unavailable. Check the test credentials, currency and amount.');
        }
        abort_unless($session->livemode === false && str_starts_with($session->id, 'cs_test_'), 502);
        $this->attempts($sale)->where('id', $row->id)->whereNull('session_id')->update(['session_id' => $session->id, 'updated_at' => now()]);
        if ($session->status !== 'open') {
            return redirect($url)->with('stripe_error', 'Waiting for the signed Stripe notification. Refresh shortly.');
        }
        abort_unless(str_starts_with((string) $session->url, 'https://checkout.stripe.com/'), 502);

        return redirect()->away($session->url);
    }

    public function cancel(Sale $sale)
    {
        $client = $this->client();
        $row = $this->attempts($sale)->whereIn('status', ['pending', 'declined'])->whereNotNull('session_id')->firstOrFail();
        try {
            $session = $client->checkout->sessions->expire($row->session_id);
        } catch (ApiErrorException $e) {
            return back()->with('stripe_error', 'Unable to expire this checkout. Refresh to check its status.');
        }
        abort_unless($session->livemode === false && $session->status === 'expired' && $session->id === $row->session_id, 502);
        $this->attempts($sale)->where('id', $row->id)->whereIn('status', ['pending', 'declined', 'expired'])->update(['status' => 'cancelled', 'updated_at' => now()]);

        return to_route('business.stripe.show', $sale);
    }

    public function webhook(Request $request)
    {
        $this->client();
        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), config('stripe_test.webhook'));
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            abort(400);
        }
        abort_unless($event->livemode === false, 400);
        $object = $event->data->object;
        $id = $object->metadata->attempt ?? null;
        $status = match ($event->type) {
            'checkout.session.completed' => 'paid',
            'checkout.session.expired' => 'expired',
            'payment_intent.payment_failed' => 'declined',
            default => null,
        };
        if (! $status || ! Str::isUuid($id)) {
            return response()->noContent();
        }
        DB::transaction(function () use ($id, $status, $object) {
            $query = DB::table('stripe_test_checkouts')->where('id', $id);
            $row = (clone $query)->lockForUpdate()->first();
            if (! $row || ! in_array($row->status, ['pending', 'declined'], true)) {
                return;
            }
            abort_unless($object->livemode === false && $object->currency === $row->currency, 400);
            if ($status === 'declined') {
                abort_unless($object->amount === (int) $row->minor, 400);
            } else {
                abort_if(! $row->session_id, 503);
                abort_unless($object->id === $row->session_id && $object->amount_total === (int) $row->minor, 400);
                abort_if($status === 'paid' && $object->payment_status !== 'paid', 400);
            }
            $query->update(['status' => $status, 'updated_at' => now(), 'paid_at' => $status === 'paid' ? now() : null]);
        });

        return response()->noContent();
    }
}
