<?php

namespace App\Services;

use App\Interfaces\UnitInterface;
use App\Interfaces\UnitServiceInterface;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UnitService implements UnitServiceInterface
{
    public function __construct(protected UnitInterface $unitRepository) {}

    public function getDataTable(Request $request): JsonResponse
    {
        $canEdit = $request->user()?->can('units.edit') ?? false;
        $canDelete = $request->user()?->can('units.delete') ?? false;

        return DataTables::of($this->unitRepository->getUnitQuery())
            ->addIndexColumn()
            ->editColumn('name', fn (Unit $unit): string => e($unit->name))
            ->editColumn('short_name', fn (Unit $unit): string => e($unit->short_name))
            ->editColumn('is_active', function (Unit $unit): string {
                return $unit->is_active
                    ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                    : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
            })
            ->editColumn('created_at', function (Unit $unit): string {
                return $unit->created_at?->format('d M, Y') ?? '-';
            })
            ->addColumn('action', function (Unit $unit) use ($canEdit, $canDelete): string {
                $actions = '<div class="flex justify-end gap-2">';

                if ($canEdit) {
                    $actions .= '
                        <button type="button"
                            class="edit-unit rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$unit->id.'">
                            Edit
                        </button>
                    ';
                }

                if ($canDelete) {
                    $actions .= '
                        <button type="button"
                            class="delete-unit rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$unit->id.'">
                            Delete
                        </button>
                    ';
                }

                $actions .= '</div>';

                return $actions;
            })
            ->rawColumns(['is_active', 'action'])
            ->make(true);
    }
}
