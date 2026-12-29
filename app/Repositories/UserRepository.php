<?php

namespace App\Repositories;

use App\Interfaces\UserInterface;
use App\Models\Branch;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserRepository implements UserInterface
{
    use RecordsActivity;

    public function getAllRoles()
    {
        $roles = Role::where('guard_name', 'web')->get();

        return $roles;
    }

    public function getAllBranches()
    {
        $branches = Branch::where('is_active', true)->get();

        return $branches;
    }

    /**
     * @return Builder<User>
     */
    public function getAllUsers($request): Builder
    {
        return User::with(['branches', 'roles'])
            ->orderBy('id', 'desc');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addUser(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::random(64)),
            ]);

            $this->syncUserBranch($user, $data);
            $user->syncRoles([$data['role']]);
            $assignedBranchName = $user->branches->first()?->name;

            $this->recordActivity(
                Auth::user(),
                'users',
                'created',
                "Created user {$user->name}.",
                [
                    'user_id' => $user->id,
                    'role' => $data['role'],
                    'branch_id' => $data['branch_id'] ?? null,
                    'branch_name' => $assignedBranchName,
                ],
                $user
            );

            return $user;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function editUser(User $user): array
    {
        $user->load(['branches', 'roles']);
        $assignedBranch = $user->branches->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->roles->first()?->name,
            'has_global_branch_access' => $this->hasGlobalBranchAccess($user),
            'branch_id' => $assignedBranch?->id,
            'branch_name' => $assignedBranch?->name,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            $this->syncUserBranch($user, $data);
            $user->syncRoles([$data['role']]);
            $assignedBranchName = $user->branches->first()?->name;

            $actor = Auth::user();
            $this->recordActivity(
                $actor,
                'users',
                'updated',
                "Updated user {$user->name}.",
                [
                    'user_id' => $user->id,
                    'role' => $data['role'],
                    'branch_id' => $data['branch_id'] ?? null,
                    'branch_name' => $assignedBranchName,
                ],
                $user
            );

            return $user;
        });
    }

    public function deleteUser(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            $actor = Auth::user();
            $assignedBranch = $user->branches->first();
            $this->recordActivity(
                $actor,
                'users',
                'deleted',
                "Deleted user {$user->name}.",
                [
                    'user_id' => $user->id,
                    'branch_id' => $assignedBranch?->id,
                    'branch_name' => $assignedBranch?->name,
                ],
                $user
            );

            $user->branches()->detach();
            $user->syncRoles([]);
            $user->delete();

            return true;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncUserBranch(User $user, array $data): void
    {
        if ($this->isGlobalRole($data['role'] ?? null)) {
            $user->branches()->sync([]);

            return;
        }

        $branchId = $data['branch_id'] ?? null;

        $user->branches()->sync($branchId ? [(int) $branchId] : []);
    }

    private function isGlobalRole(?string $role): bool
    {
        return in_array((string) $role, ['Super Admin', 'Admin'], true);
    }

    private function hasGlobalBranchAccess(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }
}
