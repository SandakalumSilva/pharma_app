<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Interfaces\ProductInterface;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected ProductService $productService,
        protected ProductInterface $productRepository,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        if ($request->ajax()) {
            return $this->productService->getDataTable($request);
        }

        return view('products.index', [
            'activeCategories' => $this->productRepository->getActiveCategories(),
            'activeUnits' => $this->productRepository->getActiveUnits(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return $this->productService->getDataTable($request);
    }

    public function createProduct(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productRepository->createProduct(
            $this->productService->prepareProductData($request->validated())
        );

        if (! $product) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create product.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Product created successfully!',
            'data' => $product,
        ], 201);
    }

    public function showProduct(Product $product): JsonResponse
    {
        $product->loadMissing(['category:id,name', 'unit:id,name,short_name']);

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'generic_name' => $product->generic_name,
            'brand_name' => $product->brand_name,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'barcode_svg' => $this->productService->generateBarcodeSvg($product->barcode),
            'category' => $product->category?->name,
            'unit' => $product->unit?->name,
            'unit_short_name' => $product->unit?->short_name,
            'prescription_required' => $product->prescription_required,
            'reorder_level' => number_format((float) $product->reorder_level, 3),
            'is_active' => $product->is_active,
            'created_at' => $product->created_at?->format('d M, Y h:i A'),
            'updated_at' => $product->updated_at?->format('d M, Y h:i A'),
        ]);
    }

    public function editProduct(Product $product): JsonResponse
    {
        return response()->json([
            'id' => $product->id,
            'category_id' => $product->category_id,
            'unit_id' => $product->unit_id,
            'name' => $product->name,
            'generic_name' => $product->generic_name,
            'brand_name' => $product->brand_name,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'prescription_required' => $product->prescription_required,
            'reorder_level' => $product->reorder_level,
            'is_active' => $product->is_active,
        ]);
    }

    public function updateProduct(UpdateProductRequest $request, Product $product): JsonResponse
    {
        if (! $this->productRepository->updateProduct(
            $product,
            $this->productService->prepareProductData($request->validated(), $product)
        )) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update product.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Product updated successfully!',
        ]);
    }

    public function deleteProduct(Product $product): JsonResponse
    {
        $result = $this->productRepository->deleteProduct($product);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['code']);
    }
}
