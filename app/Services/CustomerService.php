<?php

namespace App\Services;

use App\Interfaces\CustomerInterface;
use App\Interfaces\CustomerServiceInterface;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class CustomerService implements CustomerServiceInterface
{
    public function __construct(protected CustomerInterface $customerRepository) {}

    public function getDataTable(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        $branchId = $this->resolveBranchFilter($request, $user);
        $status = $this->resolveStatusFilter($request);

        $canEdit = $user->can('customers.edit');
        $canEditWalkingCustomer = $canEdit && $user->hasGlobalBranchAccess();
        $canDelete = $user->can('customers.delete');

        return DataTables::of($this->customerRepository->getCustomerQueryForUser($user, $branchId, $status))
            ->addIndexColumn()
            ->editColumn('name', function (Customer $customer): string {
                $name = e($customer->name);

                if ($customer->isWalkingCustomer()) {
                    $name .= ' <span class="ml-2 inline-block rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">Walk-in</span>';
                }

                return $name;
            })
            ->editColumn('phone', fn (Customer $customer): string => e($customer->phone ?? '-'))
            ->editColumn('email', fn (Customer $customer): string => e($customer->email ?? '-'))
            ->editColumn('city', fn (Customer $customer): string => e($customer->city ?? '-'))
            ->addColumn('branch', fn (Customer $customer): string => e($customer->branch?->name ?? '-'))
            ->editColumn('is_active', fn (Customer $customer): string => $customer->is_active
                ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>')
            ->editColumn('created_at', fn (Customer $customer): string => $customer->created_at?->format('d M, Y') ?? '-')
            ->addColumn('action', function (Customer $customer) use ($canEdit, $canEditWalkingCustomer, $canDelete): string {
                $actions = '<div class="flex justify-end gap-2">';

                if ($canEdit && (! $customer->isWalkingCustomer() || $canEditWalkingCustomer)) {
                    $actions .= '
                        <button type="button"
                            class="edit-customer rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$customer->id.'">
                            Edit
                        </button>
                    ';
                }

                if ($canDelete && ! $customer->isWalkingCustomer()) {
                    $actions .= '
                        <button type="button"
                            class="delete-customer rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$customer->id.'">
                            Delete
                        </button>
                    ';
                }

                $actions .= '</div>';

                return $actions;
            })
            ->filterColumn('branch', function ($query, string $keyword): void {
                $query->whereHas('branch', fn ($branchQuery) => $branchQuery->where('name', 'like', "%{$keyword}%"));
            })
            ->rawColumns(['name', 'is_active', 'action'])
            ->make(true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareCustomerData(array $data, User $user, ?Customer $customer = null): array
    {
        if ($customer !== null) {
            $this->assertCanManageCustomer($user, $customer);
            $this->assertWalkingCustomerProtection($data, $customer);
            $this->assertWalkingCustomerEditingAllowed($user, $customer);
        }

        $data = $this->normalizeInput($data, $customer);

        $this->assertBranchAccess($user, $data['branch_id']);

        if ($customer === null) {
            $this->assertWalkingCustomerNameNotManuallyCreated($data);
        }

        return $data;
    }

    public function ensureCustomerAccessible(User $user, Customer $customer): void
    {
        $this->assertCanManageCustomer($user, $customer);
    }

    public function ensureCustomerEditable(User $user, Customer $customer): void
    {
        $this->assertCanManageCustomer($user, $customer);
        $this->assertWalkingCustomerEditingAllowed($user, $customer);
    }

    public function ensureCustomerDeletable(User $user, Customer $customer): void
    {
        $this->assertCanManageCustomer($user, $customer);

        if ($customer->isWalkingCustomer()) {
            throw ValidationException::withMessages([
                'customer' => 'The Walking Customer cannot be deleted.',
            ]);
        }
    }

    /**
     * @return Collection<int, Branch>
     */
    public function getBranchesForUser(User $user): Collection
    {
        return $this->customerRepository->getBranchesForUser($user);
    }

    public function isGlobalUser(User $user): bool
    {
        return $user->hasGlobalBranchAccess();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeInput(array $data, ?Customer $customer = null): array
    {
        $data['branch_id'] = isset($data['branch_id']) && $data['branch_id'] !== ''
            ? (int) $data['branch_id']
            : null;

        $name = $data['name'] ?? $customer?->name ?? '';
        $data['name'] = is_string($name) ? trim($name) : $name;

        foreach (['phone', 'email', 'address', 'city', 'notes'] as $field) {
            $value = $data[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);
                $data[$field] = $value === '' ? null : $value;
            } elseif ($value === '') {
                $data[$field] = null;
            }
        }

        if (array_key_exists('date_of_birth', $data) && $data['date_of_birth'] === '') {
            $data['date_of_birth'] = null;
        }

        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = (bool) $data['is_active'];
        } elseif ($customer !== null) {
            $data['is_active'] = $customer->is_active;
        } else {
            $data['is_active'] = true;
        }

        if ($customer !== null && $customer->isWalkingCustomer()) {
            $data['name'] = Customer::WALKING_CUSTOMER_NAME;
            $data['branch_id'] = $customer->branch_id;
            $data['is_active'] = true;
        }

        return $data;
    }

    private function assertBranchAccess(User $user, ?int $branchId): void
    {
        if ($branchId === null || $branchId <= 0) {
            throw ValidationException::withMessages([
                'branch_id' => 'The selected branch is invalid.',
            ]);
        }

        if ($user->hasGlobalBranchAccess()) {
            $exists = Branch::query()->whereKey($branchId)->exists();

            if (! $exists) {
                throw ValidationException::withMessages([
                    'branch_id' => 'The selected branch is invalid.',
                ]);
            }

            return;
        }

        $authorized = $this->customerRepository->getAuthorizedBranchIds($user)->contains($branchId);

        if (! $authorized) {
            throw ValidationException::withMessages([
                'branch_id' => 'You are not authorized to manage customers for this branch.',
            ]);
        }
    }

    private function assertCanManageCustomer(User $user, Customer $customer): void
    {
        if ($user->hasGlobalBranchAccess()) {
            return;
        }

        $authorized = $this->customerRepository->getAuthorizedBranchIds($user)->contains($customer->branch_id);

        if (! $authorized) {
            abort(403, 'You are not authorized to access this customer.');
        }
    }

    private function assertWalkingCustomerEditingAllowed(User $user, Customer $customer): void
    {
        if (! $customer->isWalkingCustomer()) {
            return;
        }

        if (! $user->hasGlobalBranchAccess()) {
            abort(403, 'Only administrators can update the Walking Customer.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertWalkingCustomerProtection(array $data, Customer $customer): void
    {
        if (! $customer->isWalkingCustomer()) {
            return;
        }

        $errors = [];

        if (($data['name'] ?? Customer::WALKING_CUSTOMER_NAME) !== Customer::WALKING_CUSTOMER_NAME) {
            $errors['name'] = 'The Walking Customer name cannot be changed.';
        }

        if ((int) ($data['branch_id'] ?? $customer->branch_id) !== (int) $customer->branch_id) {
            $errors['branch_id'] = 'The Walking Customer cannot be moved to another branch.';
        }

        if (array_key_exists('is_active', $data) && ! (bool) $data['is_active']) {
            $errors['is_active'] = 'The Walking Customer must remain active.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function resolveBranchFilter(Request $request, User $user): ?int
    {
        $value = $request->input('branch_id');

        if ($value === null || $value === '' || $value === 'all') {
            return null;
        }

        $branchId = (int) $value;

        if ($user->hasGlobalBranchAccess()) {
            return $branchId;
        }

        // Normal users cannot filter to unauthorized branches; ignore invalid filters.
        return $this->customerRepository->getAuthorizedBranchIds($user)->contains($branchId)
            ? $branchId
            : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertWalkingCustomerNameNotManuallyCreated(array $data): void
    {
        if (($data['name'] ?? '') !== Customer::WALKING_CUSTOMER_NAME) {
            return;
        }

        throw ValidationException::withMessages([
            'name' => 'The Walking Customer is system-managed for each branch.',
        ]);
    }

    private function resolveStatusFilter(Request $request): ?string
    {
        $status = $request->input('status');

        return in_array($status, ['active', 'inactive'], true) ? $status : null;
    }
}
