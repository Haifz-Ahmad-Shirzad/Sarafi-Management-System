<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Notifications\AppDatabaseNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class SendAolmsDailySummary implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly string $date) {}

    public function uniqueId(): string
    {
        return 'aolms-daily-summary-'.$this->date;
    }

    public function handle(): void
    {
        $lowStock = Product::query()->where('is_active', true)->whereRaw(
            'reorder_level > COALESCE((SELECT SUM(quantity_on_hand) FROM inventory_balances WHERE inventory_balances.product_id = products.id), 0)',
        )->count();
        $expiring = ProductBatch::query()->where('status', 'active')->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $this->date)->whereDate('expiry_date', '<=', Carbon::parse($this->date)->addDays(30))->count();
        $dueDate = Carbon::parse($this->date)->subDays(30)->toDateString();
        $unpaidSales = Sale::query()->where('status', 'posted')->whereDate('document_date', '<=', $dueDate)->whereRaw(
            'total_amount_base > COALESCE((SELECT SUM(total_amount_base) FROM sales_returns WHERE sales_returns.sale_id = sales.id AND sales_returns.status = ?), 0) + COALESCE((SELECT SUM(customer_payment_allocations.amount_base) FROM customer_payment_allocations INNER JOIN payments ON payments.id = customer_payment_allocations.payment_id WHERE customer_payment_allocations.sale_id = sales.id AND payments.status = ?), 0)',
            ['posted', 'posted'],
        )->count();
        $unpaidPurchases = Purchase::query()->where('status', 'posted')->whereDate('document_date', '<=', $dueDate)->whereRaw(
            'total_amount_base > COALESCE((SELECT SUM(total_amount_base) FROM purchase_returns WHERE purchase_returns.purchase_id = purchases.id AND purchase_returns.status = ?), 0) + COALESCE((SELECT SUM(supplier_payment_allocations.amount_base) FROM supplier_payment_allocations INNER JOIN payments ON payments.id = supplier_payment_allocations.payment_id WHERE supplier_payment_allocations.purchase_id = purchases.id AND payments.status = ?), 0)',
            ['posted', 'posted'],
        )->count();
        $eventKey = 'aolms:daily:'.$this->date;

        $recipients = User::query()->whereHas('roles', fn ($query) => $query->whereIn('slug', ['admin', 'manager', 'accountant', 'warehouse_staff']))
            ->whereDoesntHave('notifications', fn ($query) => $query->where('type', AppDatabaseNotification::class)->where('data->event_key', $eventKey))
            ->get();
        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new AppDatabaseNotification([
            'event_key' => $eventKey,
            'title' => 'Atlantic daily operations summary',
            'message' => "{$lowStock} low-stock products; {$expiring} batches expiring within 30 days; {$unpaidSales} sales invoices and {$unpaidPurchases} purchase invoices older than 30 days require balance review.",
            'url' => route('dashboard', absolute: false),
        ]));
    }
}
