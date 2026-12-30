<?php

namespace Tests\Feature;

use App\Interfaces\ProductInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Repositories\ProductRepository;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Milon\Barcode\Facades\DNS1DFacade;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, RoleSeeder::class]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withHeader('Accept', 'application/json');
    }

    public function test_product_routes_require_permissions_and_return_403_for_ajax(): void
    {
        $category = Category::query()->create(['name' => 'Analgesics', 'is_active' => true]);
        $unit = Unit::query()->create(['name' => 'Tablet', 'short_name' => 'Tab', 'is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Paracetamol 500mg',
            'sku' => 'PCM-500',
            'is_active' => true,
        ]);

        $payload = [
            'name' => 'Ibuprofen 400mg',
            'sku' => 'IBU-400',
            'is_active' => '1',
        ];

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('product.index'))->assertForbidden();
        $this->actingAs($user)->get(route('product.data'))->assertForbidden();
        $this->actingAs($user)->post(route('product.store'), $payload)->assertForbidden();
        $this->actingAs($user)->get(route('product.edit', $product))->assertForbidden();
        $this->actingAs($user)->put(route('product.update', $product), $payload)->assertForbidden();
        $this->actingAs($user)->delete(route('product.destroy', $product))->assertForbidden();

        $viewer = $this->userWithPermissions(['products.view']);
        $this->actingAs($viewer)->get(route('product.index'))->assertOk();
        $this->actingAs($viewer)->get(route('product.data'))->assertOk();
        $this->actingAs($viewer)->post(route('product.store'), $payload)->assertForbidden();
    }

    public function test_authorized_user_can_create_product_and_data_table_returns_rows(): void
    {
        $user = $this->userWithPermissions([
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',
        ]);

        $category = Category::query()->create(['name' => 'Analgesics', 'is_active' => true]);
        $unit = Unit::query()->create(['name' => 'Tablet', 'short_name' => 'Tab', 'is_active' => true]);

        $this->actingAs($user)->post(route('product.store'), [
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => '  Paracetamol 500mg  ',
            'generic_name' => '  Paracetamol  ',
            'brand_name' => '  Panadol  ',
            'sku' => '  PCM-500  ',
            'barcode' => 'MANUAL-IGNORED',
            'prescription_required' => '1',
            'reorder_level' => '25.500',
            'is_active' => '1',
        ])->assertCreated()->assertJsonPath('status', true);

        $created = Product::query()->where('sku', 'PCM-500')->firstOrFail();
        $this->assertMatchesRegularExpression('/^\d{13}$/', $created->barcode);
        $this->assertNotSame('MANUAL-IGNORED', $created->barcode);

        $this->assertDatabaseHas('products', [
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Paracetamol',
            'brand_name' => 'Panadol',
            'sku' => 'PCM-500',
            'barcode' => $created->barcode,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'prescription_required' => 1,
            'reorder_level' => 25.5,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($user)
            ->get(route('product.data'), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertCount(1, $response['data']);
        $row = $response['data'][0];
        $this->assertSame(1, $row['DT_RowIndex']);
        $this->assertSame('Paracetamol 500mg', $row['name']);
        $this->assertSame('Paracetamol', $row['generic_name']);
        $this->assertSame('Panadol', $row['brand_name']);
        $this->assertSame('PCM-500', $row['sku']);
        $this->assertSame($created->barcode, $row['barcode']);
        $this->assertSame('Analgesics', $row['category']);
        $this->assertSame('Tablet', $row['unit']);
        $this->assertStringContainsString('Required', $row['prescription_required']);
        $this->assertSame('25.500', $row['reorder_level']);
        $this->assertStringContainsString('Active', $row['is_active']);
        $this->assertStringContainsString('view-product', $row['action']);
        $this->assertStringContainsString('edit-product', $row['action']);
        $this->assertStringContainsString('delete-product', $row['action']);

        $viewer = $this->userWithPermissions(['products.view']);
        $viewerResponse = $this->actingAs($viewer)
            ->get(route('product.data'), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertStringContainsString('view-product', $viewerResponse['data'][0]['action']);
        $this->assertStringNotContainsString('edit-product', $viewerResponse['data'][0]['action']);
        $this->assertStringNotContainsString('delete-product', $viewerResponse['data'][0]['action']);
    }

    public function test_product_validation_enforces_unique_constraints_active_assignments_and_reorder_level(): void
    {
        $user = $this->userWithPermissions(['products.create', 'products.edit']);

        $activeCategory = Category::query()->create(['name' => 'Analgesics', 'is_active' => true]);
        $inactiveCategory = Category::query()->create(['name' => 'Old Category', 'is_active' => false]);
        $activeUnit = Unit::query()->create(['name' => 'Tablet', 'short_name' => 'Tab', 'is_active' => true]);
        $inactiveUnit = Unit::query()->create(['name' => 'Old Unit', 'short_name' => 'Old', 'is_active' => false]);

        Product::query()->create([
            'name' => 'Paracetamol 500mg',
            'sku' => 'PCM-500',
            'barcode' => '8901001000011',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'name' => 'Ibuprofen 400mg',
            'sku' => 'IBU-400',
            'category_id' => $activeCategory->id,
            'unit_id' => $activeUnit->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => '',
            'sku' => 'NEW-001',
            'reorder_level' => -1,
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'reorder_level']);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Duplicate SKU',
            'sku' => 'PCM-500',
        ])->assertStatus(422)->assertJsonValidationErrors(['sku']);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Inactive Category Product',
            'sku' => 'NEW-003',
            'category_id' => $inactiveCategory->id,
            'unit_id' => $activeUnit->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['category_id']);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Inactive Unit Product',
            'sku' => 'NEW-004',
            'category_id' => $activeCategory->id,
            'unit_id' => $inactiveUnit->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['unit_id']);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => str_repeat('A', 201),
            'sku' => str_repeat('S', 61),
            'barcode' => str_repeat('B', 101),
            'generic_name' => str_repeat('G', 201),
            'brand_name' => str_repeat('R', 151),
        ])->assertStatus(422)->assertJsonValidationErrors([
            'name',
            'sku',
            'generic_name',
            'brand_name',
        ]);

        $this->actingAs($user)->put(route('product.update', $product), [
            'name' => 'Ibuprofen 400mg',
            'sku' => 'PCM-500',
            'barcode' => '8901001000011',
            'is_active' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors(['sku']);

        // Same record can keep its own unique SKU and barcode, and retain inactive assignments.
        $product->update(['category_id' => $inactiveCategory->id, 'unit_id' => $inactiveUnit->id]);

        $this->actingAs($user)->put(route('product.update', $product), [
            'name' => 'Ibuprofen 400mg',
            'sku' => 'IBU-400',
            'category_id' => $inactiveCategory->id,
            'unit_id' => $inactiveUnit->id,
            'prescription_required' => '0',
            'reorder_level' => '0',
            'is_active' => '1',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'category_id' => $inactiveCategory->id,
            'unit_id' => $inactiveUnit->id,
        ]);
    }

    public function test_auto_generated_sku_is_unique_and_manual_sku_is_never_overwritten(): void
    {
        $user = $this->userWithPermissions(['products.create']);

        Product::query()->create(['name' => 'Existing', 'sku' => 'PRD-000001', 'is_active' => true]);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Generated One',
            'sku' => '',
        ])->assertCreated();

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Generated Two',
        ])->assertCreated();

        $this->assertDatabaseHas('products', ['name' => 'Generated One', 'sku' => 'PRD-000002']);
        $this->assertDatabaseHas('products', ['name' => 'Generated Two', 'sku' => 'PRD-000003']);
        $this->assertSame(3, Product::query()->distinct()->count('sku'));
    }

    public function test_barcode_is_auto_generated_with_milon_generator_and_manual_input_is_ignored(): void
    {
        $user = $this->userWithPermissions(['products.view', 'products.create', 'products.edit']);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Auto Barcode One',
            'barcode' => 'MANUAL-BARCODE',
        ])->assertCreated();

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Auto Barcode Two',
        ])->assertCreated();

        $first = Product::query()->where('name', 'Auto Barcode One')->firstOrFail();
        $second = Product::query()->where('name', 'Auto Barcode Two')->firstOrFail();

        $this->assertMatchesRegularExpression('/^\d{13}$/', $first->barcode);
        $this->assertMatchesRegularExpression('/^\d{13}$/', $second->barcode);
        $this->assertNotSame($first->barcode, $second->barcode);
        $this->assertStringContainsString('<svg', DNS1DFacade::getBarcodeSVG($first->barcode, 'EAN13', 2, 60, 'black', false));

        $show = $this->actingAs($user)->get(route('product.show', $first))
            ->assertOk()
            ->assertJsonPath('barcode', $first->barcode)
            ->json();

        $this->assertStringContainsString('<svg', $show['barcode_svg']);

        $this->actingAs($user)->put(route('product.update', $first), [
            'name' => 'Auto Barcode One Updated',
            'sku' => $first->sku,
            'barcode' => 'ANOTHER-MANUAL-BARCODE',
        ])->assertOk();

        $this->assertSame($first->barcode, $first->fresh()->barcode);
    }

    public function test_show_and_edit_return_product_details_and_status_change_is_logged_once(): void
    {
        $user = $this->userWithPermissions(['products.view', 'products.edit']);

        $category = Category::query()->create(['name' => 'Antibiotics', 'is_active' => true]);
        $unit = Unit::query()->create(['name' => 'Capsule', 'short_name' => 'Cap', 'is_active' => true]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'brand_name' => 'Amoxil',
            'sku' => 'AMX-500',
            'barcode' => '8901001000028',
            'prescription_required' => true,
            'reorder_level' => 30,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('product.show', $product))
            ->assertOk()
            ->assertJson([
                'id' => $product->id,
                'name' => 'Amoxicillin 500mg',
                'generic_name' => 'Amoxicillin',
                'brand_name' => 'Amoxil',
                'sku' => 'AMX-500',
                'barcode' => '8901001000028',
                'category' => 'Antibiotics',
                'unit' => 'Capsule',
                'unit_short_name' => 'Cap',
                'prescription_required' => true,
                'reorder_level' => '30.000',
                'is_active' => true,
            ]);

        $this->actingAs($user)->get(route('product.edit', $product))
            ->assertOk()
            ->assertJson([
                'id' => $product->id,
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'name' => 'Amoxicillin 500mg',
                'generic_name' => 'Amoxicillin',
                'brand_name' => 'Amoxil',
                'sku' => 'AMX-500',
                'barcode' => '8901001000028',
                'prescription_required' => true,
                'is_active' => true,
            ]);

        $payload = [
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'brand_name' => 'Amoxil',
            'sku' => 'AMX-500',
            'barcode' => '8901001000028',
            'prescription_required' => '1',
            'reorder_level' => '30.000',
            'is_active' => '0',
        ];

        $this->actingAs($user)->put(route('product.update', $product), $payload)
            ->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => 0]);

        // Unchanged submission must not create a duplicate activity record.
        $this->actingAs($user)->put(route('product.update', $product), $payload)
            ->assertOk()->assertJsonPath('status', true);

        $logs = Activity::query()->where('log_name', 'products')->orderBy('id')->get();
        $this->assertCount(1, $logs);
        $this->assertSame('updated', $logs->first()->event);
        $this->assertSame($user->id, $logs->first()->causer_id);
        $this->assertSame(['is_active' => false], $logs->first()->properties['attributes']);
    }

    public function test_product_deletion_is_blocked_when_dependent_records_exist(): void
    {
        $user = $this->userWithPermissions(['products.delete']);

        $product = Product::query()->create([
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMX-500',
            'is_active' => true,
        ]);

        Schema::create('product_batches', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
        });

        try {
            DB::table('product_batches')->insert([
                'product_id' => $product->id,
            ]);

            $this->actingAs($user)->delete(route('product.destroy', $product))
                ->assertStatus(409)
                ->assertJsonPath('status', false)
                ->assertJsonPath('message', 'This product is referenced by existing records and cannot be deleted. Deactivate it instead to preserve history.');

            $this->assertDatabaseHas('products', ['id' => $product->id]);

            DB::table('product_batches')->delete();
        } finally {
            Schema::dropIfExists('product_batches');
        }

        $this->actingAs($user)->delete(route('product.destroy', $product))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_changes_are_logged_and_permissions_are_seeded(): void
    {
        $user = $this->userWithPermissions(['products.create', 'products.edit', 'products.delete']);

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Cetirizine 10mg',
            'sku' => 'CTZ-010',
            'is_active' => '1',
        ])->assertCreated();

        $product = Product::query()->where('sku', 'CTZ-010')->firstOrFail();

        $this->actingAs($user)->put(route('product.update', $product), [
            'name' => 'Cetirizine 10mg Tablet',
            'sku' => 'CTZ-010',
            'is_active' => '1',
        ])->assertOk();

        $this->actingAs($user)->delete(route('product.destroy', $product))->assertOk();

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $this->assertDatabaseHas('permissions', [
                'name' => "products.{$action}",
                'guard_name' => 'web',
            ]);
        }

        $logs = Activity::query()->where('log_name', 'products')->orderBy('id')->get();
        $this->assertCount(3, $logs);
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('event')->all());
        $this->assertTrue($logs->every(fn (Activity $activity): bool => $activity->causer_id === $user->id));
        $this->assertSame('CTZ-010', $logs->first()->properties['sku']);
    }

    public function test_product_activity_appears_as_global_in_activity_log(): void
    {
        $user = $this->userWithPermissions(['products.create']);
        $user->assignRole('Super Admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)->post(route('product.store'), [
            'name' => 'Metformin 500mg',
            'sku' => 'MTF-500',
            'is_active' => '1',
        ])->assertCreated();

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->json();

        $this->assertSame(1, $response['recordsTotal']);
        $this->assertStringContainsString('Created product Metformin 500mg.', $response['data'][0]['description']);
        $this->assertStringContainsString('Global', $response['data'][0]['branch']);
    }

    public function test_repository_methods_and_model_relationships_work(): void
    {
        $activeCategory = Category::query()->create(['name' => 'Analgesics', 'is_active' => true]);
        $inactiveCategory = Category::query()->create(['name' => 'Retired', 'is_active' => false]);
        $activeUnit = Unit::query()->create(['name' => 'Tablet', 'short_name' => 'Tab', 'is_active' => true]);
        $inactiveUnit = Unit::query()->create(['name' => '旧 Unit', 'short_name' => 'Old', 'is_active' => false]);

        $active = Product::query()->create([
            'category_id' => $activeCategory->id,
            'unit_id' => $activeUnit->id,
            'name' => 'Paracetamol 500mg',
            'sku' => 'PCM-500',
            'prescription_required' => false,
            'reorder_level' => 10,
            'is_active' => true,
        ]);
        Product::query()->create([
            'category_id' => $inactiveCategory->id,
            'unit_id' => $inactiveUnit->id,
            'name' => 'Legacy Product',
            'sku' => 'LEG-001',
            'is_active' => false,
        ]);

        $repository = app(ProductInterface::class);

        $this->assertInstanceOf(ProductRepository::class, $repository);
        $this->assertCount(2, $repository->getAllProducts());
        $this->assertSame($active->id, $repository->getProductById($active->id)?->id);
        $this->assertSame($active->id, $repository->getProductBySku('PCM-500')?->id);
        $this->assertNull($repository->getProductBySku('UNKNOWN'));
        $this->assertCount(1, $repository->getActiveProducts());
        $this->assertCount(1, $repository->getActiveCategories());
        $this->assertCount(1, $repository->getActiveUnits());

        $active->refresh();
        $this->assertTrue($active->category->is($activeCategory));
        $this->assertTrue($active->unit->is($activeUnit));
        $this->assertFalse($active->prescription_required);
        $this->assertTrue($active->is_active);
        $this->assertSame('10.000', $active->reorder_level);
    }

    public function test_data_table_supports_search_sorting_and_pagination(): void
    {
        $user = $this->userWithPermissions(['products.view']);

        $category = Category::query()->create(['name' => 'Antibiotics', 'is_active' => true]);
        $unit = Unit::query()->create(['name' => 'Capsule', 'short_name' => 'Cap', 'is_active' => true]);

        foreach (['Amoxicillin 500mg', 'Azithromycin 500mg', 'Paracetamol 500mg'] as $name) {
            Product::query()->create([
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'name' => $name,
                'sku' => strtoupper(substr($name, 0, 3)).'-500',
                'is_active' => true,
            ]);
        }

        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'generic_name', 'name' => 'generic_name', 'searchable' => 'true', 'orderable' => 'false'],
            ['data' => 'brand_name', 'name' => 'brand_name', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'sku', 'name' => 'sku', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'barcode', 'name' => 'barcode', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'category', 'name' => 'category', 'searchable' => 'true', 'orderable' => 'false'],
            ['data' => 'unit', 'name' => 'unit', 'searchable' => 'true', 'orderable' => 'false'],
            ['data' => 'prescription_required', 'name' => 'prescription_required', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'reorder_level', 'name' => 'reorder_level', 'searchable' => 'false', 'orderable' => 'true'],
            ['data' => 'is_active', 'name' => 'is_active', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'created_at', 'name' => 'created_at', 'searchable' => 'false', 'orderable' => 'true'],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'id', 'name' => 'id', 'searchable' => 'false', 'orderable' => 'true'],
        ];

        $searched = $this->actingAs($user)
            ->get(route('product.data', [
                'draw' => 1,
                'columns' => $columns,
                'search' => ['value' => 'Azithro'],
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(1, $searched['recordsFiltered']);
        $this->assertSame('Azithromycin 500mg', $searched['data'][0]['name']);

        $byCategory = $this->actingAs($user)
            ->get(route('product.data', [
                'draw' => 2,
                'columns' => $columns,
                'search' => ['value' => 'Antibiotics'],
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(3, $byCategory['recordsFiltered']);

        $sorted = $this->actingAs($user)
            ->get(route('product.data', [
                'draw' => 3,
                'columns' => $columns,
                'order' => [['column' => 1, 'dir' => 'asc']],
                'start' => 0,
                'length' => 2,
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json();

        $this->assertSame(3, $sorted['recordsTotal']);
        $this->assertCount(2, $sorted['data']);
        $this->assertSame('Amoxicillin 500mg', $sorted['data'][0]['name']);
        $this->assertSame('Azithromycin 500mg', $sorted['data'][1]['name']);
    }

    public function test_product_seeder_creates_ten_products_idempotently(): void
    {
        $this->seed(ProductSeeder::class);
        $this->seed(ProductSeeder::class);

        $this->assertSame(10, Product::query()->count());
        $this->assertSame(10, Product::query()->distinct()->count('sku'));
        $this->assertSame(10, Product::query()->whereNotNull('barcode')->distinct()->count('barcode'));

        $expected = [
            'Paracetamol 500mg',
            'Amoxicillin 500mg',
            'Cetirizine 10mg',
            'Omeprazole 20mg',
            'Metformin 500mg',
            'Ibuprofen 400mg',
            'Vitamin C 500mg',
            'Azithromycin 500mg',
            'Amlodipine 5mg',
            'ORS Sachet',
        ];

        foreach ($expected as $name) {
            $this->assertDatabaseHas('products', ['name' => $name, 'is_active' => 1]);
        }

        $paracetamol = Product::query()->with(['category', 'unit'])->where('sku', 'PCM-500')->firstOrFail();
        $this->assertSame('Analgesics', $paracetamol->category?->name);
        $this->assertSame('Tablet', $paracetamol->unit?->name);
        $this->assertTrue($paracetamol->prescription_required === false);
        $this->assertSame('50.000', $paracetamol->reorder_level);

        $amoxicillin = Product::query()->where('sku', 'AMX-500')->firstOrFail();
        $this->assertTrue($amoxicillin->prescription_required);
    }

    public function test_sidebar_products_link_points_to_product_index(): void
    {
        $user = $this->userWithPermissions(['products.view']);

        $this->actingAs($user)
            ->get(route('product.index'))
            ->assertOk()
            ->assertSee('href="'.route('product.index').'"', false)
            ->assertSee('Products');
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
