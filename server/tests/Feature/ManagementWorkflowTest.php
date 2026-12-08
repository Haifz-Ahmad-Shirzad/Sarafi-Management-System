<?php

namespace Tests\Feature;

use App\Jobs\SendDailySummaryNotification;
use App\Jobs\SendTransactionNotification;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\ExchangeTransaction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ManagementWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_registration_login_and_logout_do_not_grant_a_management_role(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('register'));
        $this->post('/register', [
            'name' => 'New Account',
            'email' => 'account@example.test',
            'password' => 'Password-12345',
            'password_confirmation' => 'Password-12345',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'account@example.test')->firstOrFail();
        $this->assertGuest();
        $this->assertCount(0, $user->roles);
        $this->assertTrue(password_verify('Password-12345', $user->password));

        $this->post('/login', [
            'email' => 'account@example.test',
            'password' => 'Password-12345',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_customers_transactions_relationships_filters_and_queued_notification_work(): void
    {
        $cashier = User::factory()->create();
        $cashier->roles()->attach(Role::where('slug', 'cashier')->firstOrFail());
        Queue::fake();

        $this->actingAs($cashier)->post(route('customers.store'), [
            'name' => 'Amina Example',
            'phone' => '+93700111222',
            'email' => 'amina@example.test',
            'national_id' => 'NID-2001',
            'date_of_birth' => '1990-04-12',
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::where('phone', '+93700111222')->firstOrFail();
        $this->assertInstanceOf(CustomerProfile::class, $customer->profile);

        $this->post(route('transactions.store'), [
            'customer_id' => $customer->id,
            'type' => 'sell',
            'from_currency' => 'USD',
            'to_currency' => 'AFN',
            'amount' => '100.50',
            'rate' => '70',
            'fee' => '2',
            'status' => 'completed',
            'transaction_date' => '2026-11-15T10:00',
        ])->assertRedirect(route('transactions.index'));

        $transaction = ExchangeTransaction::firstOrFail();
        $this->assertSame($cashier->id, $transaction->user_id);
        $this->assertEquals(7035, (float) $transaction->converted_amount);
        $this->assertTrue($cashier->exchangeTransactions()->whereKey($transaction->id)->exists());
        Queue::assertPushed(SendTransactionNotification::class);

        $this->get(route('transactions.index', ['search' => $customer->name, 'status' => 'completed']))
            ->assertOk()
            ->assertSee($transaction->reference)
            ->assertSee('Amina Example');
        $this->get(route('customers.show', $customer))->assertOk()->assertSee($transaction->reference);
    }

    public function test_roles_and_permissions_block_users_without_access(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('customers.index'))->assertForbidden();
        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
    }

    public function test_public_catalogue_is_readable_but_content_changes_require_admin_access(): void
    {
        $cashier = User::factory()->create();
        $cashier->roles()->attach(Role::where('slug', 'cashier')->firstOrFail());

        $this->get(route('products.index'))->assertOk();
        $this->get(route('products.create'))->assertRedirect(route('login'));
        $this->actingAs($cashier)->get(route('products.create'))->assertForbidden();
    }

    public function test_reports_download_as_pdf_and_excel_compatible_csv(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
        $customer = Customer::create([
            'name' => 'Report Customer',
            'phone' => '+93700999888',
        ]);
        ExchangeTransaction::create([
            'reference' => 'FX-REPORT-001',
            'customer_id' => $customer->id,
            'user_id' => $admin->id,
            'type' => 'buy',
            'from_currency' => 'USD',
            'to_currency' => 'AFN',
            'amount' => 20,
            'rate' => 70,
            'converted_amount' => 1400,
            'fee' => 0,
            'status' => 'completed',
            'transaction_date' => now(),
        ]);

        $pdf = $this->actingAs($admin)->get(route('reports.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="exchange-report.pdf"');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $csv = $this->get(route('reports.excel'))->assertOk();
        $csv->assertHeader('content-disposition', 'attachment; filename=exchange-report.csv');
        ob_start();
        $csv->baseResponse->sendContent();
        $csvContent = ob_get_clean();
        $this->assertStringContainsString('FX-REPORT-001', $csvContent);
    }

    public function test_dashboard_renders_statistics_and_chart_for_an_authorized_user(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Business overview')
            ->assertSee('Monthly sales and purchases')
            ->assertDontSee('Recent exchanges')
            ->assertDontSee('Record exchange')
            ->assertSee('Customers')
            ->assertSee('Reports')
            ->assertSee('Team & access')
            ->assertSee('Website content');
    }

    public function test_public_pages_render_with_the_shared_navigation_and_footer(): void
    {
        foreach (['/', '/about', '/contact', '/products', '/services', '/blog'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('Public navigation')
                ->assertSee('Quick links');
        }
    }

    public function test_locale_switcher_translates_pages_and_sets_document_direction(): void
    {
        foreach ([
            'en' => ['lang' => 'en', 'dir' => 'ltr', 'welcome' => 'Welcome back'],
            'ps' => ['lang' => 'ps-AF', 'dir' => 'rtl', 'welcome' => 'بېرته ښه راغلاست'],
            'fa' => ['lang' => 'fa-AF', 'dir' => 'rtl', 'welcome' => 'خوش آمدید'],
        ] as $locale => $expected) {
            $this->from(route('login'))
                ->get(route('locale.switch', $locale))
                ->assertRedirect(route('login'));

            $this->get(route('login'))
                ->assertOk()
                ->assertSee('<html lang="'.$expected['lang'].'" dir="'.$expected['dir'].'">', false)
                ->assertSee($expected['welcome']);
        }
    }

    public function test_admin_setup_command_grants_permissions_and_daily_summary_queues_a_job(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.test']);
        $this->artisan('sarafi:make-admin', ['email' => $user->email])->assertExitCode(0);

        $user->refresh();
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue($user->hasPermissionTo('users.manage'));

        Queue::fake();
        $this->artisan('sarafi:daily-summary', ['date' => '2026-11-15'])->assertExitCode(0);
        Queue::assertPushed(SendDailySummaryNotification::class, fn (SendDailySummaryNotification $job): bool => $job->date === '2026-11-15');
    }
}
