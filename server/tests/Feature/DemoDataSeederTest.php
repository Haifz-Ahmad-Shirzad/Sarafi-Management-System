<?php

namespace Tests\Feature;

use App\Models\CustomsRecord;
use App\Models\GoodsReceipt;
use App\Models\ImportOrder;
use App\Models\InventoryBalance;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_aolms_demo_seed_creates_fictional_end_to_end_business_data_and_is_safe_to_repeat(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrator = User::factory()->create();
        $administrator->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(1, ImportOrder::query()->where('notes', 'AOLMS-DEMO-IMPORT-001')->count());
        $this->assertSame(1, Product::query()->where('sku', 'DEMO-ATL-5W30')->count());
        $this->assertSame(1, CustomsRecord::query()->where('record_number', 'DEMO-CUS-001')->count());
        $this->assertSame(1, GoodsReceipt::query()->where('status', 'posted')->count());
        $this->assertSame(1, Purchase::query()->where('status', 'posted')->count());
        $this->assertSame(1, PurchaseReturn::query()->where('status', 'posted')->count());
        $this->assertSame(1, Sale::query()->where('status', 'posted')->count());
        $this->assertSame(1, SalesReturn::query()->where('status', 'posted')->count());
        $this->assertSame(2, Payment::query()->where('status', 'posted')->count());
        $this->assertGreaterThan(0, InventoryBalance::query()->sum('quantity_on_hand'));
        $this->assertDatabaseCount('exchange_transactions', 0);
    }

    public function test_demo_seed_does_not_create_users_or_business_records_without_an_administrator(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('suppliers', 0);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('import_orders', 0);
        $this->assertDatabaseCount('exchange_transactions', 0);
    }
}
