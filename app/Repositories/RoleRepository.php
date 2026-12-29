<?php

namespace App\Repositories;

use App\Interfaces\RoleInterface;
use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class RoleRepository implements RoleInterface
{
    use RecordsActivity;

    /** @var list<string> */
    protected const SYSTEM_ROLES = ['super admin', 'admin', 'super-admin', 'super_admin'];

    public function getRoleQuery(): Builder
    {
        return Role::query()
            ->select('id', 'name', 'guard_name', 'created_at')
            ->withCount(['permissions', 'users'])
            ->orderByDesc('id');
    }

    public function getRoleDataTable(Request $request): JsonResponse
    {
        return DataTables::of($this->getRoleQuery())
            ->addIndexColumn()
            ->editColumn('permissions_count', function (Role $role): string {
                return '<span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">'
                    .$role->permissions_count.' '.Str::plural('Permission', $role->permissions_count)
                    .'</span>';
            })
            ->editColumn('created_at', function (Role $role): string {
                return $role->created_at?->format('d M, Y') ?? '-';
            })
            ->addColumn('action', function (Role $role): string {
                $actions = '
                    <button type="button"
                        class="view-role rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-200"
                        data-id="'.$role->id.'"
                        data-view-url="'.route('roles.show', $role->id).'">
                        View
                    </button>

                    <button type="button"
                        class="edit-role rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                        data-id="'.$role->id.'"
                        data-edit-url="'.route('roles.edit', $role->id).'"
                        data-update-url="'.route('roles.update', $role->id).'">
                        Edit
                    </button>
                ';

                if (! $this->isSystemRole($role) && $role->users_count === 0) {
                    $actions .= '
                        <button type="button"
                            class="delete-role rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$role->id.'"
                            data-delete-url="'.route('roles.destroy', $role->id).'">
                            Delete
                        </button>
                    ';
                }

                return '<div class="flex justify-end gap-2">'.$actions.'</div>';
            })
            ->rawColumns(['permissions_count', 'action'])
            ->make(true);
    }

    public function getGroupedPermissions(): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->groupBy(function (Permission $permission): string {
                return Str::headline(Str::before($permission->name, '.'));
            });
    }

    public function getRoleDetails(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'permissions' => $role->getPermissionNames()->values()->all(),
            'created_at' => $role->created_at?->format('d M, Y h:i A'),
            'updated_at' => $role->updated_at?->format('d M, Y h:i A'),
        ];
    }

    public function createRole(array $data): ?Role
    {
        DB::beginTransaction();

        try {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $permissions = $this->resolveAssignablePermissions($data['permissions'] ?? []);
            $role->syncPermissions($permissions);

            $this->recordActivity(
                Auth::user(),
                'roles',
                'created',
                "Created role {$role->name}.",
                [
                    'role_id' => $role->id,
                    'name' => $role->name,
                    'guard_name' => $role->guard_name,
                    'permissions' => $permissions,
                ],
                $role
            );

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            DB::commit();

            return $role;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to create role: '.$exception->getMessage(), [
                'exception' => $exception,
            ]);

            return null;
        }
    }

    public function updateRole(Role $role, array $data): bool
    {
        $oldName = $role->name;
        $oldPermissions = $role->getPermissionNames()->values()->all();

        DB::beginTransaction();

        try {
            $role->update(['name' => $data['name']]);

            $newPermissions = $oldPermissions;
            $permissionsChanged = false;

            if (array_key_exists('permissions', $data) || ! empty($data['permissions_submitted'])) {
                $newPermissions = $this->resolveAssignablePermissions($data['permissions'] ?? []);
                $permissionsChanged = array_diff($oldPermissions, $newPermissions) !== []
                    || array_diff($newPermissions, $oldPermissions) !== [];

                if ($permissionsChanged) {
                    $role->syncPermissions($newPermissions);
                }
            }

            if ($oldName !== $role->name) {
                $this->recordActivity(
                    Auth::user(),
                    'roles',
                    'updated',
                    "Updated role {$role->name}.",
                    [
                        'role_id' => $role->id,
                        'old' => ['name' => $oldName],
                        'attributes' => ['name' => $role->name],
                    ],
                    $role
                );
            }

            if ($permissionsChanged) {
                $this->recordActivity(
                    Auth::user(),
                    'roles',
                    'permissions_assigned',
                    "Assigned permissions to role {$role->name}.",
                    [
                        'role_id' => $role->id,
                        'old_permissions' => $oldPermissions,
                        'permissions' => $newPermissions,
                    ],
                    $role
                );
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            DB::commit();

            return true;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to update role: '.$exception->getMessage(), [
                'exception' => $exception,
                'role_id' => $role->id,
            ]);

            return false;
        }
    }

    public function deleteRole(Role $role): array
    {
        if ($this->isSystemRole($role)) {
            return [
                'status' => false,
                'message' => 'Protected system roles cannot be deleted.',
                'code' => 403,
            ];
        }

        if ($role->users()->exists()) {
            return [
                'status' => false,
                'message' => 'This role is assigned to one or more users and cannot be deleted.',
                'code' => 409,
            ];
        }

        DB::beginTransaction();

        try {
            $this->recordActivity(
                Auth::user(),
                'roles',
                'deleted',
                "Deleted role {$role->name}.",
                [
                    'role_id' => $role->id,
                    'name' => $role->name,
                    'guard_name' => $role->guard_name,
                    'permissions' => $role->getPermissionNames()->values()->all(),
                ],
                $role
            );

            $deleted = $role->delete();

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            DB::commit();

            return [
                'status' => (bool) $deleted,
                'message' => $deleted ? 'Role deleted successfully!' : 'Failed to delete role.',
                'code' => $deleted ? 200 : 500,
            ];
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to delete role: '.$exception->getMessage(), [
                'exception' => $exception,
                'role_id' => $role->id,
            ]);

            return [
                'status' => false,
                'message' => 'Failed to delete role. Please try again.',
                'code' => 500,
            ];
        }
    }

    protected function isSystemRole(Role $role): bool
    {
        return in_array(strtolower($role->name), self::SYSTEM_ROLES, true);
    }

    /**
     * @param  array<int, mixed>  $permissionNames
     * @return list<string>
     */
    protected function resolveAssignablePermissions(array $permissionNames): array
    {
        $permissionNames = array_values(array_unique(array_filter(
            $permissionNames,
            static fn (mixed $name): bool => is_string($name) && $name !== '',
        )));

        if ($permissionNames === []) {
            return [];
        }

        $validPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->pluck('name')
            ->all();

        $user = auth()->user();

        if ($user !== null && method_exists($user, 'getAllPermissions')) {
            $userPermissions = $user->getAllPermissions()->pluck('name')->all();
            $totalPermissions = Permission::query()->where('guard_name', 'web')->count();

            if (count($userPermissions) < $totalPermissions) {
                $validPermissions = array_values(array_intersect($validPermissions, $userPermissions));
            }
        }

        return array_values(array_unique($validPermissions));
    }
}
