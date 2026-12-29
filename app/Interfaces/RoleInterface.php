<?php

namespace App\Interfaces;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

interface RoleInterface
{
    public function getRoleQuery(): Builder;

    public function getRoleDataTable(Request $request): JsonResponse;

    /**
     * @return Collection<string, Collection<int, Permission>>
     */
    public function getGroupedPermissions(): Collection;

    /**
     * @return array<string, mixed>
     */
    public function getRoleDetails(Role $role): array;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRole(array $data): ?Role;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRole(Role $role, array $data): bool;

    /**
     * @return array{status: bool, message: string, code: int}
     */
    public function deleteRole(Role $role): array;
}
