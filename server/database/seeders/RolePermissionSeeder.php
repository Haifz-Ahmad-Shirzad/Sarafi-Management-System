<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionDefinitions = [
            'dashboard.view' => 'View the business dashboard',
            'catalog.view' => 'View the product catalog',
            'catalog.manage' => 'Manage products, categories, brands, and units',
            'parties.view' => 'View customers and suppliers',
            'parties.manage' => 'Manage customers and suppliers',
            'imports.view' => 'View import orders, shipments, and receipts',
            'imports.manage' => 'Manage import orders, shipments, and receipts',
            'purchasing.view' => 'View purchases and purchase returns',
            'purchasing.manage' => 'Manage purchases and purchase returns',
            'inventory.view' => 'View inventory and stock movements',
            'inventory.manage' => 'Manage inventory and adjustments',
            'sales.view' => 'View sales and sales returns',
            'sales.manage' => 'Manage sales and sales returns',
            'finance.view' => 'View payments and expenses',
            'finance.manage' => 'Manage payments and expenses',
            'reports.view' => 'View and export reports',
            'users.manage' => 'Manage user roles and access',
            'content.manage' => 'Manage public website content',
            'customers.view' => 'View legacy customer records',
            'customers.manage' => 'Manage legacy customer records',
            'transactions.view' => 'View legacy transactions',
            'transactions.manage' => 'Manage legacy transactions',
        ];

        foreach ($permissionDefinitions as $slug => $name) {
            Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        foreach ([
            'admin' => 'Administrator',
            'manager' => 'Manager',
            'accountant' => 'Accountant',
            'warehouse_staff' => 'Warehouse Staff',
            'sales_staff' => 'Sales Staff',
            'cashier' => 'Legacy Cashier',
        ] as $slug => $name) {
            Role::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $permissions = Permission::query()->pluck('id', 'slug');
        $matrix = [
            'admin' => $permissions->values()->all(),
            'manager' => $permissions->except(['users.manage'])->values()->all(),
            'accountant' => $permissions->only([
                'dashboard.view', 'parties.view', 'imports.view', 'purchasing.view', 'sales.view',
                'finance.view', 'finance.manage', 'reports.view',
            ])->values()->all(),
            'warehouse_staff' => $permissions->only([
                'dashboard.view', 'catalog.view', 'imports.view', 'imports.manage', 'purchasing.view',
                'inventory.view', 'inventory.manage',
            ])->values()->all(),
            'sales_staff' => $permissions->only([
                'dashboard.view', 'catalog.view', 'parties.view', 'parties.manage', 'sales.view', 'sales.manage',
                'finance.view', 'finance.manage', 'reports.view', 'customers.view', 'customers.manage',
                'transactions.view', 'transactions.manage',
            ])->values()->all(),
            'cashier' => $permissions->only([
                'customers.view', 'customers.manage', 'transactions.view', 'transactions.manage',
            ])->values()->all(),
        ];

        foreach ($matrix as $slug => $permissionIds) {
            Role::query()->where('slug', $slug)->firstOrFail()->permissions()->sync($permissionIds);
        }
    }
}
