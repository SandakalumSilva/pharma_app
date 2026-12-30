<?php

namespace Tests\Feature;

use App\Interfaces\CategoryInterface;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, RoleSeeder::class]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withHeader('Accept', 'application/json');
    }

    public function test_category_routes_require_permissions_and_return_403_for_ajax(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Analgesics',
            'description' => 'Pain relief medicines.',
            'is_active' => true,
        ]);

        $payload = [
            'name' => 'Antibiotics',
            'description' => 'Bacterial infection medicines.',
            'is_active' => '1',
        ];

        $this->actingAs($user)->get(route('category.index'))->assertForbidden();
        $this->actingAs($user)->get(route('category.data'))->assertForbidden();
        $this->actingAs($user)->post(route('category.store'), $payload)->assertForbidden();
        $this->actingAs($user)->get(route('category.edit', $category))->assertForbidden();
        $this->actingAs($user)->put(route('category.update', $category), $payload)->assertForbidden();
        $this->actingAs($user)->delete(route('category.destroy', $category))->assertForbidden();

        $viewer = $this->userWithPermissions(['categories.view']);
        $this->actingAs($viewer)->get(route('category.index'))->assertOk();
        $this->actingAs($viewer)->get(route('category.data'))->assertOk();
        $this->actingAs($viewer)->post(route('category.store'), $payload)->assertForbidden();
    }

    public function test_authorized_user_can_create_category_and_data_table_returns_rows(): void
    {
        $user = $this->userWithPermissions([
            'categories.view',
            'categories.create',
            'categories.edit',
            'categories.delete',
        ]);

        $this->actingAs($user)->post(route('category.store'), [
            'name' => '  Analgesics  ',
            'description' => '  Pain relief medicines.  ',
            'is_active' => '1',
        ])->assertCreated()->assertJsonPath('status', true);

        $this->assertDatabaseHas('categories', [
            'name' => 'Analgesics',
            'description' => 'Pain relief medicines.',
            'is_active' => 1,
        ]);

        $response = $this->actingAs($user)
            ->get(route('category.data'), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertCount(1, $response['data']);
        $this->assertSame(1, $response['data'][0]['DT_RowIndex']);
        $this->assertSame('Analgesics', $response['data'][0]['name']);
        $this->assertStringContainsString('Pain relief medicines.', $response['data'][0]['description']);
        $this->assertStringContainsString('Active', $response['data'][0]['is_active']);
        $this->assertStringContainsString('edit-category', $response['data'][0]['action']);
        $this->assertStringContainsString('delete-category', $response['data'][0]['action']);

        $viewer = $this->userWithPermissions(['categories.view']);
        $viewerResponse = $this->actingAs($viewer)
            ->get(route('category.data'), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertStringNotContainsString('edit-category', $viewerResponse['data'][0]['action']);
        $this->assertStringNotContainsString('delete-category', $viewerResponse['data'][0]['action']);
    }

    public function test_category_validation_rejects_duplicates_and_required_fields(): void
    {
        $user = $this->userWithPermissions(['categories.view', 'categories.create', 'categories.edit']);

        Category::query()->create([
            'name' => 'Analgesics',
            'description' => null,
            'is_active' => true,
        ]);

        $category = Category::query()->create([
            'name' => 'Antibiotics',
            'description' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('category.store'), [
            'name' => '',
        ])->assertStatus(422)->assertJsonValidationErrors(['name']);

        $this->actingAs($user)->post(route('category.store'), [
            'name' => str_repeat('A', 151),
        ])->assertStatus(422)->assertJsonValidationErrors(['name']);

        $this->actingAs($user)->post(route('category.store'), [
            'name' => '  Analgesics  ',
            'is_active' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['name']);

        $this->actingAs($user)->put(route('category.update', $category), [
            'name' => 'Analgesics',
            'is_active' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['name']);

        // Same record can keep its own unique name with nullable description and inactive status.
        $this->actingAs($user)->put(route('category.update', $category), [
            'name' => 'Antibiotics',
            'description' => '',
            'is_active' => '0',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Antibiotics',
            'description' => null,
            'is_active' => 0,
        ]);
    }

    public function test_edit_returns_category_details_and_status_changes_are_logged_once(): void
    {
        $user = $this->userWithPermissions(['categories.view', 'categories.edit']);

        $category = Category::query()->create([
            'name' => 'Vitamins',
            'description' => 'Daily supplements.',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('category.edit', $category))
            ->assertOk()
            ->assertJson([
                'id' => $category->id,
                'name' => 'Vitamins',
                'description' => 'Daily supplements.',
                'is_active' => true,
            ]);

        $this->actingAs($user)->put(route('category.update', $category), [
            'name' => 'Vitamins',
            'description' => 'Daily supplements.',
            'is_active' => '0',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_active' => 0]);

        // Submitting unchanged values must not create a duplicate activity entry.
        $this->actingAs($user)->put(route('category.update', $category), [
            'name' => 'Vitamins',
            'description' => 'Daily supplements.',
            'is_active' => '0',
        ])->assertOk()->assertJsonPath('status', true);

        $logs = Activity::query()->where('log_name', 'categories')->orderBy('id')->get();
        $this->assertCount(1, $logs);
        $this->assertSame('status changed', $logs->first()->event);
        $this->assertSame($user->id, $logs->first()->causer_id);
    }

    public function test_category_can_be_deleted_and_deletion_is_blocked_when_products_reference_it(): void
    {
        $user = $this->userWithPermissions(['categories.view', 'categories.create', 'categories.delete']);

        $category = Category::query()->create([
            'name' => 'Analgesics',
            'description' => null,
            'is_active' => true,
        ]);

        DB::table('products')->insert([
            'category_id' => $category->id,
            'name' => 'Pain Relief Tablet',
            'sku' => 'SKU-2001',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->delete(route('category.destroy', $category))
            ->assertStatus(409)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $unused = Category::query()->create([
            'name' => 'Antibiotics',
            'description' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user)->delete(route('category.destroy', $unused))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('categories', ['id' => $unused->id]);
    }

    public function test_category_changes_are_logged_and_permissions_are_seeded(): void
    {
        $user = $this->userWithPermissions(['categories.create', 'categories.edit', 'categories.delete']);

        $this->actingAs($user)->post(route('category.store'), [
            'name' => 'Antihistamines',
            'description' => 'Allergy relief.',
            'is_active' => '1',
        ])->assertCreated();

        $category = Category::query()->where('name', 'Antihistamines')->firstOrFail();

        $this->actingAs($user)->put(route('category.update', $category), [
            'name' => 'Antihistamines & Allergy',
            'description' => 'Allergy and hay fever relief.',
            'is_active' => '1',
        ])->assertOk();

        $this->actingAs($user)->delete(route('category.destroy', $category))->assertOk();

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $this->assertDatabaseHas('permissions', [
                'name' => "categories.{$action}",
                'guard_name' => 'web',
            ]);
        }

        $logs = Activity::query()->where('log_name', 'categories')->orderBy('id')->get();
        $this->assertCount(3, $logs);
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('event')->all());
        $this->assertTrue($logs->every(fn (Activity $activity): bool => $activity->causer_id === $user->id));
    }

    public function test_active_categories_query_returns_only_active_categories(): void
    {
        Category::query()->create(['name' => 'Analgesics', 'is_active' => true]);
        Category::query()->create(['name' => 'Antibiotics', 'is_active' => false]);

        $active = app(CategoryInterface::class)->getActiveCategories();

        $this->assertCount(1, $active);
        $this->assertSame('Analgesics', $active->first()->name);
    }

    public function test_data_table_supports_search_sorting_and_pagination(): void
    {
        $user = $this->userWithPermissions(['categories.view']);

        foreach (['Analgesics', 'Antibiotics', 'Cardiovascular'] as $name) {
            Category::query()->create(['name' => $name, 'is_active' => true]);
        }

        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'description', 'name' => 'description', 'searchable' => 'true', 'orderable' => 'false'],
            ['data' => 'is_active', 'name' => 'is_active', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'created_at', 'name' => 'created_at', 'searchable' => 'false', 'orderable' => 'true'],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'id', 'name' => 'id', 'searchable' => 'false', 'orderable' => 'true'],
        ];

        $searched = $this->actingAs($user)
            ->get(route('category.data', [
                'draw' => 1,
                'columns' => $columns,
                'search' => ['value' => 'Cardio'],
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(1, $searched['recordsFiltered']);
        $this->assertSame(1, $searched['data'][0]['DT_RowIndex']);
        $this->assertSame('Cardiovascular', $searched['data'][0]['name']);

        $sorted = $this->actingAs($user)
            ->get(route('category.data', [
                'draw' => 2,
                'columns' => $columns,
                'order' => [['column' => 1, 'dir' => 'asc']],
                'start' => 0,
                'length' => 2,
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(3, $sorted['recordsTotal']);
        $this->assertCount(2, $sorted['data']);
        $this->assertSame(1, $sorted['data'][0]['DT_RowIndex']);
        $this->assertSame(2, $sorted['data'][1]['DT_RowIndex']);
        $this->assertSame('Analgesics', $sorted['data'][0]['name']);
        $this->assertSame('Antibiotics', $sorted['data'][1]['name']);
    }

    public function test_category_activity_appears_as_global_in_activity_log(): void
    {
        $user = $this->userWithPermissions(['categories.create']);
        $user->assignRole('Super Admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)->post(route('category.store'), [
            'name' => 'Antibiotics',
            'is_active' => '1',
        ])->assertCreated();

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->json();

        $this->assertSame(1, $response['recordsTotal']);
        $this->assertStringContainsString('Created category Antibiotics.', $response['data'][0]['description']);
        $this->assertStringContainsString('Global', $response['data'][0]['branch']);
    }

    public function test_category_seeder_creates_ten_real_pharmacy_categories_idempotently(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $realNames = [
            'Analgesics',
            'Antipyretics',
            'Antibiotics',
            'Antihistamines',
            'Antitussives & Expectorants',
            'Gastrointestinal',
            'Cardiovascular',
            'Antidiabetics',
            'Vitamins & Supplements',
            'Topical & Ointments',
        ];

        foreach ($realNames as $name) {
            $this->assertDatabaseHas('categories', ['name' => $name, 'is_active' => 1]);
        }

        $this->assertSame(10, Category::query()->count());
    }

    /**
     * @param  list<string>  $permissions
     */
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
