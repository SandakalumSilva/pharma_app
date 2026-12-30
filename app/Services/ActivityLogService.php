<?php

namespace App\Services;

use App\Interfaces\ActivityLogInterface;
use App\Interfaces\ActivityLogServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;

class ActivityLogService implements ActivityLogServiceInterface
{
    public function __construct(protected ActivityLogInterface $activityLogRepository) {}

    public function getDataTable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        $branchNames = $this->activityLogRepository->getAllBranches()->pluck('name', 'id');

        return DataTables::of($this->activityLogRepository->getActivityQuery($branchId))
            ->addIndexColumn()
            ->editColumn('created_at', function (Activity $activity): string {
                return $activity->created_at?->format('d M, Y h:i A') ?? '-';
            })
            ->addColumn('causer', function (Activity $activity): string {
                return e($activity->causer?->name ?? 'System');
            })
            ->addColumn('branch', function (Activity $activity) use ($branchNames): string {
                $branchId = $activity->getProperty('branch_id');

                if ($branchId === null) {
                    return in_array($activity->log_name, ['roles', 'settings', 'units', 'categories', 'products'], true)
                        ? '<span class="inline-block rounded-md bg-purple-50 px-2 py-1 text-xs font-medium text-purple-700">Global</span>'
                        : '-';
                }

                $name = $branchNames[(int) $branchId]
                    ?? $activity->getProperty('branch_name')
                    ?? $activity->getProperty('name')
                    ?? "Branch #{$branchId}";

                return '<span class="inline-block rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700">'
                    .e($name)
                    .'</span>';
            })
            ->editColumn('description', function (Activity $activity): string {
                $description = e($activity->description);
                $event = $activity->event !== null && $activity->event !== ''
                    ? '<span class="ml-2 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">'
                        .e($activity->event)
                        .'</span>'
                    : '';

                return $description.$event;
            })
            ->addColumn('properties', function (Activity $activity): string {
                $properties = $activity->properties?->toArray() ?? [];
                unset($properties['branch_id']);

                $chips = [];
                foreach ($properties as $key => $value) {
                    if (is_array($value)) {
                        if (array_is_list($value)) {
                            $value = implode(', ', array_filter(
                                $value,
                                static fn (mixed $item): bool => is_scalar($item),
                            ));
                        } else {
                            $parts = [];
                            foreach ($value as $nestedKey => $nestedValue) {
                                if (is_scalar($nestedValue)) {
                                    $parts[] = (string) $nestedKey.'='.(string) $nestedValue;
                                }
                            }
                            $value = implode(', ', $parts);
                        }
                    }

                    if (! is_scalar($value) || $value === '') {
                        continue;
                    }

                    $label = Str::headline(str_replace('_', ' ', (string) $key));
                    $chips[] = '<span class="inline-block rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-700 mr-1 mb-1">'
                        .e($label.': '.(string) $value)
                        .'</span>';
                }

                return $chips !== [] ? implode('', $chips) : '-';
            })
            ->rawColumns(['branch', 'description', 'properties'])
            ->make(true);
    }
}
