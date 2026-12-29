<?php

namespace App\Interfaces;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

interface ActivityLogInterface
{
    /**
     * Activity visible to the authenticated user, optionally filtered by branch.
     *
     * @return Builder<Activity>
     */
    public function getActivityQuery(?int $branchId = null): Builder;

    /**
     * @return Collection<int, Branch>
     */
    public function getAllBranches(): Collection;
}
