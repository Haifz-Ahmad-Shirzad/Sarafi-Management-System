<?php

namespace Tests\Feature;

use App\Jobs\SendTransactionNotification;
use App\Notifications\AppDatabaseNotification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ApiManagementWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_api_login_returns_a_bearer_token_and_logout_revokes_it(): void
    {
        $user = User::factory()->create(['password' => 'Password-12345']);
        $user->roles()->attach(Role::where('slug', 'cashier')->firstOrFail());

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password-12345',
            'token_name' => 'test-client',
        ])->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.roles.0', 'cashier')
            ->assertJsonFragment(['permissions' => ['customers.view', 'customers.manage', 'transactions.view', 'transactions.manage']]);

        $token = $login->json('token');
        $this->assertIsString($token);
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_requires_authentication_and_enforces_role_permissions(): void
    {
        $this->getJson('/api/v1/customers')->assertUnauthorized();

        $unassigned = User::factory()->create();
        $unassignedToken = $unassigned->createToken('test')->plainTextToken;
        $this->withToken($unassignedToken)->getJson('/api/v1/customers')->assertForbidden();

        $cashier = User::factory()->create();
        $cashier->roles()->attach(Role::where('slug', 'cashier')->firstOrFail());
        $cashierToken = $cashier->createToken('test')->plainTextToken;
        $this->withToken($cashierToken)->getJson('/api/v1/customers')->assertOk();
        $this->withToken($cashierToken)->getJson('/api/v1/users')->assertForbidden();

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
        $adminToken = $admin->createToken('test')->plainTextToken;
        $this->withToken($adminToken)->getJson('/api/v1/users')->assertOk();
        $this->withToken($adminToken)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['stats', 'chart', 'latestTransactions', 'unreadNotifications', 'unreadNotificationsCount']])
            ->assertJsonPath('data.unreadNotificationsCount', 0);

        $admin->notify(new AppDatabaseNotification([
            'title_key' => 'notification_new_exchange',
            'message_key' => 'notification_recorded_message',
            'message_data' => ['reference' => 'EX-TEST', 'customer' => 'Test'],
        ]));
        $this->withToken($adminToken)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.unreadNotificationsCount', 1);
        $this->withToken($adminToken)->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated', 1);
        $this->withToken($adminToken)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.unreadNotificationsCount', 0);
    }

    public function test_api_customer_and_exchange_endpoints_validate_and_return_json(): void
    {
        $cashier = User::factory()->create();
        $cashier->roles()->attach(Role::where('slug', 'cashier')->firstOrFail());
        $token = $cashier->createToken('test')->plainTextToken;
        Queue::fake();

        $this->withToken($token)->postJson('/api/v1/customers', [
            'name' => '',
            'phone' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone']);

        $customerResponse = $this->withToken($token)->postJson('/api/v1/customers', [
            'name' => 'API Customer',
            'phone' => '+93700123456',
            'email' => 'api-customer@example.test',
            'national_id' => 'API-NID-1',
            'date_of_birth' => '1990-04-12',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'API Customer')
            ->assertJsonPath('data.profile.national_id', 'API-NID-1');
        $customerId = $customerResponse->json('data.id');

        $this->withToken($token)->getJson('/api/v1/customers')
            ->assertOk()
            ->assertJsonPath('data.0.id', $customerId)
            ->assertJsonPath('data.0.profile.national_id', 'API-NID-1')
            ->assertJsonStructure(['current_page', 'data', 'total']);

        $this->withToken($token)->postJson('/api/v1/transactions', [
            'customer_id' => $customerId,
            'type' => 'buy',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['from_currency', 'to_currency', 'amount', 'rate', 'status', 'transaction_date']);

        $transactionResponse = $this->withToken($token)->postJson('/api/v1/transactions', [
            'customer_id' => $customerId,
            'type' => 'sell',
            'from_currency' => 'USD',
            'to_currency' => 'AFN',
            'amount' => 100,
            'rate' => 70,
            'fee' => 2,
            'status' => 'completed',
            'transaction_date' => '2026-11-15T10:00:00',
        ])->assertCreated()
            ->assertJsonPath('data.customer.id', $customerId)
            ->assertJsonPath('data.user.id', $cashier->id)
            ->assertJsonPath('data.converted_amount', '7000.00');
        $reference = $transactionResponse->json('data.reference');

        $this->withToken($token)->getJson('/api/v1/transactions?search=API%20Customer&status=completed')
            ->assertOk()
            ->assertJsonPath('data.0.reference', $reference);
        $this->withToken($token)->getJson('/api/v1/customers/'.$customerId)
            ->assertOk()
            ->assertJsonPath('data.id', $customerId)
            ->assertJsonPath('transactions.data.0.reference', $reference);

        $this->withToken($token)->putJson('/api/v1/transactions/'.$transactionResponse->json('data.id'), [
            'customer_id' => $customerId,
            'type' => 'sell',
            'from_currency' => 'USD',
            'to_currency' => 'AFN',
            'amount' => 80,
            'rate' => 70,
            'fee' => 1,
            'status' => 'pending',
            'transaction_date' => '2026-11-15T11:00:00',
        ])->assertOk()
            ->assertJsonPath('data.converted_amount', '5600.00')
            ->assertJsonPath('data.status', 'pending');
        $this->withToken($token)->deleteJson('/api/v1/transactions/'.$transactionResponse->json('data.id'))
            ->assertNoContent();

        $this->withToken($token)->putJson('/api/v1/customers/'.$customerId, [
            'name' => 'Updated API Customer',
            'phone' => '+93700123456',
            'email' => 'api-customer@example.test',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated API Customer');

        $deletable = $this->withToken($token)->postJson('/api/v1/customers', [
            'name' => 'Temporary API Customer',
            'phone' => '+93700987654',
        ])->assertCreated();
        $this->withToken($token)->deleteJson('/api/v1/customers/'.$deletable->json('data.id'))
            ->assertNoContent();
        Queue::assertPushed(SendTransactionNotification::class);
    }

    public function test_api_user_role_updates_are_restricted_to_administrators(): void
    {
        $cashier = User::factory()->create();
        $cashier->roles()->attach(Role::where('slug', 'cashier')->firstOrFail());
        $cashierToken = $cashier->createToken('test')->plainTextToken;
        $target = User::factory()->create();
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $this->withToken($cashierToken)
            ->putJson('/api/v1/users/'.$target->id.'/role', ['role_id' => $adminRole->id])
            ->assertForbidden();

        $admin = User::factory()->create();
        $admin->roles()->attach($adminRole);
        $adminToken = $admin->createToken('test')->plainTextToken;
        $this->withToken($adminToken)
            ->putJson('/api/v1/users/'.$target->id.'/role', ['role_id' => $adminRole->id])
            ->assertOk()
            ->assertJsonPath('data.roles.0.slug', 'admin');

        $this->assertTrue($target->fresh()->hasRole('admin'));
    }
}
