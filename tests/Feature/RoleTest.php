<?php

namespace Tests\Feature;

use App\Interfaces\RoleInterface;
use App\Models\User;
use App\Repositories\RoleRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const ALL_TEST_PERMISSIONS = [
        'roles.view',
        'roles.create',
        'roles.edit',
        'roles.delete',
        'users.view',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
    }

    public function test_role_interface_is_bound_to_role_repository(): void
    {
        $this->assertInstanceOf(RoleRepository::class, app(RoleInterface::class));
    }

    public function test_authorized_user_renders_role_management_page_with_grouped_permissions(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertViewIs('webapps.roles.app')
            ->assertSee('rolesTable')
            ->assertSee('Roles')
            ->assertSee('users.view');
    }

    public function test_unauthorized_user_cannot_access_role_endpoints(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get(route('roles.index'))->assertStatus(403);
        $this->actingAs($user)
            ->get(route('roles.data'))->assertStatus(403);
        $this->actingAs($user)
            ->post(route('roles.store'), ['name' => 'New Role'])->assertStatus(403);
        $this->actingAs($user)
            ->get(route('roles.edit', $role))->assertStatus(403);
        $this->actingAs($user)
            ->get(route('roles.show', $role))->assertStatus(403);
        $this->actingAs($user)
            ->put(route('roles.update', $role), ['name' => 'Updated'])->assertStatus(403);
        $this->actingAs($user)
            ->delete(route('roles.destroy', $role))->assertStatus(403);
    }

    public function test_datatables_endpoint_returns_roles_with_permission_counts_and_search(): void
    {
        $manager = Role::create(['name' => 'Branch Manager', 'guard_name' => 'web']);
        $manager->syncPermissions(['roles.view', 'users.view']);
        Role::create(['name' => 'Cashier', 'guard_name' => 'web']);

        $response = $this->actingAs($this->adminUser())
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('roles.data'))
            ->assertOk()
            ->assertJsonStructure([
                'draw',
                'recordsTotal',
                'recordsFiltered',
                'data',
            ]);

        $this->assertArrayNotHasKey('error', $response->json());
        $this->assertSame(2, $response->json('recordsTotal'));
        $this->assertSame(2, $response->json('recordsFiltered'));

        $managerRow = collect($response->json('data'))
            ->firstWhere('name', 'Branch Manager');
        $this->assertNotNull($managerRow);
        $this->assertStringContainsString('2 Permissions', $managerRow['permissions_count']);
        $this->assertStringContainsString('edit-role', $managerRow['action']);
        $this->assertStringContainsString('delete-role', $managerRow['action']);

        $searchResponse = $this->actingAs($this->adminUser())
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('roles.data', [
                'search' => ['value' => 'Cashier'],
                'columns' => [
                    ['data' => 'DT_RowIndex', 'searchable' => 'false'],
                    ['data' => 'name', 'searchable' => 'true'],
                    ['data' => 'guard_name', 'searchable' => 'true'],
                    ['data' => 'permissions_count', 'searchable' => 'false'],
                    ['data' => 'created_at', 'searchable' => 'false'],
                    ['data' => 'action', 'searchable' => 'false'],
                ],
            ]))
            ->assertOk();

        $this->assertSame(1, $searchResponse->json('recordsFiltered'));
        $this->assertSame('Cashier', $searchResponse->json('data.0.name'));
    }

    public function test_store_creates_role_and_syncs_permissions(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('roles.store'), [
                'name' => 'Pharmacist',
                'permissions' => ['roles.view', 'users.view', 'roles.view'],
            ])
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Role created successfully!')
            ->assertJsonPath('data.name', 'Pharmacist');

        $role = Role::findByName('Pharmacist', 'web');
        $this->assertTrue($role->hasPermissionTo('roles.view'));
        $this->assertTrue($role->hasPermissionTo('users.view'));
        $this->assertSame(2, $role->permissions()->count());

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'roles',
            'event' => 'created',
            'description' => 'Created role Pharmacist.',
        ]);
    }

    public function test_store_rejects_duplicate_name_and_invalid_permissions(): void
    {
        Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->withHeaders(['Accept' => 'application/json'])
            ->post(route('roles.store'), ['name' => 'Pharmacist'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->actingAs($admin)
            ->withHeaders(['Accept' => 'application/json'])
            ->post(route('roles.store'), [
                'name' => 'Assistant',
                'permissions' => ['invalid.permission'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['permissions.0']);
    }

    public function test_edit_returns_role_details_and_assigned_permissions(): void
    {
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $role->syncPermissions(['roles.view']);

        $this->actingAs($this->adminUser())
            ->get(route('roles.edit', $role))
            ->assertOk()
            ->assertJsonPath('name', 'Pharmacist')
            ->assertJsonPath('guard_name', 'web')
            ->assertJsonPath('permissions.0', 'roles.view');
    }

    public function test_show_returns_role_details_with_timestamps(): void
    {
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $role->syncPermissions(['roles.view']);

        $this->actingAs($this->adminUser())
            ->get(route('roles.show', $role))
            ->assertOk()
            ->assertJsonStructure([
                'id',
                'name',
                'guard_name',
                'permissions',
                'created_at',
                'updated_at',
            ]);
    }

    public function test_update_changes_name_and_syncs_permissions(): void
    {
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $role->syncPermissions(['roles.view']);

        $this->actingAs($this->adminUser())
            ->put(route('roles.update', $role), [
                'name' => 'Senior Pharmacist',
                'permissions_submitted' => '1',
                'permissions' => ['roles.edit', 'users.view'],
            ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Role updated successfully!');

        $role->refresh();
        $this->assertSame('Senior Pharmacist', $role->name);
        $this->assertTrue($role->hasPermissionTo('roles.edit'));
        $this->assertTrue($role->hasPermissionTo('users.view'));
        $this->assertFalse($role->hasPermissionTo('roles.view'));

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'roles',
            'event' => 'updated',
            'description' => 'Updated role Senior Pharmacist.',
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'roles',
            'event' => 'permissions_assigned',
            'description' => 'Assigned permissions to role Senior Pharmacist.',
        ]);
    }

    public function test_update_without_permissions_keeps_existing_permissions(): void
    {
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $role->syncPermissions(['roles.view', 'users.view']);

        $this->actingAs($this->adminUser())
            ->put(route('roles.update', $role), [
                'name' => 'Lead Pharmacist',
            ])
            ->assertOk();

        $role->refresh();
        $this->assertSame('Lead Pharmacist', $role->name);
        $this->assertSame(2, $role->permissions()->count());
        $this->assertTrue($role->hasPermissionTo('roles.view'));
    }

    public function test_update_with_permissions_submitted_and_empty_selection_clears_permissions(): void
    {
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $role->syncPermissions(['roles.view']);

        $this->actingAs($this->adminUser())
            ->put(route('roles.update', $role), [
                'name' => 'Pharmacist',
                'permissions_submitted' => '1',
            ])
            ->assertOk();

        $this->assertSame(0, $role->fresh()->permissions()->count());
    }

    public function test_update_rejects_duplicate_name_of_another_role(): void
    {
        Role::create(['name' => 'Cashier', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);

        $this->actingAs($this->adminUser())
            ->withHeaders(['Accept' => 'application/json'])
            ->put(route('roles.update', $role), ['name' => 'Cashier'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_delete_removes_unassigned_non_system_role(): void
    {
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);

        $this->actingAs($this->adminUser())
            ->delete(route('roles.destroy', $role))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Role deleted successfully!');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'roles',
            'event' => 'deleted',
            'description' => 'Deleted role Pharmacist.',
        ]);
    }

    public function test_delete_rejects_protected_system_roles(): void
    {
        $role = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);

        $this->actingAs($this->adminUser())
            ->delete(route('roles.destroy', $role))
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_delete_rejects_roles_assigned_to_users(): void
    {
        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $this->adminUser()->assignRole($role);

        $this->actingAs($this->adminUser())
            ->delete(route('roles.destroy', $role))
            ->assertStatus(409)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_user_cannot_grant_permissions_they_do_not_have(): void
    {
        $limitedAdmin = $this->adminUser([
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
        ]);

        $this->actingAs($limitedAdmin)
            ->post(route('roles.store'), [
                'name' => 'Limited Role',
                'permissions' => ['roles.view', 'users.view'],
            ])
            ->assertCreated();

        $role = Role::findByName('Limited Role', 'web');
        $this->assertTrue($role->hasPermissionTo('roles.view'));
        $this->assertFalse($role->hasPermissionTo('users.view'));
    }

    /**
     * @param  list<string>  $names
     */
    private function seedPermissions(array $names = self::ALL_TEST_PERMISSIONS): void
    {
        foreach ($names as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  list<string>|null  $permissions
     */
    private function adminUser(?array $permissions = null): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions ?? self::ALL_TEST_PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
