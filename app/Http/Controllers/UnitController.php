<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Interfaces\UnitInterface;
use App\Interfaces\UnitServiceInterface;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function __construct(
        protected UnitServiceInterface $unitService,
        protected UnitInterface $unitRepository,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        if ($request->ajax()) {
            return $this->unitService->getDataTable($request);
        }

        return view('units.index');
    }

    public function data(Request $request): JsonResponse
    {
        return $this->unitService->getDataTable($request);
    }

    public function createUnit(StoreUnitRequest $request): JsonResponse
    {
        $unit = $this->unitRepository->createUnit($request->validated());

        if (! $unit) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create unit.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Unit created successfully!',
            'data' => $unit,
        ], 201);
    }

    public function editUnit(Unit $unit): JsonResponse
    {
        return response()->json([
            'id' => $unit->id,
            'name' => $unit->name,
            'short_name' => $unit->short_name,
            'is_active' => $unit->is_active,
        ]);
    }

    public function updateUnit(UpdateUnitRequest $request, Unit $unit): JsonResponse
    {
        if (! $this->unitRepository->updateUnit($unit, $request->validated())) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update unit.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Unit updated successfully!',
        ]);
    }

    public function deleteUnit(Unit $unit): JsonResponse
    {
        $result = $this->unitRepository->deleteUnit($unit);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['code']);
    }
}
