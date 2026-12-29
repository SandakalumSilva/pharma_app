{{-- Create / Edit Role Modal --}}
<div id="roleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

    <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 id="roleModalTitle" class="text-lg font-bold text-gray-900">Add New Role</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Enter the role information and select permissions below.
                </p>
            </div>

            <button type="button" id="closeRoleModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        {{-- Modal Form --}}
        <form action="{{ route('roles.store') }}" data-add-url="{{ route('roles.store') }}" method="POST"
            id="roleForm" class="flex min-h-0 flex-1 flex-col">
            @csrf
            <input type="hidden" name="permissions_submitted" value="1">

            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-6">

                {{-- Role Name --}}
                <div>
                    <label for="role_name" class="mb-2 block text-sm font-medium text-gray-700">
                        Role Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="role_name" placeholder="Enter role name"
                        maxlength="255"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text name_error"></p>
                </div>

                {{-- Permissions --}}
                <div>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Permissions</label>
                            <span id="selectedPermissionsCount"
                                class="text-xs font-medium text-blue-700">0 permissions selected</span>
                        </div>

                        <div class="flex items-center gap-3">
                            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-gray-700">
                                <input type="checkbox" id="selectAllPermissions"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                Select All
                            </label>

                            <button type="button" id="clearAllPermissions"
                                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-100">
                                Clear All
                            </button>
                        </div>
                    </div>

                    <div id="permissionsContainer" class="space-y-3">
                        @forelse ($groupedPermissions as $group => $permissions)
                            <div class="rounded-lg border border-gray-200 bg-white"
                                data-permission-group>
                                <div
                                    class="flex items-center justify-between border-b border-gray-100 px-4 py-2.5">
                                    <label
                                        class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-gray-800">
                                        <input type="checkbox"
                                            class="group-permission-toggle h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                            data-group="{{ $group }}">
                                        {{ $group }}
                                    </label>
                                    <span class="text-xs text-gray-400">
                                        {{ $permissions->count() }} permissions
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 gap-2 px-4 py-3 sm:grid-cols-2">
                                    @foreach ($permissions as $permission)
                                        <label
                                            class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                                            <input type="checkbox" name="permissions[]"
                                                value="{{ $permission->name }}"
                                                class="permission-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                                data-group="{{ $group }}">
                                            <span>{{ Str::headline(Str::after($permission->name, '.')) ?: Str::headline($permission->name) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">
                                No permissions have been registered yet.
                            </p>
                        @endforelse
                    </div>

                    <p class="mt-1 text-xs text-red-600 error-text permissions_error"></p>
                </div>

            </div>

            {{-- Modal Footer --}}
            <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                <button type="button" id="cancelRoleModal"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>

                <button type="submit" id="saveRoleBtn"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                    Add Role
                </button>
            </div>
        </form>
    </div>
</div>

{{-- View Role Modal --}}
<div id="viewRoleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

    <div class="w-full max-w-xl overflow-hidden rounded-xl bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Role Details</h2>
                <p class="mt-1 text-sm text-gray-500">Assigned permissions and role metadata.</p>
            </div>

            <button type="button" id="closeViewRoleModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="space-y-5 px-6 py-6">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Role Name</dt>
                    <dd id="viewRoleName" class="mt-1 text-sm font-semibold text-gray-900"></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Guard</dt>
                    <dd id="viewRoleGuard" class="mt-1 text-sm text-gray-700"></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Created Date</dt>
                    <dd id="viewRoleCreated" class="mt-1 text-sm text-gray-700"></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Updated Date</dt>
                    <dd id="viewRoleUpdated" class="mt-1 text-sm text-gray-700"></dd>
                </div>
            </dl>

            <div>
                <dt class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Assigned Permissions
                </dt>
                <div id="viewRolePermissions" class="flex flex-wrap gap-2"></div>
            </div>
        </div>

        <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
            <button type="button" id="cancelViewRoleModal"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                Close
            </button>
        </div>
    </div>
</div>
