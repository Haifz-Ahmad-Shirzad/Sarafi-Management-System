<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class StripeTestCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Sale $sale;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
        $this->actingAs($admin);
        $this->sale = Sale::create([
            'sale_number' => 'TEST-1', 'warehouse_id' => Warehouse::firstOrFail()->id,
            'created_by' => $admin->id, 'document_date' => today(), 'currency_code' => 'AFN',
            'exchange_rate_to_base' => '1', 'subtotal' => '150.50', 'discount_total' => '0',
            'total_amount' => '150.50', 'total_amount_base' => '150.50', 'status' => 'posted',
        ]);
        $this->url = route('business.stripe.show', $this->sale);
        config(['stripe_test.enabled' => true, 'stripe_test.key' => 'sk_test_fake', 'stripe_test.webhook' => 'whsec_fake']);
        $http = \Mockery::mock(ClientInterface::class);
        $http->shouldReceive('request')->andReturnUsing(function ($method, $url, $headers, $params) {
            $expired = str_ends_with($url, '/expire');
            if ($method === 'post' && ! $expired) {
                $this->assertSame(['card'], $params['allowed_payment_method_types']);
                $this->assertArrayNotHasKey('payment_method_types', $params);
                $this->assertSame(15050, $params['line_items'][0]['price_data']['unit_amount']);
                $this->assertSame('afn', $params['line_items'][0]['price_data']['currency']);
                $this->assertSame(DB::table('stripe_test_checkouts')->value('id'), $params['metadata']['attempt']);
            }

            return [json_encode(['id' => 'cs_test_fake', 'object' => 'checkout.session', 'livemode' => false,
                'url' => 'https://checkout.stripe.com/c/pay/test', 'status' => $expired ? 'expired' : 'open']), 200, []];
        });
        ApiRequestor::setHttpClient($http);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);
        parent::tearDown();
    }

    private function notifyStripe(string $type, array $changes = [], bool $valid = true)
    {
        $object = $changes + ['object' => str_starts_with($type, 'payment_intent.') ? 'payment_intent' : 'checkout.session',
            'id' => 'cs_test_fake', 'currency' => 'afn', 'amount_total' => 15050, 'amount' => 15050,
            'metadata' => ['attempt' => DB::table('stripe_test_checkouts')->value('id')],
            'livemode' => false, 'payment_status' => 'paid'];
        $body = json_encode(['object' => 'event', 'type' => $type, 'livemode' => false, 'data' => ['object' => $object]]);
        $t = time();
        $signature = hash_hmac('sha256', $t.'.'.$body, $valid ? 'whsec_fake' : 'bad');

        return $this->call('POST', '/api/stripe-test/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t=$t,v1=$signature", 'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    public function test_signed_payment_is_idempotent_and_isolated_from_real_payments(): void
    {
        $this->get(route('business.sales.index'))->assertSee('Stripe test');
        $this->post($this->url, ['amount' => 1])->assertRedirect('https://checkout.stripe.com/c/pay/test');
        $this->post($this->url)->assertRedirect('https://checkout.stripe.com/c/pay/test');
        $this->assertDatabaseCount('stripe_test_checkouts', 1);
        $this->get($this->url)->assertOk()->assertSee('Pending');
        $type = 'checkout.session.completed';
        $this->notifyStripe($type, [], false)->assertStatus(400);
        foreach ([['amount_total' => 1], ['currency' => 'usd'], ['livemode' => true], ['id' => 'cs_test_other'], ['payment_status' => 'unpaid']] as $change) {
            $this->notifyStripe($type, $change)->assertStatus(400);
        }
        $this->notifyStripe('payment_intent.payment_failed')->assertNoContent();
        $this->actingAs($this->sale->creator)->get($this->url)->assertSee('Declined');
        $this->notifyStripe($type)->assertNoContent();
        $this->notifyStripe($type)->assertNoContent();
        $this->notifyStripe('checkout.session.expired')->assertNoContent();
        $this->actingAs($this->sale->creator)->get($this->url)->assertSee('Test receipt')->assertSee('AFN 0.00');
        $this->post($this->url)->assertStatus(422);
        $this->assertDatabaseCount('customer_payment_allocations', 0);
        $this->assertSame('150.50', $this->sale->fresh()->total_amount);
    }

    public function test_cancellation_requires_expiration_and_return_url_does_not_mark_paid(): void
    {
        $this->post($this->url)->assertRedirect();
        $this->get($this->url.'?back=1')->assertSee('Pending');
        $this->post($this->url.'/cancel')->assertRedirect($this->url);
        $this->get($this->url)->assertSee('Cancelled');
    }

    public function test_feature_flag_test_key_and_permissions_are_enforced(): void
    {
        config(['stripe_test.enabled' => false]);
        $this->post($this->url)->assertNotFound();
        config(['stripe_test.enabled' => true, 'stripe_test.key' => 'sk_live_rejected']);
        $this->post($this->url)->assertStatus(503);
        $this->actingAs(User::factory()->create())->post($this->url)->assertForbidden();
        $this->assertDatabaseCount('stripe_test_checkouts', 0);
    }

    public function test_usd_balance_accounts_for_posted_returns_and_blocks_a_settled_invoice(): void
    {
        $this->sale->forceFill(['currency_code' => 'USD'])->save();
        $record = ['sale_id' => $this->sale->id, 'created_by' => $this->sale->created_by,
            'reason' => 'Test return', 'return_date' => today(), 'status' => 'posted', 'total_amount' => '50.50', 'total_amount_base' => '50.50'];
        DB::table('sales_returns')->insert(['return_number' => 'FIRST'] + $record);
        $this->get($this->url)->assertOk()->assertSee('USD 100.00');
        DB::table('sales_returns')->insert(['return_number' => 'FINAL', 'total_amount' => '100', 'total_amount_base' => '100'] + $record);
        $this->post($this->url)->assertStatus(422);
        $this->assertDatabaseCount('stripe_test_checkouts', 0);
    }
}
