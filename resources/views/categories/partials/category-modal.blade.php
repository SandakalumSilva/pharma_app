{{-- Add / Edit Category Modal --}}
<div id="categoryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

    <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 id="categoryModalTitle" class="text-lg font-bold text-gray-900">Add New Category</h2>
                <p id="categoryModalSubtitle" class="mt-1 text-sm text-gray-500">
                    Enter the category information below.
                </p>
            </div>

            <button type="button" id="closeCategoryModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        {{-- Modal Form --}}
        <form action="{{ route('category.store') }}" data-add-url="{{ route('category.store') }}" method="POST" id="categoryForm">
            @csrf
            <input type="hidden" name="_method" id="categoryFormMethod" value="POST">

            <div class="space-y-5 px-6 py-6">

                {{-- Category Name --}}
                <div>
                    <label for="category_name" class="mb-2 block text-sm font-medium text-gray-700">
                        Category Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="category_name" placeholder="Example: Analgesics" maxlength="150"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text name_error"></p>
                </div>

                {{-- Description --}}
                <div>
                    <label for="category_description" class="mb-2 block text-sm font-medium text-gray-700">
                        Description
                    </label>
                    <textarea name="description" id="category_description" rows="3"
                        placeholder="Optional description for this category"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                    <p class="mt-1 text-xs text-red-600 error-text description_error"></p>
                </div>

                {{-- Status --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Category Status
                    </label>

                    <label class="flex h-[42px] cursor-pointer items-center gap-3">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="category_is_active" value="1" checked
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-sm text-gray-700">Active Category</span>
                    </label>
                    <p class="mt-1 text-xs text-red-600 error-text is_active_error"></p>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                <button type="button" id="cancelCategoryModal"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>

                <button type="submit" id="saveCategoryBtn"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                    Save Category
                </button>
            </div>
        </form>
    </div>
</div>
