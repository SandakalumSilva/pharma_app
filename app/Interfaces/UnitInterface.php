<?php

namespace App\Interfaces;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface UnitInterface
{
    public function getUnitQuery(): Builder;

    public function getUnitById(int $id): ?Unit;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUnit(array $data): ?Unit;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUnit(Unit $unit, array $data): bool;

    /**
     * @return array{status: bool, message: string, code: int}
     */
    public function deleteUnit(Unit $unit): array;

    /**
     * @return Collection<int, Unit>
     */
    public function getActiveUnits(): Collection;
}
