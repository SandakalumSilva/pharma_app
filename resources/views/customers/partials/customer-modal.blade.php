{{-- Add / Edit Customer Modal --}}
<div id="customerModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white shadow-xl">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 id="customerModalTitle" class="text-lg font-bold text-gray-900">Add New Customer</h2>
                <p id="customerModalSubtitle" class="mt-1 text-sm text-gray-500">
                    Enter the customer information below.
                </p>
            </div>

            <button type="button" id="closeCustomerModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        {{-- Modal Form --}}
        <form action="{{ route('customer.store') }}" data-add-url="{{ route('customer.store') }}" method="POST"
            id="customerForm">
            @csrf
            <input type="hidden" name="_method" id="customerFormMethod" value="POST">

            <div class="grid grid-cols-1 gap-5 px-6 py-6 sm:grid-cols-2">

                {{-- Branch --}}
                <div>
                    <label for="customer_branch_id" class="mb-2 block text-sm font-medium text-gray-700">
                        Branch <span class="text-red-500">*</span>
                    </label>
                    <select name="branch_id" id="customer_branch_id" required
                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-red-600 error-text branch_id_error"></p>
                </div>

                {{-- Name --}}
                <div>
                    <label for="customer_name" class="mb-2 block text-sm font-medium text-gray-700">
                        Customer Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="customer_name" placeholder="Example: Kasun Perera"
                        maxlength="180" required
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text name_error"></p>
                </div>

                {{-- Phone --}}
                <div>
                    <label for="customer_phone" class="mb-2 block text-sm font-medium text-gray-700">
                        Phone
                    </label>
                    <input type="text" name="phone" id="customer_phone" placeholder="Example: 0771234567"
                        maxlength="30"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text phone_error"></p>
                </div>

                {{-- Email --}}
                <div>
                    <label for="customer_email" class="mb-2 block text-sm font-medium text-gray-700">
                        Email
                    </label>
                    <input type="email" name="email" id="customer_email" placeholder="Example: kasun@example.com"
                        maxlength="255"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text email_error"></p>
                </div>

                {{-- Date of Birth --}}
                <div>
                    <label for="customer_date_of_birth" class="mb-2 block text-sm font-medium text-gray-700">
                        Date of Birth
                    </label>
                    <input type="date" name="date_of_birth" id="customer_date_of_birth"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text date_of_birth_error"></p>
                </div>

                {{-- City --}}
                <div>
                    <label for="customer_city" class="mb-2 block text-sm font-medium text-gray-700">
                        City
                    </label>
                    <input type="text" name="city" id="customer_city" placeholder="Example: Colombo"
                        maxlength="100"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text city_error"></p>
                </div>

                {{-- Address --}}
                <div class="sm:col-span-2">
                    <label for="customer_address" class="mb-2 block text-sm font-medium text-gray-700">
                        Address
                    </label>
                    <textarea name="address" id="customer_address" rows="2" placeholder="Optional street address"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                    <p class="mt-1 text-xs text-red-600 error-text address_error"></p>
                </div>

                {{-- Notes --}}
                <div class="sm:col-span-2">
                    <label for="customer_notes" class="mb-2 block text-sm font-medium text-gray-700">
                        Notes
                    </label>
                    <textarea name="notes" id="customer_notes" rows="2" placeholder="Optional customer notes"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                    <p class="mt-1 text-xs text-red-600 error-text notes_error"></p>
                </div>

                {{-- Walking Customer Notice --}}
                <div id="customerWalkingNotice"
                    class="hidden rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 sm:col-span-2">
                    The Walking Customer name, branch, and active status are system-managed. Only permitted
                    administrators may update other details.
                </div>

                {{-- Status --}}
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Customer Status
                    </label>
                    <label class="flex h-[42px] cursor-pointer items-center gap-3">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="customer_is_active" value="1" checked
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-sm text-gray-700">Active Customer</span>
                    </label>
                    <p class="mt-1 text-xs text-red-600 error-text is_active_error"></p>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                <button type="button" id="cancelCustomerModal"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>

                <button type="submit" id="saveCustomerBtn"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                    Save Customer
                </button>
            </div>
        </form>
    </div>
</div>
