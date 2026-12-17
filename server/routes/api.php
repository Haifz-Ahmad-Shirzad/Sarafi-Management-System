<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExchangeTransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StripeTestController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/auth/login', [AuthenticatedSessionController::class, 'apiStore'])
        ->middleware('throttle:6,1')
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthenticatedSessionController::class, 'apiUser'])->name('auth.me');
        Route::post('/auth/logout', [AuthenticatedSessionController::class, 'apiDestroy'])->name('auth.logout');

        Route::get('/dashboard', DashboardController::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::middleware('permission:customers.view')->group(function (): void {
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        });
        Route::middleware('permission:customers.manage')->group(function (): void {
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        });

        Route::middleware('permission:transactions.view')->group(function (): void {
            Route::get('/transactions', [ExchangeTransactionController::class, 'index'])->name('transactions.index');
            Route::get('/transactions/{transaction}', [ExchangeTransactionController::class, 'show'])->name('transactions.show');
        });
        Route::middleware('permission:transactions.manage')->group(function (): void {
            Route::post('/transactions', [ExchangeTransactionController::class, 'store'])->name('transactions.store');
            Route::put('/transactions/{transaction}', [ExchangeTransactionController::class, 'update'])->name('transactions.update');
            Route::delete('/transactions/{transaction}', [ExchangeTransactionController::class, 'destroy'])->name('transactions.destroy');
        });

        Route::middleware('permission:reports.view')->prefix('reports')->name('reports.')->group(function (): void {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/pdf', [ReportController::class, 'pdf'])->name('pdf');
            Route::get('/excel', [ReportController::class, 'excel'])->name('excel');
        });

        Route::middleware(['role:admin', 'permission:users.manage'])->group(function (): void {
            Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
            Route::put('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');
        });

        Route::post('/notifications/read-all', function (Request $request) {
            $updated = $request->user()->unreadNotifications()->update(['read_at' => now()]);

            return response()->json(['updated' => $updated]);
        })->name('notifications.read-all');
    });
});

Route::post('/stripe-test/webhook', [StripeTestController::class, 'webhook']);
