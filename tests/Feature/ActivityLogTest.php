<?php

namespace Tests\Feature;

use App\Http\Controllers\ActivityLogController;
use App\Interfaces\ActivityLogInterface;
use App\Interfaces\ActivityLogServiceInterface;
use App\Models\Branch;
use App\Models\User;
use App\Repositories\ActivityLogRepository;
use App\Services\ActivityLogService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, RoleSeeder::class]);
        foreach (['Admin', 'Manager'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withHeader('Accept', 'application/json');
    }

    public function test_activity_log_interfaces_resolve_to_implementations(): void
    {
        $this->assertInstanceOf(ActivityLogRepository::class, app(ActivityLogInterface::class));
        $this->assertInstanceOf(ActivityLogService::class, app(ActivityLogServiceInterface::class));
        $this->assertInstanceOf(ActivityLogController::class, app(ActivityLogController::class));
    }

    public function test_admin_and_super_admin_see_branch_filter_and_read_only_ui(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $branch = $this->branch('Central Pharmacy', 'BR-001');

        $response = $this->actingAs($admin)->get(route('activitylog.index'))->assertOk();

        $response->assertSee('activityLogTable')
            ->assertSee('activityBranchFilter')
            ->assertSee('All Branches')
            ->assertSee($branch->name)
            ->assertSee('href="'.route('activitylog.index').'"', false)
            ->assertDontSee('Delete', false)
            ->assertDontSee('Edit', false);
    }

    public function test_non_admin_user_does_not_see_branch_filter_and_only_sees_own_branch_activity(): void
    {
        $firstBranch = $this->branch('Central Pharmacy', 'BR-001');
        $secondBranch = $this->branch('North Branch', 'BR-002');
        $admin = $this->userWithRole('Super Admin');
        $manager = $this->userWithRole('Manager', $firstBranch);

        Activity::create([
            'log_name' => 'branches',
            'description' => "Created branch {$firstBranch->name}.",
            'event' => 'created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['branch_id' => $firstBranch->id, 'name' => $firstBranch->name],
        ]);

        $secondBranchActivity = Activity::create([
            'log_name' => 'branches',
            'description' => "Created branch {$secondBranch->name}.",
            'event' => 'created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['branch_id' => $secondBranch->id, 'name' => $secondBranch->name],
        ]);

        Activity::create([
            'log_name' => 'default',
            'description' => 'role_created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['name' => 'Manager'],
        ]);

        $this->actingAs($manager)->get(route('activitylog.index'))
            ->assertOk()
            ->assertSee('activityLogTable')
            ->assertDontSee('activityBranchFilter')
            ->assertDontSee('All Branches');

        $response = $this->actingAs($manager)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->assertSame(1, $response->json('recordsTotal'));
        $this->assertStringContainsString("Created branch {$firstBranch->name}.", $response->json('data.0.description'));
        $this->assertStringContainsString('Central Pharmacy', $response->json('data.0.branch'));

        // A non-admin cannot widen visibility by sending another branch filter.
        $filtered = $this->actingAs($manager)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data', ['branch_id' => $secondBranch->id]))
            ->assertOk();

        $this->assertSame(1, $filtered->json('recordsTotal'));
        $this->assertStringContainsString("Created branch {$firstBranch->name}.", $filtered->json('data.0.description'));

        $this->assertDatabaseHas('activity_log', ['id' => $secondBranchActivity->id]);
    }

    public function test_admin_can_filter_branch_related_activity_and_non_branch_logs_are_excluded(): void
    {
        $admin = $this->userWithRole('Admin');
        $firstBranch = $this->branch('Central Pharmacy', 'BR-001');
        $secondBranch = $this->branch('North Branch', 'BR-002');

        Activity::create([
            'log_name' => 'branches',
            'description' => "Created branch {$firstBranch->name}.",
            'event' => 'created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['branch_id' => $firstBranch->id, 'name' => $firstBranch->name, 'code' => $firstBranch->code],
        ]);
        Activity::create([
            'log_name' => 'branches',
            'description' => "Updated branch {$secondBranch->name}.",
            'event' => 'updated',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['branch_id' => $secondBranch->id, 'name' => $secondBranch->name],
        ]);
        Activity::create([
            'log_name' => 'users',
            'description' => 'Created user Admin User.',
            'event' => 'created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['role' => 'Admin', 'branch_id' => null],
        ]);
        Activity::create([
            'log_name' => 'default',
            'description' => 'role_created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['name' => 'Manager'],
        ]);

        $all = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk();

        $this->assertSame(2, $all->json('recordsTotal'));

        $filtered = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data', ['branch_id' => $secondBranch->id]))
            ->assertOk();

        $this->assertSame(1, $filtered->json('recordsTotal'));
        $this->assertStringContainsString("Updated branch {$secondBranch->name}.", $filtered->json('data.0.description'));
        $this->assertStringContainsString($secondBranch->name, $filtered->json('data.0.branch'));
        $this->assertStringNotContainsString('edit-', $filtered->json('data.0.action') ?? '');
        $this->assertArrayNotHasKey('action', $filtered->json('data.0'));

        $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data', ['branch_id' => 999999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['branch_id']);
    }

    public function test_branch_crud_and_user_assignment_logs_are_recorded_with_branch_id(): void
    {
        $admin = $this->userWithRole('Super Admin');

        $this->actingAs($admin)->post(route('branch.add'), [
            'name' => 'Log Branch',
            'code' => 'BR-900',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => '1',
        ])->assertCreated();

        $branch = Branch::where('code', 'BR-900')->firstOrFail();

        $this->actingAs($admin)->put(route('branch.update', $branch), [
            'name' => 'Log Branch Updated',
            'code' => 'BR-900',
            'phone' => '0300123456',
            'city' => 'Islamabad',
            'is_active' => '0',
        ])->assertOk();

        $this->actingAs($admin)->post(route('user.add'), [
            'name' => 'Branch User',
            'email' => 'branchuser@pharma.com',
            'role' => 'Manager',
            'branch_id' => $branch->id,
        ])->assertCreated();

        $branchUser = User::where('email', 'branchuser@pharma.com')->firstOrFail();
        $this->actingAs($admin)->delete(route('user.delete', $branchUser))->assertOk();

        $this->actingAs($admin)->get(route('branch.delete', $branch))->assertOk();

        $logs = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->json('data');

        $this->assertCount(5, $logs);
        $descriptions = collect($logs)->pluck('description')->implode(' | ');
        $this->assertStringContainsString('Created branch Log Branch.', $descriptions);
        $this->assertStringContainsString('Updated branch Log Branch Updated.', $descriptions);
        $this->assertStringContainsString('Created user Branch User.', $descriptions);
        $this->assertStringContainsString('Deleted user Branch User.', $descriptions);
        $this->assertStringContainsString('Deleted branch Log Branch Updated.', $descriptions);

        foreach ($logs as $row) {
            $this->assertStringContainsString('Log Branch', $row['branch']);
        }
    }

    public function test_role_activity_is_recorded_and_visible_to_admins_but_hidden_from_branch_users(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $firstBranch = $this->branch('Central Pharmacy', 'BR-001');
        $manager = $this->userWithRole('Manager', $firstBranch);

        Activity::create([
            'log_name' => 'branches',
            'description' => "Created branch {$firstBranch->name}.",
            'event' => 'created',
            'causer_type' => User::class,
            'causer_id' => $admin->id,
            'properties' => ['branch_id' => $firstBranch->id, 'name' => $firstBranch->name],
        ]);

        $this->actingAs($admin)->post(route('roles.store'), [
            'name' => 'Inventory Lead',
            'permissions' => ['dashboard.view', 'branches.view'],
        ])->assertCreated()->assertJsonPath('status', true);

        $role = Role::findByName('Inventory Lead', 'web');

        $this->actingAs($admin)->put(route('roles.update', $role), [
            'name' => 'Inventory Manager',
            'permissions_submitted' => '1',
            'permissions' => ['dashboard.view'],
        ])->assertOk()->assertJsonPath('status', true);

        $this->actingAs($admin)->delete(route('roles.destroy', $role))
            ->assertOk()
            ->assertJsonPath('status', true);

        $all = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->json('data');

        $this->assertCount(5, $all);
        $descriptions = collect($all)->pluck('description')->implode(' | ');
        $this->assertStringContainsString('Created role Inventory Lead.', $descriptions);
        $this->assertStringContainsString('Updated role Inventory Manager.', $descriptions);
        $this->assertStringContainsString('Assigned permissions to role Inventory Manager.', $descriptions);
        $this->assertStringContainsString('Deleted role Inventory Manager.', $descriptions);

        $roleRows = collect($all)->filter(fn (array $row): bool => str_contains($row['description'], 'role '));
        $this->assertCount(4, $roleRows);
        foreach ($roleRows as $row) {
            $this->assertStringContainsString('Global', $row['branch']);
            $this->assertArrayNotHasKey('action', $row);
        }

        $branchFiltered = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data', ['branch_id' => $firstBranch->id]))
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $branchFiltered);
        $this->assertStringContainsString("Created branch {$firstBranch->name}.", $branchFiltered[0]['description']);

        $managerRows = $this->actingAs($manager)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $managerRows);
        $this->assertStringContainsString("Created branch {$firstBranch->name}.", $managerRows[0]['description']);
    }

    public function test_activity_log_has_no_edit_or_delete_routes(): void
    {
        $admin = $this->userWithRole('Admin');

        $this->actingAs($admin)->post('/activity-log/data', [])->assertStatus(405);
        $this->actingAs($admin)->put('/activity-log/data', [])->assertStatus(405);
        $this->actingAs($admin)->delete('/activity-log/data')->assertStatus(405);
        $this->actingAs($admin)->delete('/activity-log')->assertStatus(405);
    }

    private function userWithRole(string $roleName, ?Branch $branch = null): User
    {
        $user = User::factory()->create();
        $user->assignRole($roleName);

        if ($branch !== null) {
            $user->branches()->sync([$branch->id]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function branch(string $name, string $code): Branch
    {
        return Branch::create([
            'name' => $name,
            'code' => $code,
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);
    }
}
