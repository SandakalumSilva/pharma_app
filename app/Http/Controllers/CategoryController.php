<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Interfaces\CategoryInterface;
use App\Interfaces\CategoryServiceInterface;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryServiceInterface $categoryService,
        protected CategoryInterface $categoryRepository,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        if ($request->ajax()) {
            return $this->categoryService->getDataTable($request);
        }

        return view('categories.index');
    }

    public function data(Request $request): JsonResponse
    {
        return $this->categoryService->getDataTable($request);
    }

    public function createCategory(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryRepository->createCategory($request->validated());

        if (! $category) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create category.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Category created successfully!',
            'data' => $category,
        ], 201);
    }

    public function editCategory(Category $category): JsonResponse
    {
        return response()->json([
            'id' => $category->id,
            'name' => $category->name,
            'description' => $category->description,
            'is_active' => $category->is_active,
        ]);
    }

    public function updateCategory(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        if (! $this->categoryRepository->updateCategory($category, $request->validated())) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update category.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Category updated successfully!',
        ]);
    }

    public function deleteCategory(Category $category): JsonResponse
    {
        $result = $this->categoryRepository->deleteCategory($category);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['code']);
    }
}
