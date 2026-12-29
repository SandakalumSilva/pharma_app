<?php

namespace Tests\Feature;

use App\Interfaces\RoleInterface;
use App\Models\Branch;
use App\Models\User;
use App\Models\UserBranch;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PermissionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const SEEDED_PERMISSIONS = [
        'dashboard.view',
        'branches.view',
        'branches.create',
        'branches.edit',
        'branches.delete',
        'roles.view',
        'roles.create',
        'roles.edit',
        'roles.delete',
        'settings.view',
        'settings.edit',
    ];

    public function test_permission_seeder_is_idempotent_and_preserves_existing_data(): void
    {
        $this->seed(PermissionSeeder::class);

        Permission::create(['name' => 'custom.permission', 'guard_name' => 'web']);
        $pharmacist = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $pharmacist->syncPermissions(['dashboard.view']);

        $this->seed(PermissionSeeder::class);
        $this->seed(PermissionSeeder::class);

        $this->assertSame(12, Permission::count());
        $this->assertSame(1, Permission::where('name', 'dashboard.view')->count());
        $this->assertDatabaseHas('permissions', ['name' => 'custom.permission', 'guard_name' => 'web']);
        $this->assertTrue($pharmacist->fresh()->hasPermissionTo('dashboard.view'));
        $this->assertFalse($pharmacist->fresh()->hasPermissionTo('roles.delete'));
    }

    public function test_database_seeder_runs_in_order_and_assigns_super_admin_to_administrator(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@pharma.com')->count());
        $admin = User::where('email', 'admin@pharma.com')->firstOrFail();
        $this->assertTrue($admin->hasRole('Super Admin'));

        $superAdmin = Role::findByName('Super Admin', 'web');
        foreach (self::SEEDED_PERMISSIONS as $permission) {
            $this->assertTrue($superAdmin->hasPermissionTo($permission), "Super Admin should have {$permission}");
        }

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('branch.all'))->assertOk();
        $this->actingAs($admin)->get(route('roles.index'))->assertOk();
        $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('roles.data'))
            ->assertOk();
    }

    public function test_can_middleware_blocks_unauthorized_direct_requests_to_all_protected_routes(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, AdminUserSeeder::class]);

        $user = User::factory()->create();
        $branch = Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);
        $role = Role::create(['name' => 'Cashier', 'guard_name' => 'web']);

        $this->actingAs($user)->get(route('dashboard'))->assertStatus(403);

        $this->actingAs($user)->get(route('branch.all'))->assertStatus(403);
        $this->actingAs($user)->post(route('branch.add'), [])->assertStatus(403);
        $this->actingAs($user)->get(route('branch.edit', $branch))->assertStatus(403);
        $this->actingAs($user)->put(route('branch.update', $branch), [])->assertStatus(403);
        $this->actingAs($user)->get(route('branch.delete', $branch))->assertStatus(403);

        $this->actingAs($user)->get(route('roles.index'))->assertStatus(403);
        $this->actingAs($user)->get(route('roles.data'))->assertStatus(403);
        $this->actingAs($user)->post(route('roles.store'), [])->assertStatus(403);
        $this->actingAs($user)->get(route('roles.edit', $role))->assertStatus(403);
        $this->actingAs($user)->get(route('roles.show', $role))->assertStatus(403);
        $this->actingAs($user)->put(route('roles.update', $role), [])->assertStatus(403);
        $this->actingAs($user)->delete(route('roles.destroy', $role))->assertStatus(403);
    }

    public function test_can_middleware_authorizes_only_actions_granted_through_assigned_role(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $role = Role::create(['name' => 'Branch Viewer', 'guard_name' => 'web']);
        $role->syncPermissions(['branches.view']);
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)->get(route('branch.all'))->assertOk();
        $this->actingAs($user)->post(route('branch.add'), [])->assertStatus(403);

        $role->syncPermissions(['branches.view', 'branches.create']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)
            ->post(route('branch.add'), [
                'name' => 'North Branch',
                'code' => 'BR-002',
                'phone' => '0300123456',
                'city' => 'Islamabad',
                'is_active' => '1',
            ])
            ->assertCreated();
        $this->actingAs($user)->get(route('branch.delete', 1))->assertStatus(403);
        $this->actingAs($user)->get(route('roles.index'))->assertStatus(403);
    }

    public function test_sidebar_gates_only_branch_and_role_items_with_permissions(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('profile.edit'))->assertOk();

        $response->assertDontSee('href="'.route('branch.all').'"', false);
        $response->assertDontSee('href="'.route('roles.index').'"', false);
        $response->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('Medicines & Products', false)
            ->assertSee('Categories')
            ->assertSee('Products')
            ->assertSee('Unit Management')
            ->assertSee('Customer Management')
            ->assertSee('Supplier Management')
            ->assertSee('Batch Purchase')
            ->assertSee('href="#inventory"', false)
            ->assertSee('href="#sales"', false)
            ->assertSee('href="#transfers"', false)
            ->assertSee('href="#returns"', false)
            ->assertSee('href="#reports"', false)
            ->assertSee('Users')
            ->assertSee('Activity Log')
            ->assertSee('href="'.route('settings.index').'"', false);

        $user->givePermissionTo(['branches.view', 'roles.view']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('href="'.route('branch.all').'"', false)
            ->assertSee('href="'.route('roles.index').'"', false);
    }

    public function test_role_management_dynamically_displays_all_seeded_permissions(): void
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class]);

        $user = User::factory()->create();
        $user->assignRole(Role::findByName('Super Admin', 'web'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $response = $this->actingAs($user)->get(route('roles.index'))->assertOk();

        foreach (self::SEEDED_PERMISSIONS as $permission) {
            $response->assertSee($permission);
        }

        $expected = self::SEEDED_PERMISSIONS;
        sort($expected);

        $this->assertSame(
            $expected,
            app(RoleInterface::class)
                ->getGroupedPermissions()
                ->flatten()
                ->pluck('name')
                ->sort()
                ->values()
                ->all(),
        );
    }

    public function test_user_branch_assignment_restrictions_remain_intact(): void
    {
        $this->assertTrue(Schema::hasTable('user_branches'));

        $user = User::factory()->create();
        $branch = Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        UserBranch::forceCreate([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
        ]);

        $this->assertDatabaseHas('user_branches', [
            'user_id' => $user->id,
            'branch_id' => $branch->id,
        ]);

        $this->expectException(QueryException::class);

        UserBranch::forceCreate([
            'user_id' => $user->id,
            'branch_id' => 999999,
        ]);
    }

    public function test_permission_and_role_seeders_preserve_existing_role_assignments(): void
    {
        $this->seed(PermissionSeeder::class);

        $manager = Role::create(['name' => 'Manager', 'guard_name' => 'web']);
        $manager->syncPermissions(['branches.view', 'roles.view']);

        $this->seed([PermissionSeeder::class, RoleSeeder::class]);

        $this->assertSame(
            ['branches.view', 'roles.view'],
            $manager->fresh()->getPermissionNames()->sort()->values()->all(),
        );
        $this->assertSame(11, Permission::count());
    }
}
