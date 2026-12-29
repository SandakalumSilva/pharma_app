<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserBranchAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        foreach (['Super Admin', 'Admin', 'Manager', 'Pharmacist'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withHeader('Accept', 'application/json');
    }

    public function test_user_form_uses_single_branch_selection_without_default_branch(): void
    {
        $actor = $this->actor();
        $branch = $this->branch('Central Pharmacy', 'BR-001');

        $response = $this->actingAs($actor)->get(route('user.all'))->assertOk();

        $response->assertSee('name="branch_id"', false)
            ->assertSee($branch->name)
            ->assertDontSee('name="branches[]"', false)
            ->assertDontSee('name="default_branch"', false)
            ->assertDontSee('Default Branch');
    }

    public function test_admin_and_super_admin_are_created_without_branch_and_see_all_branches(): void
    {
        $actor = $this->actor();
        $this->branch('Central Pharmacy', 'BR-001');

        foreach (['Super Admin', 'Admin'] as $roleName) {
            $response = $this->actingAs($actor)->post(route('user.add'), [
                'name' => "User {$roleName}",
                'email' => strtolower(str_replace(' ', '', $roleName)).'@pharma.com',
                'role' => $roleName,
            ])->assertCreated();

            $created = User::where('email', $response->json('user.email'))->firstOrFail();
            $this->assertTrue($created->hasRole($roleName));
            $this->assertTrue($created->hasGlobalBranchAccess());
            $this->assertCount(0, $created->branches);
            $this->assertNull($response->json('user.branch_id'));

            $edit = $this->actingAs($actor)->get(route('user.edit', $created))->assertOk();
            $edit->assertJsonPath('has_global_branch_access', true)
                ->assertJsonPath('branch_id', null);
        }

        $data = $this->actingAs($actor)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('user.all'))
            ->assertOk()
            ->json('data');

        $this->assertSame(
            3,
            collect($data)->filter(fn (array $row): bool => str_contains($row['branches'], 'All branches'))->count(),
        );
    }

    public function test_other_roles_require_single_branch_and_reject_multi_branch_or_default_branch(): void
    {
        $actor = $this->actor();
        $first = $this->branch('Central Pharmacy', 'BR-001');
        $second = $this->branch('North Branch', 'BR-002');

        $this->actingAs($actor)->post(route('user.add'), [
            'name' => 'No Branch User',
            'email' => 'nobranch@pharma.com',
            'role' => 'Pharmacist',
        ])->assertStatus(422)->assertJsonValidationErrors(['branch_id']);

        $this->actingAs($actor)->post(route('user.add'), [
            'name' => 'Multi Branch User',
            'email' => 'multi@pharma.com',
            'role' => 'Pharmacist',
            'branches' => [$first->id, $second->id],
            'default_branch' => $first->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['branch_id']);

        $this->actingAs($actor)->post(route('user.add'), [
            'name' => 'Pharmacist User',
            'email' => 'pharmacist@pharma.com',
            'role' => 'Pharmacist',
            'branch_id' => $first->id,
        ])->assertCreated();

        $created = User::where('email', 'pharmacist@pharma.com')->firstOrFail();
        $this->assertCount(1, $created->branches);
        $this->assertSame($first->id, $created->branches->first()->id);
        $this->assertFalse($created->hasGlobalBranchAccess());

        $this->actingAs($actor)->get(route('user.edit', $created))
            ->assertOk()
            ->assertJsonPath('has_global_branch_access', false)
            ->assertJsonPath('branch_id', $first->id);

        $data = $this->actingAs($actor)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('user.all'))
            ->assertOk()
            ->json('data');

        $row = collect($data)->firstWhere('name', 'Pharmacist User');
        $this->assertStringContainsString('Central Pharmacy', $row['branches']);
        $this->assertStringNotContainsString('(Default)', $row['branches']);
    }

    public function test_updating_user_branch_and_role_enforces_single_branch_and_all_access(): void
    {
        $actor = $this->actor();
        $first = $this->branch('Central Pharmacy', 'BR-001');
        $second = $this->branch('North Branch', 'BR-002');

        $user = $this->actingAs($actor)->post(route('user.add'), [
            'name' => 'Manager User',
            'email' => 'manager@pharma.com',
            'role' => 'Manager',
            'branch_id' => $first->id,
        ])->assertCreated()->json('user');

        $this->actingAs($actor)->put(route('user.update', $user['id']), [
            'name' => 'Manager User Updated',
            'email' => 'manager@pharma.com',
            'role' => 'Manager',
        ])->assertStatus(422)->assertJsonValidationErrors(['branch_id']);

        $this->actingAs($actor)->put(route('user.update', $user['id']), [
            'name' => 'Manager User Updated',
            'email' => 'manager@pharma.com',
            'role' => 'Manager',
            'branch_id' => $second->id,
        ])->assertOk()->assertJsonPath('status', true);

        $updated = User::findOrFail($user['id']);
        $this->assertCount(1, $updated->branches);
        $this->assertSame($second->id, $updated->branches->first()->id);

        $this->actingAs($actor)->put(route('user.update', $user['id']), [
            'name' => 'Manager User Updated',
            'email' => 'manager@pharma.com',
            'role' => 'Admin',
        ])->assertOk();

        $updated->refresh();
        $this->assertTrue($updated->hasRole('Admin'));
        $this->assertCount(0, $updated->branches);
    }

    public function test_user_routes_use_route_model_binding_and_return_404_for_missing_users(): void
    {
        $actor = $this->actor();
        $branch = $this->branch('Central Pharmacy', 'BR-001');

        $user = $this->actingAs($actor)->post(route('user.add'), [
            'name' => 'Bound User',
            'email' => 'bound@pharma.com',
            'role' => 'Pharmacist',
            'branch_id' => $branch->id,
        ])->assertCreated()->json('user');

        $this->actingAs($actor)->get(route('user.edit', $user['id']))
            ->assertOk()
            ->assertJsonPath('id', $user['id'])
            ->assertJsonPath('branch_id', $branch->id);

        $this->actingAs($actor)->delete(route('user.delete', $user['id']))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('users', ['id' => $user['id']]);

        $this->actingAs($actor)->get('/user/edit/999999')->assertNotFound();
        $this->actingAs($actor)->put('/user/update/999999', [])->assertNotFound();
        $this->actingAs($actor)->delete('/user/delete/999999')->assertNotFound();
    }

    private function actor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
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
