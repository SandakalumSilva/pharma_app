<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Interfaces\RoleInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(protected RoleInterface $roleRepository) {}

    public function index(): View
    {
        return view('webapps.roles.app', [
            'groupedPermissions' => $this->roleRepository->getGroupedPermissions(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return $this->roleRepository->getRoleDataTable($request);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->roleRepository->createRole($request->validated());

        if (! $role) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create role.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Role created successfully!',
            'data' => $role,
        ], 201);
    }

    public function edit(Role $role): JsonResponse
    {
        return response()->json($this->roleRepository->getRoleDetails($role));
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json($this->roleRepository->getRoleDetails($role));
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        if (! $this->roleRepository->updateRole($role, $request->validated())) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update role.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Role updated successfully!',
        ]);
    }

    public function destroy(Role $role): JsonResponse
    {
        $result = $this->roleRepository->deleteRole($role);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['code']);
    }
}
