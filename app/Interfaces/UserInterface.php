<?php

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

interface UserInterface
{
    public function getAllBranches();

    public function getAllRoles();

    /**
     * @return Builder<User>
     */
    public function getAllUsers($request): Builder;

    /**
     * @param  array<string, mixed>  $data
     */
    public function addUser(array $data): User;

    /**
     * @return array<string, mixed>
     */
    public function editUser(User $user): array;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data): User;

    public function deleteUser(User $user): bool;
}
