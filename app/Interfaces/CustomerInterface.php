<?php

namespace App\Interfaces;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface CustomerInterface
{
    /**
     * @return Builder<Customer>
     */
    public function getCustomerQueryForUser(User $user, ?int $branchId = null, ?string $status = null): Builder;

    /**
     * @return Collection<int, Customer>
     */
    public function getAllCustomers(): Collection;

    public function getCustomerById(int $id): ?Customer;

    public function getCustomerForUser(int $id, User $user): ?Customer;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCustomer(array $data): ?Customer;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCustomer(Customer $customer, array $data): bool;

    /**
     * @return array{status: bool, message: string, code: int}
     */
    public function deleteCustomer(Customer $customer): array;

    /**
     * @return Collection<int, Customer>
     */
    public function getActiveCustomers(?int $branchId = null): Collection;

    /**
     * @return Collection<int, Customer>
     */
    public function getCustomersByBranch(int $branchId): Collection;

    /**
     * @return Collection<int, Branch>
     */
    public function getBranchesForUser(User $user): Collection;

    /**
     * @return Collection<int, int>
     */
    public function getAuthorizedBranchIds(User $user): Collection;

    public function getWalkingCustomer(int $branchId): ?Customer;
}
