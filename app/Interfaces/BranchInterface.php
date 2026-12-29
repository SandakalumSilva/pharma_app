<?php

namespace App\Interfaces;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;

interface BranchInterface
{
    public function getBranchQuery(): Builder;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBranch(array $data): ?Branch;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBranch(Branch $branch, array $data): bool;

    public function deleteBranch(Branch $branch): bool;
}
