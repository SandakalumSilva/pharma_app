<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the protected administrator role with all registered permissions.
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $superAdmin = Role::firstOrCreate([
            'name' => 'Super Admin',
            'guard_name' => 'web',
        ]);

        $permissionNames = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->all();

        $superAdmin->syncPermissions($permissionNames);

        $registrar->forgetCachedPermissions();
    }
}
