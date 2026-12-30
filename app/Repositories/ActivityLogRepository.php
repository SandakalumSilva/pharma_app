<?php

namespace App\Repositories;

use App\Interfaces\ActivityLogInterface;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class ActivityLogRepository implements ActivityLogInterface
{
    /**
     * @return Builder<Activity>
     */
    public function getActivityQuery(?int $branchId = null): Builder
    {
        $query = Activity::query()
            ->where(function (Builder $query): void {
                $query->whereNotNull('properties->branch_id')
                    ->orWhere('log_name', 'roles')
                    ->orWhere('log_name', 'settings')
                    ->orWhere('log_name', 'units')
                    ->orWhere('log_name', 'categories')
                    ->orWhere('log_name', 'products');
            });

        $user = Auth::user();

        if ($user !== null && ! $user->hasGlobalBranchAccess()) {
            $assignedBranchId = $user->branches->first()?->id;

            if ($assignedBranchId === null) {
                return $query->whereRaw('1 = 0')->orderByDesc('id');
            }

            return $query->where('properties->branch_id', (int) $assignedBranchId)
                ->orderByDesc('id');
        }

        if ($branchId !== null) {
            return $query->whereNotNull('properties->branch_id')
                ->where('properties->branch_id', (int) $branchId)
                ->orderByDesc('id');
        }

        return $query->orderByDesc('id');
    }

    /**
     * @return Collection<int, Branch>
     */
    public function getAllBranches(): Collection
    {
        return Branch::query()
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }
}
