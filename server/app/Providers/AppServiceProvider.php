<?php

namespace App\Providers;

use App\Models\Product;
use App\Policies\ProductPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::before(fn ($user) => $user->hasRole('admin') ? true : null);

        foreach ([
            'dashboard.view', 'catalog.view', 'catalog.manage', 'parties.view', 'parties.manage',
            'imports.view', 'imports.manage', 'purchasing.view', 'purchasing.manage',
            'inventory.view', 'inventory.manage', 'sales.view', 'sales.manage',
            'finance.view', 'finance.manage', 'reports.view', 'users.manage', 'content.manage',
            'customers.view', 'customers.manage', 'transactions.view', 'transactions.manage',
        ] as $permission) {
            Gate::define($permission, fn ($user): bool => $user->hasPermissionTo($permission));
        }
    }
}
