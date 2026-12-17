<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BusinessCatalogController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessReportController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomsRecordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExchangeTransactionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StripeTestController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Home
|--------------------------------------------------------------------------
*/

Route::view('/', 'pages.index')->name('home');

Route::view('/index', 'pages.index')->name('home.alias');

Route::get('/locale/{locale}', function (string $locale, Request $request) {
    abort_unless(in_array($locale, ['en', 'ps', 'fa'], true), 404);
    $request->session()->put('locale', $locale);

    $previousUrl = url()->previous();
    if (parse_url($previousUrl, PHP_URL_HOST) !== $request->getHost()) {
        return redirect()->route('home');
    }

    return redirect()->to($previousUrl);
})->name('locale.switch');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::redirect('/auth/login', '/login');
Route::redirect('/auth/signup', '/register')->name('signup');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')->name('dashboard');
    Route::post('/notifications/read-all', function (Request $request) {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', __('ui.notification_read_success'));
    })->name('notifications.read-all');

    Route::middleware('permission:customers.manage')->group(function (): void {
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });
    Route::get('/customers', [CustomerController::class, 'index'])
        ->middleware('permission:customers.view')->name('customers.index');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])
        ->middleware('permission:customers.view')->name('customers.show');

    Route::middleware('permission:transactions.manage')->group(function (): void {
        Route::get('/transactions/create', [ExchangeTransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [ExchangeTransactionController::class, 'store'])->name('transactions.store');
        Route::get('/transactions/{transaction}/edit', [ExchangeTransactionController::class, 'edit'])->name('transactions.edit');
        Route::put('/transactions/{transaction}', [ExchangeTransactionController::class, 'update'])->name('transactions.update');
        Route::delete('/transactions/{transaction}', [ExchangeTransactionController::class, 'destroy'])->name('transactions.destroy');
    });
    Route::get('/transactions', [ExchangeTransactionController::class, 'index'])
        ->middleware('permission:transactions.view')->name('transactions.index');
    Route::get('/transactions/{transaction}', [ExchangeTransactionController::class, 'show'])
        ->middleware('permission:transactions.view')->name('transactions.show');

    Route::middleware('permission:reports.view')->prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/pdf', [ReportController::class, 'pdf'])->name('pdf');
        Route::get('/excel', [ReportController::class, 'excel'])->name('excel');
    });

    Route::middleware(['role:admin', 'permission:users.manage'])->group(function (): void {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::put('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');
    });
});

/*
|--------------------------------------------------------------------------
| Informational Pages
|--------------------------------------------------------------------------
*/

Route::get('/about', [AboutController::class, 'index'])
    ->name('about');

Route::get('/contact', [ContactController::class, 'index'])
    ->name('contact');

