<?php

namespace App\Services;

use App\Interfaces\CategoryInterface;
use App\Interfaces\CategoryServiceInterface;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CategoryService implements CategoryServiceInterface
{
    public function __construct(protected CategoryInterface $categoryRepository) {}

    public function getDataTable(Request $request): JsonResponse
    {
        $canEdit = $request->user()?->can('categories.edit') ?? false;
        $canDelete = $request->user()?->can('categories.delete') ?? false;

        return DataTables::of($this->categoryRepository->getCategoryQuery())
            ->addIndexColumn()
            ->editColumn('name', fn (Category $category): string => e($category->name))
            ->editColumn('description', function (Category $category): string {
                return filled($category->description)
                    ? nl2br(e($category->description))
                    : '-';
            })
            ->editColumn('is_active', function (Category $category): string {
                return $category->is_active
                    ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                    : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
            })
            ->editColumn('created_at', function (Category $category): string {
                return $category->created_at?->format('d M, Y') ?? '-';
            })
            ->addColumn('action', function (Category $category) use ($canEdit, $canDelete): string {
                $actions = '<div class="flex justify-end gap-2">';

                if ($canEdit) {
                    $actions .= '
                        <button type="button"
                            class="edit-category rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$category->id.'">
                            Edit
                        </button>
                    ';
                }

                if ($canDelete) {
                    $actions .= '
                        <button type="button"
                            class="delete-category rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$category->id.'">
                            Delete
                        </button>
                    ';
                }

                $actions .= '</div>';

                return $actions;
            })
            ->rawColumns(['description', 'is_active', 'action'])
            ->make(true);
    }
}
