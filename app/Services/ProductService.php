<?php

namespace App\Services;

use App\Interfaces\ProductInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Milon\Barcode\Facades\DNS1DFacade;
use RuntimeException;
use Yajra\DataTables\Facades\DataTables;

class ProductService
{
    public function __construct(protected ProductInterface $productRepository) {}

    public function getDataTable(Request $request): JsonResponse
    {
        $canView = $request->user()?->can('products.view') ?? false;
        $canEdit = $request->user()?->can('products.edit') ?? false;
        $canDelete = $request->user()?->can('products.delete') ?? false;

        return DataTables::of($this->productRepository->getProductQuery())
            ->addIndexColumn()
            ->editColumn('name', fn (Product $product): string => e($product->name))
            ->editColumn('generic_name', fn (Product $product): string => e($product->generic_name ?? '-'))
            ->editColumn('brand_name', fn (Product $product): string => e($product->brand_name ?? '-'))
            ->editColumn('sku', fn (Product $product): string => e($product->sku))
            ->editColumn('barcode', fn (Product $product): string => e($product->barcode ?? '-'))
            ->addColumn('category', fn (Product $product): string => e($product->category?->name ?? '-'))
            ->addColumn('unit', fn (Product $product): string => e($product->unit?->name ?? '-'))
            ->editColumn('prescription_required', fn (Product $product): string => $product->prescription_required
                ? '<span class="inline-block rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Required</span>'
                : '<span class="inline-block rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">Not Required</span>')
            ->editColumn('reorder_level', fn (Product $product): string => number_format((float) $product->reorder_level, 3))
            ->editColumn('is_active', fn (Product $product): string => $product->is_active
                ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>')
            ->editColumn('created_at', fn (Product $product): string => $product->created_at?->format('d M, Y') ?? '-')
            ->addColumn('action', function (Product $product) use ($canView, $canEdit, $canDelete): string {
                $actions = '<div class="flex justify-end gap-2">';

                if ($canView) {
                    $actions .= '
                        <button type="button"
                            class="view-product rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-200"
                            data-id="'.$product->id.'">
                            View
                        </button>
                    ';
                }

                if ($canEdit) {
                    $actions .= '
                        <button type="button"
                            class="edit-product rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$product->id.'">
                            Edit
                        </button>
                    ';
                }

                if ($canDelete) {
                    $actions .= '
                        <button type="button"
                            class="delete-product rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$product->id.'">
                            Delete
                        </button>
                    ';
                }

                $actions .= '</div>';

                return $actions;
            })
            ->filterColumn('category', function ($query, string $keyword): void {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', "%{$keyword}%"));
            })
            ->filterColumn('unit', function ($query, string $keyword): void {
                $query->whereHas('unit', fn ($unitQuery) => $unitQuery->where('name', 'like', "%{$keyword}%"));
            })
            ->rawColumns(['prescription_required', 'is_active', 'action'])
            ->make(true);
    }

    /**
     * Prepare validated input for repository persistence, applying product business rules.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareProductData(array $data, ?Product $product = null): array
    {
        $data = $this->normalizeInput($data, $product);
        $this->assertActiveAssignments($data, $product);

        if ($product === null) {
            if (($data['sku'] ?? '') === '') {
                $data['sku'] = $this->generateUniqueSku();
            }

            $data['barcode'] = $this->generateUniqueBarcode();
        } else {
            // Preserve existing barcode; generate one only for legacy records that have none.
            $data['barcode'] = ($product->barcode ?? '') === ''
                ? $this->generateUniqueBarcode($product->id)
                : $product->barcode;
        }

        return $data;
    }

    /**
     * Generate a predictable, unique SKU in PRD-000001 format.
     */
    public function generateUniqueSku(): string
    {
        for ($sequence = 1; $sequence <= 1000000; $sequence++) {
            $sku = sprintf('PRD-%06d', $sequence);

            if ($this->productRepository->getProductBySku($sku) === null) {
                return $sku;
            }
        }

        throw new RuntimeException('Unable to generate a unique product SKU.');
    }

    /**
     * Generate a unique numeric barcode value (EAN-13 compatible digits, 13 chars).
     */
    public function generateUniqueBarcode(?int $ignoreProductId = null): string
    {
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $base = now()->format('ymd').str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $barcode = $base.$this->ean13CheckDigit($base);

            $query = Product::query()->where('barcode', $barcode);

            if ($ignoreProductId !== null) {
                $query->where('id', '!=', $ignoreProductId);
            }

            if (! $query->exists()) {
                return $barcode;
            }
        }

        throw new RuntimeException('Unable to generate a unique product barcode.');
    }

    public function generateBarcodeSvg(?string $barcode): ?string
    {
        if ($barcode === null || $barcode === '') {
            return null;
        }

        if (! extension_loaded('gd')) {
            return null;
        }

        $type = preg_match('/^\d{13}$/', $barcode) === 1 ? 'EAN13' : 'C128';

        try {
            return DNS1DFacade::getBarcodeSVG($barcode, $type, 2, 60, 'black', false);
        } catch (\Throwable) {
            try {
                return DNS1DFacade::getBarcodeSVG($barcode, 'C128', 2, 60, 'black', false);
            } catch (\Throwable) {
                return null;
            }
        }
    }

    private function ean13CheckDigit(string $digits): string
    {
        $sum = 0;
        $length = strlen($digits);

        for ($i = 0; $i < $length; $i++) {
            $digit = (int) $digits[$i];
            $position = $i + 1; // 1-based from left for 12-digit base
            $sum += ($position % 2 === 0) ? $digit * 3 : $digit;
        }

        return (string) ((10 - ($sum % 10)) % 10);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeInput(array $data, ?Product $product = null): array
    {
        foreach (['category_id', 'unit_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = ($data[$field] === null || $data[$field] === '') ? null : (int) $data[$field];
            }
        }

        foreach (['name', 'generic_name', 'brand_name', 'sku'] as $field) {
            if (is_string($data[$field] ?? null)) {
                $value = trim($data[$field]);
                $data[$field] = $value === '' ? null : $value;
            }
        }

        // Barcodes are always generated by the Milon barcode engine, never supplied manually.
        unset($data['barcode']);

        foreach (['prescription_required', 'is_active'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = (bool) $data[$field];
            }
        }

        if (array_key_exists('reorder_level', $data)) {
            $data['reorder_level'] = $data['reorder_level'] === null || $data['reorder_level'] === ''
                ? 0
                : (float) $data['reorder_level'];
        }

        if ($product !== null) {
            $data['sku'] ??= $product->sku;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertActiveAssignments(array $data, ?Product $product = null): void
    {
        if (array_key_exists('category_id', $data)
            && $data['category_id'] !== null
            && ($product === null || $product->category_id !== $data['category_id'])
            && ! Category::query()->whereKey($data['category_id'])->where('is_active', true)->exists()
        ) {
            throw ValidationException::withMessages([
                'category_id' => 'Only active categories can be assigned to products.',
            ]);
        }

        if (array_key_exists('unit_id', $data)
            && $data['unit_id'] !== null
            && ($product === null || $product->unit_id !== $data['unit_id'])
            && ! Unit::query()->whereKey($data['unit_id'])->where('is_active', true)->exists()
        ) {
            throw ValidationException::withMessages([
                'unit_id' => 'Only active units can be assigned to products.',
            ]);
        }
    }
}
