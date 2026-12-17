<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_sales_report_filters_records_and_exports_pdf_and_xlsx(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
        $customer = Customer::create(['name' => 'Demo Buyer', 'phone' => '0700000999']);
        $warehouse = Warehouse::query()->firstOrFail();
        $today = today()->toDateString();
        Sale::create([
            'sale_number' => 'SAL-REPORT-001', 'customer_id' => $customer->id, 'warehouse_id' => $warehouse->id,
            'created_by' => $admin->id, 'document_date' => $today, 'currency_code' => 'AFN',
            'exchange_rate_to_base' => '1', 'subtotal' => '125.50', 'discount_total' => '0',
            'total_amount' => '125.50', 'total_amount_base' => '125.50', 'status' => 'posted', 'posted_at' => now(),
        ]);
        $this->assertTrue(Sale::query()->where('sale_number', 'SAL-REPORT-001')->exists());
        Sale::create([
            'sale_number' => 'SAL-REPORT-OLD', 'customer_id' => $customer->id, 'warehouse_id' => $warehouse->id,
            'created_by' => $admin->id, 'document_date' => today()->subMonth()->toDateString(), 'currency_code' => 'AFN',
            'exchange_rate_to_base' => '1', 'subtotal' => '90', 'discount_total' => '0',
            'total_amount' => '90', 'total_amount_base' => '90', 'status' => 'posted', 'posted_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('business.reports.index', ['type' => 'sales', 'from' => $today, 'to' => $today]))
            ->assertOk()->assertSee('SAL-REPORT-001')->assertDontSee('SAL-REPORT-OLD')->assertSee('125.50');

        $pdf = $this->get(route('business.reports.pdf', ['type' => 'sales', 'from' => $today, 'to' => $today]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $invoicePdf = $this->get(route('business.sales.invoice.pdf', $sale = Sale::query()->where('sale_number', 'SAL-REPORT-001')->firstOrFail()))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $invoicePdf->getContent());

        $xlsx = $this->get(route('business.reports.excel', ['type' => 'sales', 'from' => $today, 'to' => $today]))
            ->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertSame('PK', substr($xlsx->getContent(), 0, 2));
        $this->assertSame(pack('V', 0x06054B50), substr($xlsx->getContent(), -22, 4));
    }

    public function test_non_administrative_user_cannot_view_financial_reports(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('business.reports.index', ['type' => 'sales']))->assertForbidden();
    }

    public function test_sales_table_applies_validated_server_side_sorting(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
        $warehouse = Warehouse::query()->firstOrFail();
        foreach ([['SAL-SORT-HIGH', '200'], ['SAL-SORT-LOW', '25']] as [$number, $total]) {
            Sale::create([
                'sale_number' => $number, 'warehouse_id' => $warehouse->id, 'created_by' => $admin->id,
                'document_date' => today()->toDateString(), 'currency_code' => 'AFN', 'exchange_rate_to_base' => '1',
                'subtotal' => $total, 'discount_total' => '0', 'total_amount' => $total, 'total_amount_base' => $total,
                'status' => 'posted', 'posted_at' => now(),
            ]);
        }

        $this->actingAs($admin)->get(route('business.sales.index', ['sort' => 'total', 'direction' => 'asc']))
            ->assertOk()->assertSeeInOrder(['SAL-SORT-LOW', 'SAL-SORT-HIGH']);
    }

    public function test_sales_pagination_keeps_search_status_and_stable_order_for_equal_dates(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
        $warehouse = Warehouse::firstOrFail();
        foreach (range(1, 18) as $i) {
            Sale::create([
                'sale_number' => $i === 18 ? 'OTHER-18' : sprintf('PAGE-%02d', $i),
                'warehouse_id' => $warehouse->id, 'created_by' => $admin->id,
                'document_date' => today(), 'currency_code' => 'AFN', 'exchange_rate_to_base' => '1',
                'subtotal' => '10', 'discount_total' => '0', 'total_amount' => '10', 'total_amount_base' => '10',
                'status' => $i === 17 ? 'draft' : 'posted',
            ]);
        }

        $params = ['search' => 'PAGE-', 'status' => 'posted', 'sort' => 'date', 'direction' => 'asc'];
        $first = $this->actingAs($admin)->get(route('business.sales.index', $params))
            ->assertOk()->assertSeeInOrder(['PAGE-01', 'PAGE-15'])->assertDontSee('PAGE-16');
        $next = $first->viewData('records')->nextPageUrl();
        $this->assertNotNull($next);
        $first->assertSee($next);
        parse_str(parse_url($next, PHP_URL_QUERY), $query);
        $this->assertEquals($params + ['page' => '2'], $query);
        $this->get($next)->assertOk()->assertSee('PAGE-16')
            ->assertDontSee('PAGE-15')->assertDontSee('PAGE-17')->assertDontSee('OTHER-18');
    }
}