/*
|--------------------------------------------------------------------------
| Resource Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'permission:catalog.manage'])->group(function (): void {
    Route::resource('products', ProductController::class)->except(['index', 'show']);
    Route::post('/products/{product}/conversions', [ProductController::class, 'storeConversion'])->name('products.conversions.store');
    Route::put('/products/{product}/conversions/{conversion}', [ProductController::class, 'updateConversion'])->name('products.conversions.update');
    Route::delete('/products/{product}/conversions/{conversion}', [ProductController::class, 'destroyConversion'])->name('products.conversions.destroy');
});

Route::middleware(['auth', 'permission:content.manage'])->group(function (): void {
    Route::resource('services', ServicesController::class)->except(['index', 'show']);
    Route::resource('blog', BlogController::class)->except(['index', 'show']);
});

Route::resource('products', ProductController::class)->only(['index', 'show']);
Route::resource('services', ServicesController::class)->only(['index', 'show']);
Route::resource('blog', BlogController::class)->only(['index', 'show']);

Route::middleware('auth')->prefix('business')->name('business.')->group(function (): void {
    Route::middleware(['permission:sales.view', 'permission:finance.manage'])->prefix('sales/{sale}/stripe-test')->name('stripe.')->group(function (): void {
        Route::get('/', [StripeTestController::class, 'show'])->name('show');
        Route::post('/', [StripeTestController::class, 'start'])->middleware('throttle:10,1')->name('start');
        Route::post('/cancel', [StripeTestController::class, 'cancel'])->name('cancel');
    });
    Route::middleware('permission:sales.manage')->prefix('returns/sales')->name('returns.sales.')->group(function (): void {
        Route::get('/', [ReturnController::class, 'sales'])->name('index');
        Route::post('/', [ReturnController::class, 'storeSales'])->name('store');
    });
    Route::middleware('permission:purchasing.manage')->prefix('returns/purchases')->name('returns.purchases.')->group(function (): void {
        Route::get('/', [ReturnController::class, 'purchases'])->name('index');
        Route::post('/', [ReturnController::class, 'storePurchases'])->name('store');
    });
    Route::middleware('permission:inventory.manage')->group(function (): void {
        Route::get('/adjustments', [StockAdjustmentController::class, 'index'])->name('adjustments.index');
        Route::post('/adjustments', [StockAdjustmentController::class, 'store'])->name('adjustments.store');
        Route::post('/quarantine/{batch}/release', [StockAdjustmentController::class, 'releaseQuarantine'])->name('quarantine.release');
        Route::post('/quarantine/{batch}/discard', [StockAdjustmentController::class, 'discardQuarantine'])->name('quarantine.discard');
    });
    Route::middleware('permission:imports.manage')->group(function (): void {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    });
    Route::middleware('permission:catalog.manage')->prefix('catalog')->name('catalog.')->group(function (): void {
        Route::get('/{entity}', [BusinessCatalogController::class, 'index'])->name('index');
        Route::post('/{entity}', [BusinessCatalogController::class, 'store'])->name('store');
        Route::put('/{entity}/{record}', [BusinessCatalogController::class, 'update'])->name('update');
        Route::delete('/{entity}/{record}', [BusinessCatalogController::class, 'destroy'])->name('destroy');
    });
    Route::middleware('permission:reports.view')->prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/{type?}', [BusinessReportController::class, 'index'])->name('index');
        Route::get('/{type}/pdf', [BusinessReportController::class, 'pdf'])->name('pdf');
        Route::get('/{type}/excel', [BusinessReportController::class, 'excel'])->name('excel');
    });
    Route::get('/imports', [BusinessController::class, 'imports'])->middleware('permission:imports.view')->name('imports.index');
    Route::post('/imports', [BusinessController::class, 'storeImport'])->middleware('permission:imports.manage')->name('imports.store');
    Route::get('/shipments', [BusinessController::class, 'shipments'])->middleware('permission:imports.view')->name('shipments.index');
    Route::post('/shipments', [BusinessController::class, 'storeShipment'])->middleware('permission:imports.manage')->name('shipments.store');
    Route::post('/customs-records', [CustomsRecordController::class, 'store'])->middleware('permission:imports.manage')->name('customs.store');
    Route::get('/receipts', [BusinessController::class, 'receipts'])->middleware('permission:imports.view')->name('receipts.index');
    Route::post('/receipts', [BusinessController::class, 'storeReceipt'])->middleware('permission:imports.manage')->name('receipts.store');
    Route::post('/receipts/{receipt}/post', [BusinessController::class, 'postReceipt'])->middleware('permission:imports.manage')->name('receipts.post');
    Route::get('/landed-costs', [BusinessController::class, 'landedCosts'])->middleware('permission:imports.view')->name('landed-costs.index');
    Route::post('/landed-costs', [BusinessController::class, 'storeShipmentExpense'])->middleware('permission:imports.manage')->name('landed-costs.store');
    Route::post('/landed-costs/{expense}/allocate', [BusinessController::class, 'allocateLandedCost'])->middleware('permission:imports.manage')->name('landed-costs.allocate');
    Route::get('/sales', [BusinessController::class, 'sales'])->middleware('permission:sales.view')->name('sales.index');
    Route::get('/sales/{sale}/invoice.pdf', [BusinessReportController::class, 'invoicePdf'])->middleware('permission:sales.view')->name('sales.invoice.pdf');
    Route::post('/sales', [BusinessController::class, 'storeSale'])->middleware('permission:sales.manage')->name('sales.store');
    Route::get('/inventory', [BusinessController::class, 'inventory'])->middleware('permission:inventory.view')->name('inventory.index');
    Route::get('/payments', [BusinessController::class, 'payments'])->middleware('permission:finance.view')->name('payments.index');
    Route::post('/payments/customer', [BusinessController::class, 'storeCustomerPayment'])->middleware('permission:finance.manage')->name('payments.customer.store');
    Route::post('/payments/supplier', [BusinessController::class, 'storeSupplierPayment'])->middleware('permission:finance.manage')->name('payments.supplier.store');
    Route::get('/expenses', [BusinessController::class, 'expenses'])->middleware('permission:finance.view')->name('expenses.index');
    Route::post('/expenses', [BusinessController::class, 'storeExpense'])->middleware('permission:finance.manage')->name('expenses.store');
});

Route::resource('Test', TestController::class)->only(['index', 'show', 'update']);
