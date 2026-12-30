<?php

namespace App\Repositories;

use App\Interfaces\UnitInterface;
use App\Models\Unit;
use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class UnitRepository implements UnitInterface
{
    use RecordsActivity;

    public function getUnitQuery(): Builder
    {
        return Unit::query()
            ->select('id', 'name', 'short_name', 'is_active', 'created_at')
            ->orderByDesc('id');
    }

    public function getUnitById(int $id): ?Unit
    {
        return Unit::query()->find($id);
    }

    public function createUnit(array $data): ?Unit
    {
        DB::beginTransaction();

        try {
            $unit = Unit::create($this->normalizeUnitData($data));

            $this->recordActivity(
                Auth::user(),
                'units',
                'created',
                "Created unit {$unit->name}.",
                [
                    'unit_id' => $unit->id,
                    'name' => $unit->name,
                    'short_name' => $unit->short_name,
                    'is_active' => $unit->is_active,
                ],
                $unit
            );

            DB::commit();

            return $unit;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to create unit: '.$exception->getMessage(), [
                'exception' => $exception,
            ]);

            return null;
        }
    }

    public function updateUnit(Unit $unit, array $data): bool
    {
        DB::beginTransaction();

        try {
            $oldAttributes = $unit->only(['name', 'short_name', 'is_active']);
            $updated = $unit->update($this->normalizeUnitData($data));

            if ($updated) {
                $unit->refresh();
                $newAttributes = $unit->only(['name', 'short_name', 'is_active']);
                $changes = [];

                foreach ($newAttributes as $key => $value) {
                    if (($oldAttributes[$key] ?? null) !== $value) {
                        $changes[$key] = $value;
                    }
                }

                if ($changes !== []) {
                    $this->recordActivity(
                        Auth::user(),
                        'units',
                        'updated',
                        "Updated unit {$unit->name}.",
                        [
                            'unit_id' => $unit->id,
                            'old' => array_intersect_key($oldAttributes, $changes),
                            'attributes' => $changes,
                        ],
                        $unit
                    );
                }
            }

            DB::commit();

            return $updated;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to update unit: '.$exception->getMessage(), [
                'exception' => $exception,
                'unit_id' => $unit->id,
            ]);

            return false;
        }
    }

    public function deleteUnit(Unit $unit): array
    {
        if ($unit->products()->exists()) {
            return [
                'status' => false,
                'message' => 'This unit is used by one or more products and cannot be deleted.',
                'code' => 409,
            ];
        }

        DB::beginTransaction();

        try {
            $details = [
                'unit_id' => $unit->id,
                'name' => $unit->name,
                'short_name' => $unit->short_name,
            ];

            $deleted = $unit->delete();

            if ($deleted) {
                $this->recordActivity(
                    Auth::user(),
                    'units',
                    'deleted',
                    "Deleted unit {$details['name']}.",
                    $details
                );
            }

            DB::commit();

            return [
                'status' => (bool) $deleted,
                'message' => $deleted ? 'Unit deleted successfully!' : 'Failed to delete unit.',
                'code' => $deleted ? 200 : 500,
            ];
        } catch (QueryException $exception) {
            DB::rollBack();
            Log::warning('Unit deletion blocked by database constraint.', [
                'exception' => $exception,
                'unit_id' => $unit->id,
            ]);

            return [
                'status' => false,
                'message' => 'This unit is used by existing records and cannot be deleted.',
                'code' => 409,
            ];
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to delete unit: '.$exception->getMessage(), [
                'exception' => $exception,
                'unit_id' => $unit->id,
            ]);

            return [
                'status' => false,
                'message' => 'Failed to delete unit. Please try again.',
                'code' => 500,
            ];
        }
    }

    public function getActiveUnits(): Collection
    {
        return Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'short_name']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeUnitData(array $data): array
    {
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['short_name'] = trim((string) ($data['short_name'] ?? ''));
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
