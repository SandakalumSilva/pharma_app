<?php

namespace App\Repositories;

use App\Interfaces\ProductInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ProductRepository implements ProductInterface
{
    use RecordsActivity;

    /**
     * Attributes tracked in product activity logs.
     *
     * @var list<string>
     */
    private const TRACKED_ATTRIBUTES = [
        'category_id',
        'unit_id',
        'name',
        'generic_name',
        'brand_name',
        'sku',
        'barcode',
        'prescription_required',
        'reorder_level',
        'is_active',
    ];

    /**
     * Tables that may reference products in future modules.
     *
     * @var list<string>
     */
    private const DEPENDENT_TABLES = [
        'product_batches',
        'branch_stocks',
        'stock_movements',
        'purchase_items',
        'sale_items',
    ];

    /**
     * @return Builder<Product>
     */
    public function getProductQuery(): Builder
    {
        return Product::query()
            ->select(
                'id',
                'category_id',
                'unit_id',
                'name',
                'generic_name',
                'brand_name',
                'sku',
                'barcode',
                'prescription_required',
                'reorder_level',
                'is_active',
                'created_at',
            )
            ->with(['category:id,name', 'unit:id,name']);
    }

    public function getAllProducts(): Collection
    {
        return Product::query()
            ->with(['category:id,name', 'unit:id,name'])
            ->orderByDesc('id')
            ->get();
    }

    public function getProductById(int $id): ?Product
    {
        return Product::query()->with(['category:id,name', 'unit:id,name'])->find($id);
    }

    public function getProductBySku(string $sku): ?Product
    {
        return Product::query()->where('sku', $sku)->first();
    }

    public function createProduct(array $data): ?Product
    {
        DB::beginTransaction();

        try {
            $product = Product::create($this->normalizeProductData($data));
            $product->load(['category:id,name', 'unit:id,name']);

            $this->recordActivity(
                Auth::user(),
                'products',
                'created',
                "Created product {$product->name}.",
                array_merge(
                    ['product_id' => $product->id],
                    $product->only(self::TRACKED_ATTRIBUTES),
                ),
                $product
            );

            DB::commit();

            return $product;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to create product: '.$exception->getMessage(), [
                'exception' => $exception,
            ]);

            return null;
        }
    }

    public function updateProduct(Product $product, array $data): bool
    {
        DB::beginTransaction();

        try {
            $oldAttributes = $product->only(self::TRACKED_ATTRIBUTES);
            $updated = $product->update($this->normalizeProductData($data, $product));

            if ($updated) {
                $product->refresh();
                $newAttributes = $product->only(self::TRACKED_ATTRIBUTES);
                $changes = [];

                foreach ($newAttributes as $key => $value) {
                    if (($oldAttributes[$key] ?? null) !== $value) {
                        $changes[$key] = $value;
                    }
                }

                if ($changes !== []) {
                    $this->recordActivity(
                        Auth::user(),
                        'products',
                        'updated',
                        "Updated product {$product->name}.",
                        [
                            'product_id' => $product->id,
                            'sku' => $product->sku,
                            'old' => array_intersect_key($oldAttributes, $changes),
                            'attributes' => $changes,
                        ],
                        $product
                    );
                }
            }

            DB::commit();

            return $updated;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to update product: '.$exception->getMessage(), [
                'exception' => $exception,
                'product_id' => $product->id,
            ]);

            return false;
        }
    }

    public function deleteProduct(Product $product): array
    {
        if ($this->hasDependentRecords($product)) {
            return [
                'status' => false,
                'message' => 'This product is referenced by existing records and cannot be deleted. Deactivate it instead to preserve history.',
                'code' => 409,
            ];
        }

        DB::beginTransaction();

        try {
            $details = [
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'category_id' => $product->category_id,
                'unit_id' => $product->unit_id,
            ];

            $deleted = $product->delete();

            if ($deleted) {
                $this->recordActivity(
                    Auth::user(),
                    'products',
                    'deleted',
                    "Deleted product {$details['name']}.",
                    $details
                );
            }

            DB::commit();

            return [
                'status' => (bool) $deleted,
                'message' => $deleted ? 'Product deleted successfully!' : 'Failed to delete product.',
                'code' => $deleted ? 200 : 500,
            ];
        } catch (QueryException $exception) {
            DB::rollBack();
            Log::warning('Product deletion blocked by database constraint.', [
                'exception' => $exception,
                'product_id' => $product->id,
            ]);

            return [
                'status' => false,
                'message' => 'This product is referenced by existing records and cannot be deleted. Deactivate it instead to preserve history.',
                'code' => 409,
            ];
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to delete product: '.$exception->getMessage(), [
                'exception' => $exception,
                'product_id' => $product->id,
            ]);

            return [
                'status' => false,
                'message' => 'Failed to delete product. Please try again.',
                'code' => 500,
            ];
        }
    }

    public function getActiveProducts(): Collection
    {
        return Product::query()
            ->with(['category:id,name', 'unit:id,name'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function getActiveCategories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function getActiveUnits(): Collection
    {
        return Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'short_name']);
    }

    private function hasDependentRecords(Product $product): bool
    {
        foreach (self::DEPENDENT_TABLES as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'product_id')) {
                continue;
            }

            if (DB::table($table)->where('product_id', $product->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeProductData(array $data, ?Product $product = null): array
    {
        $data['category_id'] = isset($data['category_id']) && $data['category_id'] !== ''
            ? (int) $data['category_id']
            : null;
        $data['unit_id'] = isset($data['unit_id']) && $data['unit_id'] !== ''
            ? (int) $data['unit_id']
            : null;

        $data['name'] = trim((string) ($data['name'] ?? ''));

        foreach (['generic_name', 'brand_name', 'barcode'] as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            $data[$field] = $value === '' ? null : $value;
        }

        $data['sku'] = trim((string) ($data['sku'] ?? ($product?->sku ?? '')));
        $data['prescription_required'] = array_key_exists('prescription_required', $data)
            ? (bool) $data['prescription_required']
            : (bool) ($product?->prescription_required ?? false);
        $data['reorder_level'] = isset($data['reorder_level']) && $data['reorder_level'] !== ''
            ? (float) $data['reorder_level']
            : (float) ($product?->reorder_level ?? 0);
        $data['is_active'] = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : (bool) ($product?->is_active ?? true);

        return $data;
    }
}
