<?php

namespace Tests\Feature;

use App\Interfaces\BranchInterface;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_authenticated_user_renders_branch_page(): void
    {
        $user = $this->userWithBranchPermissions();

        $this->actingAs($user)
            ->get(route('branch.all'))
            ->assertOk()
            ->assertSee('branchesTable');
    }

    public function test_ajax_request_returns_branch_datatables_data(): void
    {
        $user = $this->userWithBranchPermissions();
        Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('branch.all'))
            ->assertOk()
            ->assertJsonStructure([
                'draw',
                'recordsTotal',
                'recordsFiltered',
                'data',
            ]);

        $this->assertArrayNotHasKey('error', $response->json());
        $this->assertSame(1, $response->json('recordsTotal'));
        $this->assertSame('Central Pharmacy', $response->json('data.0.name'));
        $this->assertSame('Lahore', $response->json('data.0.city'));
        $this->assertStringContainsString('Active', $response->json('data.0.is_active'));
        $this->assertStringContainsString('edit-branch', $response->json('data.0.action'));
    }

    public function test_add_branch_creates_record_and_returns_201(): void
    {
        $user = $this->userWithBranchPermissions();

        $this->actingAs($user)
            ->post(route('branch.add'), [
                'name' => 'North Branch',
                'code' => 'BR-002',
                'phone' => '0300123456',
                'city' => 'Islamabad',
                'is_active' => '1',
            ])
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.code', 'BR-002');

        $this->assertDatabaseHas('branches', [
            'name' => 'North Branch',
            'code' => 'BR-002',
            'city' => 'Islamabad',
            'is_active' => true,
        ]);
    }

    public function test_edit_branch_returns_branch_details(): void
    {
        $user = $this->userWithBranchPermissions();
        $branch = Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('branch.edit', $branch))
            ->assertOk()
            ->assertJsonPath('name', 'Central Pharmacy')
            ->assertJsonPath('code', 'BR-001')
            ->assertJsonPath('is_active', true);
    }

    public function test_update_branch_modifies_record_and_returns_success(): void
    {
        $user = $this->userWithBranchPermissions();
        $branch = Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('branch.update', $branch), [
                'name' => 'Central Pharmacy Updated',
                'code' => 'BR-001',
                'phone' => '0300987654',
                'city' => 'Karachi',
                'is_active' => '0',
            ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'name' => 'Central Pharmacy Updated',
            'city' => 'Karachi',
            'is_active' => false,
        ]);
    }

    public function test_delete_branch_removes_record_and_returns_success(): void
    {
        $user = $this->userWithBranchPermissions();
        $branch = Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('branch.delete', $branch))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
    }

    public function test_add_branch_returns_500_when_repository_fails(): void
    {
        $user = $this->userWithBranchPermissions();

        $this->mock(BranchInterface::class)
            ->shouldReceive('createBranch')
            ->once()
            ->andReturnNull();

        $this->actingAs($user)
            ->post(route('branch.add'), [
                'name' => 'North Branch',
                'code' => 'BR-002',
                'phone' => '0300123456',
                'is_active' => '1',
            ])
            ->assertStatus(500)
            ->assertJsonPath('status', false);
    }

    public function test_repository_returns_null_and_rolls_back_when_create_throws(): void
    {
        Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'is_active' => true,
        ]);

        $result = app(BranchInterface::class)->createBranch([
            'name' => 'Duplicate Branch',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'is_active' => true,
        ]);

        $this->assertNull($result);
        $this->assertSame(1, Branch::count());
    }

    /**
     * @param  list<string>|null  $permissions
     */
    private function userWithBranchPermissions(?array $permissions = null): User
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'Branch Tester', 'guard_name' => 'web']);
        $role->syncPermissions($permissions ?? [
            'branches.view',
            'branches.create',
            'branches.edit',
            'branches.delete',
        ]);
        $user->assignRole($role);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
