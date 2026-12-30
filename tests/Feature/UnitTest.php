<?php

namespace Tests\Feature;

use App\Interfaces\UnitInterface;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UnitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, RoleSeeder::class]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withHeader('Accept', 'application/json');
    }

    public function test_units_routes_require_permissions_and_return_403_for_ajax(): void
    {
        $user = User::factory()->create();
        $unit = Unit::query()->create([
            'name' => 'Tablet',
            'short_name' => 'Tab',
            'is_active' => true,
        ]);

        $payload = [
            'name' => 'Capsule',
            'short_name' => 'Cap',
            'is_active' => '1',
        ];

        $this->actingAs($user)->get(route('unit.index'))->assertForbidden();
        $this->actingAs($user)->get(route('unit.data'))->assertForbidden();
        $this->actingAs($user)->post(route('unit.store'), $payload)->assertForbidden();
        $this->actingAs($user)->get(route('unit.edit', $unit))->assertForbidden();
        $this->actingAs($user)->put(route('unit.update', $unit), $payload)->assertForbidden();
        $this->actingAs($user)->delete(route('unit.destroy', $unit))->assertForbidden();

        $viewer = $this->userWithPermissions(['units.view']);
        $this->actingAs($viewer)->get(route('unit.index'))->assertOk();
        $this->actingAs($viewer)->get(route('unit.data'))->assertOk();
        $this->actingAs($viewer)->post(route('unit.store'), $payload)->assertForbidden();
    }

    public function test_authorized_user_can_create_unit_and_data_table_returns_rows(): void
    {
        $user = $this->userWithPermissions(['units.view', 'units.create']);

        $this->actingAs($user)->post(route('unit.store'), [
            'name' => '  Tablet  ',
            'short_name' => '  Tab  ',
            'is_active' => '1',
        ])->assertCreated()->assertJsonPath('status', true);

        $this->assertDatabaseHas('units', [
            'name' => 'Tablet',
            'short_name' => 'Tab',
            'is_active' => 1,
        ]);

        $response = $this->actingAs($user)
            ->get(route('unit.data'), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertCount(1, $response['data']);
        $this->assertSame('Tablet', $response['data'][0]['name']);
        $this->assertSame('Tab', $response['data'][0]['short_name']);
        $this->assertStringContainsString('Active', $response['data'][0]['is_active']);
    }

    public function test_unit_validation_rejects_duplicates_and_required_fields(): void
    {
        $user = $this->userWithPermissions(['units.view', 'units.create', 'units.edit']);

        Unit::query()->create([
            'name' => 'Tablet',
            'short_name' => 'Tab',
            'is_active' => true,
        ]);

        $unit = Unit::query()->create([
            'name' => 'Capsule',
            'short_name' => 'Cap',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('unit.store'), [
            'name' => '',
            'short_name' => '',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'short_name']);

        $this->actingAs($user)->post(route('unit.store'), [
            'name' => 'Tablet',
            'short_name' => 'Tab',
            'is_active' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'short_name']);

        $this->actingAs($user)->put(route('unit.update', $unit), [
            'name' => 'Tablet',
            'short_name' => 'Tab',
            'is_active' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'short_name']);

        // Same record can keep its own unique values.
        $this->actingAs($user)->put(route('unit.update', $unit), [
            'name' => 'Capsule',
            'short_name' => 'Cap',
            'is_active' => '0',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('units', [
            'id' => $unit->id,
            'name' => 'Capsule',
            'short_name' => 'Cap',
            'is_active' => 0,
        ]);
    }

    public function test_unit_can_be_deleted_and_deletion_is_blocked_when_products_reference_it(): void
    {
        $user = $this->userWithPermissions(['units.view', 'units.create', 'units.delete']);

        $unit = Unit::query()->create([
            'name' => 'Bottle',
            'short_name' => 'Btl',
            'is_active' => true,
        ]);

        DB::table('products')->insert([
            'unit_id' => $unit->id,
            'name' => 'Cough Syrup',
            'sku' => 'SKU-1001',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->delete(route('unit.destroy', $unit))
            ->assertStatus(409)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('units', ['id' => $unit->id]);

        $unused = Unit::query()->create([
            'name' => 'Box',
            'short_name' => 'Box',
            'is_active' => true,
        ]);

        $this->actingAs($user)->delete(route('unit.destroy', $unused))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('units', ['id' => $unused->id]);
    }

    public function test_unit_changes_are_logged_and_permissions_are_seeded(): void
    {
        $user = $this->userWithPermissions(['units.create', 'units.edit', 'units.delete']);

        $this->actingAs($user)->post(route('unit.store'), [
            'name' => 'Strip',
            'short_name' => 'Str',
            'is_active' => '1',
        ])->assertCreated();

        $unit = Unit::query()->where('name', 'Strip')->firstOrFail();

        $this->actingAs($user)->put(route('unit.update', $unit), [
            'name' => 'Strip Pack',
            'short_name' => 'Stp',
            'is_active' => '0',
        ])->assertOk();

        $this->actingAs($user)->delete(route('unit.destroy', $unit))->assertOk();

        $this->assertDatabaseHas('permissions', ['name' => 'units.view', 'guard_name' => 'web']);
        $this->assertDatabaseHas('permissions', ['name' => 'units.create', 'guard_name' => 'web']);
        $this->assertDatabaseHas('permissions', ['name' => 'units.edit', 'guard_name' => 'web']);
        $this->assertDatabaseHas('permissions', ['name' => 'units.delete', 'guard_name' => 'web']);

        $logs = Activity::query()->where('log_name', 'units')->orderBy('id')->get();
        $this->assertCount(3, $logs);
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('event')->all());
        $this->assertTrue($logs->every(fn (Activity $activity): bool => $activity->causer_id === $user->id));
    }

    public function test_active_units_query_returns_only_active_units(): void
    {
        Unit::query()->create(['name' => 'Tablet', 'short_name' => 'Tab', 'is_active' => true]);
        Unit::query()->create(['name' => 'Bottle', 'short_name' => 'Btl', 'is_active' => false]);

        $active = app(UnitInterface::class)->getActiveUnits();

        $this->assertCount(1, $active);
        $this->assertSame('Tablet', $active->first()->name);
    }

    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
