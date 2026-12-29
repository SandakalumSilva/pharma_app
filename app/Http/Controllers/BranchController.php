<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddBranchRequest;
use App\Http\Requests\UpdateBranchRequest;
use App\Interfaces\BranchInterface;
use App\Interfaces\BranchServiceInterface;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function __construct(
        protected BranchServiceInterface $branchService,
        protected BranchInterface $branchRepository,
    ) {}

    public function getAllBranch(Request $request): JsonResponse|View
    {
        if ($request->ajax()) {
            return $this->branchService->getDataTable($request);
        }

        return view('webapps.branch.app');
    }

    public function addBranch(AddBranchRequest $request): JsonResponse
    {
        $branch = $this->branchRepository->createBranch($request->validated());

        if (! $branch) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create branch.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Branch created successfully!',
            'data' => $branch,
        ], 201);
    }

    public function editBranch(Branch $branch): JsonResponse
    {
        return response()->json($branch);
    }

    public function updateBranch(Branch $branch, UpdateBranchRequest $request): JsonResponse
    {
        if (! $this->branchRepository->updateBranch($branch, $request->validated())) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update branch.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Branch updated successfully!',
        ]);
    }

    public function deleteBranch(Branch $branch): JsonResponse
    {
        if (! $this->branchRepository->deleteBranch($branch)) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to delete branch.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Branch deleted successfully!',
        ]);
    }
}
