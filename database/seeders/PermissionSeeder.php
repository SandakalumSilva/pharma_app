<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Permissions for the routes currently implemented by the application.
     *
     * @var array<string, list<string>>
     */
    private const PERMISSIONS = [
        // Dashboard
        'dashboard' => ['view'],

        // Branch Management
        'branches' => ['view', 'create', 'edit', 'delete'],

        // Medicines & Products
        'categories' => ['view', 'create', 'edit', 'delete'],
        'products' => ['view', 'create', 'edit', 'delete'],
        'units' => ['view', 'create', 'edit', 'delete'],

        // Customer & Supplier Management
        'customers' => ['view', 'create', 'edit', 'delete'],
        'suppliers' => ['view', 'create', 'edit', 'delete'],

        // Purchase Management
        'purchases' => ['view', 'create', 'edit', 'delete'],
        'product_batches' => ['view'],

        // Inventory
        'inventory' => ['view', 'create', 'edit', 'delete'],

        // POS & Sales
        'sales' => ['view', 'create', 'edit', 'delete'],

        // Stock Transfers
        'stock_transfers' => ['view', 'create', 'edit', 'delete'],

        // Returns
        'returns' => ['view', 'create', 'edit', 'delete'],

        // User & Role Management
        'roles' => ['view', 'create', 'edit', 'delete'],
        'users' => ['view', 'create', 'edit', 'delete'],

        // Activity Log
        'activitylog' => ['view'],

        // Settings
        'settings' => ['view', 'edit'],
    ];

    /**
     * Seed the application's permissions without removing existing ones.
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $module => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$module}.{$action}",
                    'guard_name' => 'web',
                ]);
            }
        }

        $registrar->forgetCachedPermissions();
    }
}
