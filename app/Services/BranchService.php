<?php

namespace App\Services;

use App\Interfaces\BranchInterface;
use App\Interfaces\BranchServiceInterface;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class BranchService implements BranchServiceInterface
{
    public function __construct(protected BranchInterface $branchRepository) {}

    public function getDataTable(Request $request): JsonResponse
    {
        return DataTables::of($this->branchRepository->getBranchQuery())
            ->addIndexColumn()
            ->addColumn('action', function (Branch $branch): string {
                return '
                <div class="flex justify-end gap-2">
                    <button type="button"
                        class="edit-branch rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                        data-id="'.$branch->id.'">
                        Edit
                    </button>

                    <button type="button"
                        class="delete-branch rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                        data-id="'.$branch->id.'">
                        Delete
                    </button>
                </div>
            ';
            })
            ->editColumn('is_active', function (Branch $branch): string {
                return $branch->is_active
                    ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                    : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
            })
            ->rawColumns(['action', 'is_active'])
            ->make(true);
    }
}
