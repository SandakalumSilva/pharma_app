<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Interfaces\CustomerInterface;
use App\Interfaces\CustomerServiceInterface;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerServiceInterface $customerService,
        protected CustomerInterface $customerRepository,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        if ($request->ajax()) {
            return $this->customerService->getDataTable($request);
        }

        $user = $request->user();

        return view('customers.index', [
            'branches' => $user ? $this->customerService->getBranchesForUser($user) : collect(),
            'isGlobalUser' => $user ? $this->customerService->isGlobalUser($user) : false,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return $this->customerService->getDataTable($request);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        $customer = $this->customerRepository->createCustomer(
            $this->customerService->prepareCustomerData($request->validated(), $user)
        );

        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create customer.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Customer created successfully!',
            'data' => $customer,
        ], 201);
    }

    public function show(Customer $customer): JsonResponse
    {
        $user = request()->user();

        if (! $user) {
            abort(403);
        }

        $this->customerService->ensureCustomerAccessible($user, $customer);
        $customer->loadMissing('branch:id,name');

        return response()->json([
            'id' => $customer->id,
            'branch_id' => $customer->branch_id,
            'branch' => $customer->branch?->name,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'date_of_birth' => $customer->date_of_birth?->format('Y-m-d'),
            'date_of_birth_display' => $customer->date_of_birth?->format('d M, Y'),
            'address' => $customer->address,
            'city' => $customer->city,
            'notes' => $customer->notes,
            'is_active' => $customer->is_active,
            'is_walking_customer' => $customer->isWalkingCustomer(),
            'created_at' => $customer->created_at?->format('d M, Y h:i A'),
            'updated_at' => $customer->updated_at?->format('d M, Y h:i A'),
        ]);
    }

    public function edit(Customer $customer): JsonResponse
    {
        $user = request()->user();

        if (! $user) {
            abort(403);
        }

        $this->customerService->ensureCustomerEditable($user, $customer);

        return response()->json([
            'id' => $customer->id,
            'branch_id' => $customer->branch_id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'date_of_birth' => $customer->date_of_birth?->format('Y-m-d'),
            'address' => $customer->address,
            'city' => $customer->city,
            'notes' => $customer->notes,
            'is_active' => $customer->is_active,
            'is_walking_customer' => $customer->isWalkingCustomer(),
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        $updated = $this->customerRepository->updateCustomer(
            $customer,
            $this->customerService->prepareCustomerData($request->validated(), $user, $customer)
        );

        if (! $updated) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update customer.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Customer updated successfully!',
        ]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $user = request()->user();

        if (! $user) {
            abort(403);
        }

        $this->customerService->ensureCustomerDeletable($user, $customer);
        $result = $this->customerRepository->deleteCustomer($customer);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['code']);
    }
}
