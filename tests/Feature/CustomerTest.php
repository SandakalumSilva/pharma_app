<?php

namespace Tests\Feature;

use App\Interfaces\CustomerInterface;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use App\Repositories\CustomerRepository;
use Database\Seeders\CustomerSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, RoleSeeder::class]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withHeader('Accept', 'application/json');
    }

    public function test_customer_routes_require_permissions_and_return_403_for_ajax(): void
    {
        $branch = Branch::factory()->create();
        $customer = Customer::factory()->create(['branch_id' => $branch->id]);
        $user = User::factory()->create();

        $payload = [
            'branch_id' => $branch->id,
            'name' => 'New Customer',
        ];

        $this->actingAs($user)->get(route('customer.index'))->assertForbidden();
        $this->actingAs($user)->get(route('customer.data'))->assertForbidden();
        $this->actingAs($user)->get(route('customer.show', $customer))->assertForbidden();
        $this->actingAs($user)->post(route('customer.store'), $payload)->assertForbidden();
        $this->actingAs($user)->get(route('customer.edit', $customer))->assertForbidden();
        $this->actingAs($user)->put(route('customer.update', $customer), $payload)->assertForbidden();
        $this->actingAs($user)->delete(route('customer.destroy', $customer))->assertForbidden();

        $viewer = $this->userWithPermissions(['customers.view']);
        $this->actingAs($viewer)->get(route('customer.index'))->assertOk();
        $this->actingAs($viewer)->get(route('customer.data'))->assertOk();
        $this->actingAs($viewer)->post(route('customer.store'), $payload)->assertForbidden();
    }

    public function test_admin_can_create_update_delete_and_filter_customers_across_branches(): void
    {
        $admin = $this->adminWithPermissions(['customers.view', 'customers.create', 'customers.edit', 'customers.delete'], 'Super Admin');
        $branchA = Branch::factory()->create(['name' => 'Colombo Branch']);
        $branchB = Branch::factory()->create(['name' => 'Kandy Branch']);

        $this->actingAs($admin)->post(route('customer.store'), [
            'branch_id' => $branchA->id,
            'name' => '  Kasun Perera  ',
            'phone' => ' 0771234567 ',
            'email' => ' kasun@example.com ',
            'date_of_birth' => '1990-05-15',
            'address' => ' 12 Galle Road ',
            'city' => ' Colombo ',
            'notes' => ' Regular customer ',
            'is_active' => '1',
        ])->assertCreated()->assertJsonPath('status', true);

        $customer = Customer::query()->where('name', 'Kasun Perera')->firstOrFail();
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'branch_id' => $branchA->id,
            'phone' => '0771234567',
            'email' => 'kasun@example.com',
            'city' => 'Colombo',
            'address' => '12 Galle Road',
            'is_active' => 1,
        ]);

        Customer::factory()->create([
            'branch_id' => $branchB->id,
            'name' => 'Nimal Silva',
            'is_active' => false,
        ]);

        $columns = $this->dataTableColumns();

        $all = $this->actingAs($admin)
            ->get(route('customer.data', ['draw' => 1, 'columns' => $columns]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(2, $all['recordsTotal']);
        $this->assertArrayHasKey('DT_RowIndex', $all['data'][0]);
        $this->assertStringContainsString('edit-customer', $all['data'][0]['action']);
        $this->assertStringContainsString('delete-customer', $all['data'][0]['action']);

        $byBranch = $this->actingAs($admin)
            ->get(route('customer.data', [
                'draw' => 2,
                'columns' => $columns,
                'branch_id' => $branchB->id,
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(1, $byBranch['recordsFiltered']);
        $this->assertSame('Nimal Silva', $byBranch['data'][0]['name']);
        $this->assertSame('Kandy Branch', $byBranch['data'][0]['branch']);

        $byStatus = $this->actingAs($admin)
            ->get(route('customer.data', [
                'draw' => 3,
                'columns' => $columns,
                'status' => 'inactive',
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(1, $byStatus['recordsFiltered']);
        $this->assertSame('Nimal Silva', $byStatus['data'][0]['name']);

        $this->actingAs($admin)->get(route('customer.show', $customer))
            ->assertOk()
            ->assertJson([
                'id' => $customer->id,
                'name' => 'Kasun Perera',
                'branch' => 'Colombo Branch',
                'date_of_birth' => '1990-05-15',
                'is_active' => true,
            ]);

        $this->actingAs($admin)->put(route('customer.update', $customer), [
            'branch_id' => $branchB->id,
            'name' => 'Kasun Perera Updated',
            'email' => '',
            'is_active' => '0',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'branch_id' => $branchB->id,
            'name' => 'Kasun Perera Updated',
            'email' => null,
            'is_active' => 0,
        ]);

        $this->actingAs($admin)->delete(route('customer.destroy', $customer))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_customer_validation_failures_return_422(): void
    {
        $admin = $this->adminWithPermissions(['customers.create', 'customers.edit']);
        $branch = Branch::factory()->create();
        $customer = Customer::factory()->create(['branch_id' => $branch->id]);

        $this->actingAs($admin)->post(route('customer.store'), [
            'branch_id' => 99999,
            'name' => '',
            'email' => 'not-an-email',
            'date_of_birth' => now()->addDay()->toDateString(),
            'phone' => str_repeat('1', 31),
            'city' => str_repeat('C', 101),
        ])->assertStatus(422)->assertJsonValidationErrors([
            'branch_id',
            'name',
            'email',
            'date_of_birth',
            'phone',
            'city',
        ]);

        $this->actingAs($admin)->put(route('customer.update', $customer), [
            'branch_id' => $branch->id,
            'name' => str_repeat('A', 181),
        ])->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_normal_users_are_restricted_to_their_authorized_branches(): void
    {
        $branchA = Branch::factory()->create(['name' => 'Branch A']);
        $branchB = Branch::factory()->create(['name' => 'Branch B']);
        $branchC = Branch::factory()->create(['name' => 'Branch C']);

        $user = $this->userWithPermissions(
            ['customers.view', 'customers.create', 'customers.edit', 'customers.delete'],
            [$branchA->id, $branchB->id]
        );

        $ownA = Customer::factory()->create(['branch_id' => $branchA->id, 'name' => 'Own A']);
        $ownB = Customer::factory()->create(['branch_id' => $branchB->id, 'name' => 'Own B']);
        $other = Customer::factory()->create(['branch_id' => $branchC->id, 'name' => 'Other Branch Customer']);

        $columns = $this->dataTableColumns();
        $data = $this->actingAs($user)
            ->get(route('customer.data', [
                'draw' => 1,
                'columns' => $columns,
                'search' => ['value' => 'Other Branch'],
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(2, $data['recordsTotal']);
        $this->assertSame(0, $data['recordsFiltered']);
        $this->assertCount(0, $data['data']);

        $allowed = $this->actingAs($user)
            ->get(route('customer.data', [
                'draw' => 2,
                'columns' => $columns,
                'branch_id' => $branchC->id,
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(2, $allowed['recordsTotal']);
        $this->assertCount(2, $allowed['data']);

        $this->actingAs($user)->get(route('customer.show', $other))->assertForbidden();
        $this->actingAs($user)->get(route('customer.edit', $other))->assertForbidden();
        $this->actingAs($user)->put(route('customer.update', $other), [
            'branch_id' => $branchC->id,
            'name' => 'Hacked',
        ])->assertForbidden();
        $this->actingAs($user)->delete(route('customer.destroy', $other))->assertForbidden();
        $this->assertDatabaseHas('customers', ['id' => $other->id, 'name' => 'Other Branch Customer']);

        $this->actingAs($user)->post(route('customer.store'), [
            'branch_id' => $branchC->id,
            'name' => 'Unauthorized Create',
        ])->assertStatus(422)->assertJsonValidationErrors(['branch_id']);

        $this->actingAs($user)->put(route('customer.update', $ownA), [
            'branch_id' => $branchC->id,
            'name' => 'Reassigned Unauthorized',
        ])->assertStatus(422)->assertJsonValidationErrors(['branch_id']);

        $this->actingAs($user)->put(route('customer.update', $ownB), [
            'branch_id' => $branchA->id,
            'name' => 'Moved Within Authorized',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('customers', ['id' => $ownB->id, 'branch_id' => $branchA->id]);
        $this->actingAs($user)->delete(route('customer.destroy', $ownB))->assertOk();
    }

    public function test_admin_role_also_has_global_branch_access(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(['customers.view', 'customers.create']);

        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $branch = Branch::factory()->create();

        $this->actingAs($admin)->post(route('customer.store'), [
            'branch_id' => $branch->id,
            'name' => 'Admin Created Customer',
        ])->assertCreated();

        $this->assertDatabaseHas('customers', ['name' => 'Admin Created Customer', 'branch_id' => $branch->id]);
    }

    public function test_walking_customer_is_protected_from_deletion_renaming_and_branch_movement(): void
    {
        $admin = $this->adminWithPermissions(['customers.view', 'customers.create', 'customers.edit', 'customers.delete'], 'Super Admin');
        $branchA = Branch::factory()->create();
        $branchB = Branch::factory()->create();

        $walking = Customer::query()->create([
            'branch_id' => $branchA->id,
            'name' => Customer::WALKING_CUSTOMER_NAME,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->delete(route('customer.destroy', $walking))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer']);
        $this->assertDatabaseHas('customers', ['id' => $walking->id]);

        $this->actingAs($admin)->put(route('customer.update', $walking), [
            'branch_id' => $branchA->id,
            'name' => 'Renamed Walking Customer',
            'is_active' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['name']);

        $this->actingAs($admin)->put(route('customer.update', $walking), [
            'branch_id' => $branchA->id,
            'name' => Customer::WALKING_CUSTOMER_NAME,
            'is_active' => '0',
        ])->assertStatus(422)->assertJsonValidationErrors(['is_active']);

        $this->actingAs($admin)->put(route('customer.update', $walking), [
            'branch_id' => $branchB->id,
            'name' => Customer::WALKING_CUSTOMER_NAME,
            'is_active' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['branch_id']);

        // Authorized administrators can maintain non-protected fields.
        $this->actingAs($admin)->put(route('customer.update', $walking), [
            'branch_id' => $branchA->id,
            'name' => Customer::WALKING_CUSTOMER_NAME,
            'phone' => '0112345678',
            'notes' => 'Default POS customer',
            'is_active' => '1',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('customers', [
            'id' => $walking->id,
            'name' => Customer::WALKING_CUSTOMER_NAME,
            'branch_id' => $branchA->id,
            'phone' => '0112345678',
            'is_active' => 1,
        ]);

        $this->actingAs($admin)->post(route('customer.store'), [
            'branch_id' => $branchB->id,
            'name' => Customer::WALKING_CUSTOMER_NAME,
        ])->assertStatus(422)->assertJsonValidationErrors(['name']);

        // The shared Walking Customer is visible to other branches but cannot be manipulated by normal users.
        $normal = $this->userWithPermissions(
            ['customers.view', 'customers.edit', 'customers.delete'],
            [$branchB->id]
        );

        $this->actingAs($normal)->get(route('customer.show', $walking))
            ->assertOk()
            ->assertJsonPath('branch', 'All Branches');
        $this->actingAs($normal)->get(route('customer.edit', $walking))->assertForbidden();
        $this->actingAs($normal)->put(route('customer.update', $walking), [
            'branch_id' => $branchA->id,
            'name' => Customer::WALKING_CUSTOMER_NAME,
            'notes' => 'Tampered',
        ])->assertForbidden();
        $this->actingAs($normal)->delete(route('customer.destroy', $walking))->assertStatus(422);

        $columns = $this->dataTableColumns();
        $rows = $this->actingAs($normal)
            ->get(route('customer.data', [
                'draw' => 1,
                'columns' => $columns,
                'branch_id' => $branchB->id,
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(1, $rows['recordsTotal']);
        $this->assertSame('All Branches', $rows['data'][0]['branch']);
        $this->assertStringContainsString('Walking Customer', $rows['data'][0]['name']);
        $this->assertStringContainsString('Walk-in', $rows['data'][0]['name']);
        $this->assertStringNotContainsString('edit-customer', $rows['data'][0]['action']);
        $this->assertStringNotContainsString('delete-customer', $rows['data'][0]['action']);
    }

    public function test_customer_changes_are_logged_and_permissions_are_seeded(): void
    {
        $admin = $this->adminWithPermissions(
            ['customers.view', 'customers.create', 'customers.edit', 'customers.delete'],
            'Super Admin'
        );
        $branch = Branch::factory()->create();

        $this->actingAs($admin)->post(route('customer.store'), [
            'branch_id' => $branch->id,
            'name' => 'Log Test Customer',
            'is_active' => '1',
        ])->assertCreated();

        $customer = Customer::query()->where('name', 'Log Test Customer')->firstOrFail();

        $this->actingAs($admin)->put(route('customer.update', $customer), [
            'branch_id' => $branch->id,
            'name' => 'Log Test Customer',
            'is_active' => '0',
        ])->assertOk();

        $this->actingAs($admin)->put(route('customer.update', $customer), [
            'branch_id' => $branch->id,
            'name' => 'Log Test Customer',
            'is_active' => '0',
        ])->assertOk();

        $this->actingAs($admin)->delete(route('customer.destroy', $customer))->assertOk();

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $this->assertDatabaseHas('permissions', [
                'name' => "customers.{$action}",
                'guard_name' => 'web',
            ]);
        }

        $logs = Activity::query()->where('log_name', 'customers')->orderBy('id')->get();
        $this->assertSame(['created', 'status changed', 'deleted'], $logs->pluck('event')->all());
        $this->assertTrue($logs->every(fn (Activity $activity): bool => $activity->causer_id === $admin->id));
        $this->assertSame($branch->id, $logs->first()->properties['branch_id']);
        $this->assertSame(['is_active' => false], $logs[1]->properties['attributes']);
    }

    public function test_customer_seeder_creates_one_shared_walking_customer_and_ten_demo_customers_idempotently(): void
    {
        $branches = Branch::factory()->count(3)->create();

        $this->seed(CustomerSeeder::class);
        $this->seed(CustomerSeeder::class);

        $this->assertSame(11, Customer::query()->count());
        $this->assertSame(1, Customer::query()->where('name', Customer::WALKING_CUSTOMER_NAME)->count());
        $this->assertSame(10, Customer::query()->where('name', '!=', Customer::WALKING_CUSTOMER_NAME)->count());

        $walking = Customer::query()->where('name', Customer::WALKING_CUSTOMER_NAME)->firstOrFail();
        $this->assertTrue($walking->is_active);
        $this->assertSame($branches[0]->id, $walking->branch_id);

        $repository = app(CustomerInterface::class);
        $this->assertInstanceOf(CustomerRepository::class, $repository);
        $this->assertSame($walking->id, $repository->getWalkingCustomer()?->id);
        $this->assertSame($walking->id, $repository->getWalkingCustomer($branches[2]->id)?->id);
        $this->assertCount(5, $repository->getCustomersByBranch($branches[0]->id));
        $this->assertCount(4, $repository->getCustomersByBranch($branches[1]->id));
        $this->assertCount(4, $repository->getActiveCustomers($branches[0]->id));
    }

    public function test_customer_seeder_handles_no_branches_safely(): void
    {
        $this->seed(CustomerSeeder::class);

        $this->assertSame(0, Customer::query()->count());
    }

    public function test_sidebar_customer_link_points_to_customer_index(): void
    {
        $user = $this->adminWithPermissions(['customers.view'], 'Super Admin');

        $this->actingAs($user)
            ->get(route('customer.index'))
            ->assertOk()
            ->assertSee('href="'.route('customer.index').'"', false)
            ->assertSee('Customer Management');
    }

    /**
     * @param  list<string>  $permissions
     * @param  list<int>  $branchIds
     */
    private function userWithPermissions(array $permissions, array $branchIds = []): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user->givePermissionTo($permissions);

        foreach ($branchIds as $branchId) {
            $user->branches()->attach($branchId, ['is_default' => $branchId === ($branchIds[0] ?? null)]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function adminWithPermissions(array $permissions, string $roleName = 'Super Admin'): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $user = User::factory()->create();
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    /**
     * @return list<array<string, string>>
     */
    private function dataTableColumns(): array
    {
        return [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'phone', 'name' => 'phone', 'searchable' => 'true', 'orderable' => 'false'],
            ['data' => 'email', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'city', 'name' => 'city', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'branch', 'name' => 'branch', 'searchable' => 'true', 'orderable' => 'false'],
            ['data' => 'is_active', 'name' => 'is_active', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'created_at', 'name' => 'created_at', 'searchable' => 'false', 'orderable' => 'true'],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'id', 'name' => 'id', 'searchable' => 'false', 'orderable' => 'true'],
        ];
    }
}
