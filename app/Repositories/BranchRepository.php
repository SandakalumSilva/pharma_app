<?php

namespace App\Repositories;

use App\Interfaces\BranchInterface;
use App\Models\Branch;
use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class BranchRepository implements BranchInterface
{
    use RecordsActivity;

    public function getBranchQuery(): Builder
    {
        return Branch::query()
            ->select('id', 'name', 'city', 'is_active')
            ->orderByDesc('id');
    }

    public function createBranch(array $data): ?Branch
    {
        DB::beginTransaction();

        try {
            $branch = Branch::create($this->normalizeBranchData($data));

            $this->recordActivity(
                Auth::user(),
                'branches',
                'created',
                "Created branch {$branch->name}.",
                [
                    'branch_id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                ],
                $branch
            );

            DB::commit();

            return $branch;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to create branch: '.$exception->getMessage(), [
                'exception' => $exception,
            ]);

            return null;
        }
    }

    public function updateBranch(Branch $branch, array $data): bool
    {
        DB::beginTransaction();

        try {
            $oldAttributes = $branch->only(['name', 'code', 'city', 'is_active']);
            $updated = $branch->update($this->normalizeBranchData($data));

            if ($updated) {
                $this->recordActivity(
                    Auth::user(),
                    'branches',
                    'updated',
                    "Updated branch {$branch->name}.",
                    [
                        'branch_id' => $branch->id,
                        'name' => $branch->name,
                        'old' => $oldAttributes,
                        'attributes' => $branch->only(['name', 'code', 'city', 'is_active']),
                    ],
                    $branch
                );
            }

            DB::commit();

            return $updated;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to update branch: '.$exception->getMessage(), [
                'exception' => $exception,
                'branch_id' => $branch->id,
            ]);

            return false;
        }
    }

    public function deleteBranch(Branch $branch): bool
    {
        DB::beginTransaction();

        try {
            $branchDetails = [
                'branch_id' => $branch->id,
                'name' => $branch->name,
                'code' => $branch->code,
            ];
            $deleted = $branch->delete();

            if ($deleted) {
                $this->recordActivity(
                    Auth::user(),
                    'branches',
                    'deleted',
                    "Deleted branch {$branchDetails['name']}.",
                    $branchDetails
                );
            }

            DB::commit();

            return $deleted;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to delete branch: '.$exception->getMessage(), [
                'exception' => $exception,
                'branch_id' => $branch->id,
            ]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeBranchData(array $data): array
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
