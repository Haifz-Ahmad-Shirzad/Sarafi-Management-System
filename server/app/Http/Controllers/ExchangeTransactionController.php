<?php

namespace App\Http\Controllers;

use App\Jobs\SendTransactionNotification;
use App\Models\Customer;
use App\Models\ExchangeTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExchangeTransactionController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:completed,pending,cancelled'],
            'type' => ['nullable', 'in:buy,sell'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:transaction_date,reference,amount,status'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        $transactions = ExchangeTransaction::with(['customer', 'user'])
            ->filter($filters)
            ->paginate(15)
            ->withQueryString();

        if ($request->is('api/*')) {
            return response()->json($transactions);
        }

        return view('transactions.index', compact('transactions', 'filters'));
    }

    public function create(): View
    {
        return view('transactions.create', [
            'transaction' => new ExchangeTransaction(['transaction_date' => now()]),
            'customers' => Customer::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request);
        $data['reference'] = 'FX-'.Str::upper((string) Str::ulid());
        $data['user_id'] = $request->user()->id;
        $data['from_currency'] = strtoupper($data['from_currency']);
        $data['to_currency'] = strtoupper($data['to_currency']);
        $data['converted_amount'] = round((float) $data['amount'] * (float) $data['rate'], 2);

        $transaction = ExchangeTransaction::create($data);
        SendTransactionNotification::dispatch($transaction->id);

        if ($request->is('api/*')) {
            return response()->json(['data' => $transaction->load(['customer', 'user'])], 201);
        }

        return redirect()->route('transactions.index')->with('success', __('ui.exchange_recorded'));
    }

    public function show(Request $request, ExchangeTransaction $transaction): View|JsonResponse
    {
        $transaction->load(['customer', 'user']);

        if ($request->is('api/*')) {
            return response()->json(['data' => $transaction]);
        }

        return view('transactions.show', compact('transaction'));
    }

    public function edit(ExchangeTransaction $transaction): View
    {
        return view('transactions.edit', [
            'transaction' => $transaction,
            'customers' => Customer::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ExchangeTransaction $transaction): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request);
        $data['from_currency'] = strtoupper($data['from_currency']);
        $data['to_currency'] = strtoupper($data['to_currency']);
        $data['converted_amount'] = round((float) $data['amount'] * (float) $data['rate'], 2);
        $transaction->update($data);

        if ($request->is('api/*')) {
            return response()->json(['data' => $transaction->fresh(['customer', 'user'])]);
        }

        return redirect()->route('transactions.index')->with('success', __('ui.exchange_updated'));
    }

    public function destroy(Request $request, ExchangeTransaction $transaction): RedirectResponse|JsonResponse
    {
        $transaction->delete();

        if ($request->is('api/*')) {
            return response()->json(status: 204);
        }

        return redirect()->route('transactions.index')->with('success', __('ui.exchange_deleted'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'type' => ['required', 'in:buy,sell'],
            'from_currency' => ['required', 'string', 'size:3', 'alpha'],
            'to_currency' => ['required', 'string', 'size:3', 'alpha', 'different:from_currency'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'rate' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'status' => ['required', 'in:completed,pending,cancelled'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['fee'] = (float) ($data['fee'] ?? 0);

        if (round((float) $data['amount'] * (float) $data['rate'], 2) > 9999999999999.99) {
            throw ValidationException::withMessages([
                'rate' => 'The converted amount is too large to store.',
            ]);
        }

        return $data;
    }
}
