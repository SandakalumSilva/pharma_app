<?php

namespace App\Repositories;

use App\Interfaces\CustomerInterface;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use App\Traits\RecordsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CustomerRepository implements CustomerInterface
{
    use RecordsActivity;

    /**
     * @return Builder<Customer>
     */
    public function getCustomerQueryForUser(User $user, ?int $branchId = null, ?string $status = null): Builder
    {
        $query = Customer::query()
            ->select([
                'customers.id',
                'customers.branch_id',
                'customers.name',
                'customers.phone',
                'customers.email',
                'customers.city',
                'customers.is_active',
                'customers.created_at',
            ])
            ->with(['branch:id,name']);

        $this->applyBranchAccess($query, $user, $branchId);

        if ($status === 'active') {
            $query->where('customers.is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('customers.is_active', false);
        }

        return $query;
    }

    /**
     * @return Collection<int, Customer>
     */
    public function getAllCustomers(): Collection
    {
        return Customer::query()->with('branch:id,name')->orderByDesc('id')->get();
    }

    public function getCustomerById(int $id): ?Customer
    {
        return Customer::query()->with('branch:id,name')->find($id);
    }

    public function getCustomerForUser(int $id, User $user): ?Customer
    {
        $query = Customer::query()->with('branch:id,name')->whereKey($id);
        $this->applyBranchAccess($query, $user);

        return $query->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCustomer(array $data): ?Customer
    {
        DB::beginTransaction();

        try {
            $customer = Customer::create($this->normalizeCustomerData($data));
            $customer->load('branch:id,name');

            $this->recordActivity(
                Auth::user(),
                'customers',
                'created',
                "Created customer {$customer->name}.",
                [
                    'customer_id' => $customer->id,
                    'name' => $customer->name,
                    'branch_id' => $customer->branch_id,
                    'is_active' => $customer->is_active,
                ],
                $customer
            );

            DB::commit();

            return $customer;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to create customer: '.$exception->getMessage(), [
                'exception' => $exception,
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCustomer(Customer $customer, array $data): bool
    {
        DB::beginTransaction();

        try {
            $oldAttributes = $customer->only([
                'branch_id',
                'name',
                'phone',
                'email',
                'date_of_birth',
                'address',
                'city',
                'notes',
                'is_active',
            ]);
            $updated = $customer->update($this->normalizeCustomerData($data, $customer));

            if ($updated) {
                $customer->refresh();
                $newAttributes = $customer->only([
                    'branch_id',
                    'name',
                    'phone',
                    'email',
                    'date_of_birth',
                    'address',
                    'city',
                    'notes',
                    'is_active',
                ]);
                $changes = [];

                foreach ($newAttributes as $key => $value) {
                    $old = $oldAttributes[$key] ?? null;
                    $oldValue = $old instanceof CarbonInterface ? $old->toDateString() : $old;
                    $newValue = $value instanceof CarbonInterface ? $value->toDateString() : $value;

                    if ($oldValue !== $newValue) {
                        $changes[$key] = $newValue;
                    }
                }

                if ($changes !== []) {
                    $event = array_keys($changes) === ['is_active'] ? 'status changed' : 'updated';

                    $this->recordActivity(
                        Auth::user(),
                        'customers',
                        $event,
                        ucfirst($event)." customer {$customer->name}.",
                        [
                            'customer_id' => $customer->id,
                            'name' => $customer->name,
                            'branch_id' => $customer->branch_id,
                            'old' => array_intersect_key($oldAttributes, $changes),
                            'attributes' => $changes,
                        ],
                        $customer
                    );
                }
            }

            DB::commit();

            return $updated;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to update customer: '.$exception->getMessage(), [
                'exception' => $exception,
                'customer_id' => $customer->id,
            ]);

            return false;
        }
    }

    /**
     * @return array{status: bool, message: string, code: int}
     */
    public function deleteCustomer(Customer $customer): array
    {
        DB::beginTransaction();

        try {
            $details = [
                'customer_id' => $customer->id,
                'name' => $customer->name,
                'branch_id' => $customer->branch_id,
            ];

            $deleted = $customer->delete();

            if ($deleted) {
                $this->recordActivity(
                    Auth::user(),
                    'customers',
                    'deleted',
                    "Deleted customer {$details['name']}.",
                    $details
                );
            }

            DB::commit();

            return [
                'status' => (bool) $deleted,
                'message' => $deleted ? 'Customer deleted successfully!' : 'Failed to delete customer.',
                'code' => $deleted ? 200 : 500,
            ];
        } catch (QueryException $exception) {
            DB::rollBack();
            Log::warning('Customer deletion blocked by database constraint.', [
                'exception' => $exception,
                'customer_id' => $customer->id,
            ]);

            return [
                'status' => false,
                'message' => 'This customer is referenced by existing records and cannot be deleted. Deactivate it instead to preserve history.',
                'code' => 409,
            ];
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to delete customer: '.$exception->getMessage(), [
                'exception' => $exception,
                'customer_id' => $customer->id,
            ]);

            return [
                'status' => false,
                'message' => 'Failed to delete customer. Please try again.',
                'code' => 500,
            ];
        }
    }

    /**
     * @return Collection<int, Customer>
     */
    public function getActiveCustomers(?int $branchId = null): Collection
    {
        $query = Customer::query()
            ->with('branch:id,name')
            ->where('is_active', true)
            ->orderBy('name');

        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        }

        return $query->get();
    }

    /**
     * @return Collection<int, Customer>
     */
    public function getCustomersByBranch(int $branchId): Collection
    {
        return Customer::query()
            ->with('branch:id,name')
            ->where('branch_id', $branchId)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Branch>
     */
    public function getBranchesForUser(User $user): Collection
    {
        $query = Branch::query()->where('is_active', true)->orderBy('name');

        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('id', $this->getAuthorizedBranchIds($user));
        }

        return $query->get(['id', 'name']);
    }

    /**
     * @return Collection<int, int>
     */
    public function getAuthorizedBranchIds(User $user): Collection
    {
        if ($user->hasGlobalBranchAccess()) {
            return Branch::query()->pluck('id');
        }

        return $user->branches()->pluck('branches.id');
    }

    public function getWalkingCustomer(int $branchId): ?Customer
    {
        return Customer::query()
            ->where('branch_id', $branchId)
            ->where('name', Customer::WALKING_CUSTOMER_NAME)
            ->first();
    }

    /**
     * @param  Builder<Customer>  $query
     */
    private function applyBranchAccess(Builder $query, User $user, ?int $branchId = null): void
    {
        if ($user->hasGlobalBranchAccess()) {
            if ($branchId !== null) {
                $query->where('customers.branch_id', $branchId);
            }

            return;
        }

        $branchIds = $this->getAuthorizedBranchIds($user)->all();
        $query->whereIn('customers.branch_id', $branchIds);

        if ($branchId !== null) {
            $query->where('customers.branch_id', $branchId);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeCustomerData(array $data, ?Customer $customer = null): array
    {
        $data['branch_id'] = (int) ($data['branch_id'] ?? $customer?->branch_id);
        $data['name'] = trim((string) ($data['name'] ?? $customer?->name ?? ''));

        foreach (['phone', 'email', 'address', 'city', 'notes'] as $field) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $data[$field] = ($value === '' || $value === null) ? null : $value;
        }

        $dob = $data['date_of_birth'] ?? null;
        $data['date_of_birth'] = ($dob === '' || $dob === null) ? null : $dob;
        $data['is_active'] = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : (bool) ($customer?->is_active ?? true);

        return $data;
    }
}
