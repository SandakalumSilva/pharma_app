{{-- Add / Edit Product Modal --}}
<div id="productModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4"
    data-categories='@json($activeCategories ?? collect())'
    data-units='@json($activeUnits ?? collect())'>

    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white shadow-xl">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 id="productModalTitle" class="text-lg font-bold text-gray-900">Add New Product</h2>
                <p id="productModalSubtitle" class="mt-1 text-sm text-gray-500">
                    Enter the product master information below.
                </p>
            </div>

            <button type="button" id="closeProductModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        {{-- Modal Form --}}
        <form action="{{ route('product.store') }}" data-add-url="{{ route('product.store') }}" method="POST"
            id="productForm">
            @csrf
            <input type="hidden" name="_method" id="productFormMethod" value="POST">

            <div class="grid grid-cols-1 gap-5 px-6 py-6 sm:grid-cols-2">

                {{-- Product Name --}}
                <div>
                    <label for="product_name" class="mb-2 block text-sm font-medium text-gray-700">
                        Product Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="product_name" placeholder="Example: Paracetamol 500mg"
                        maxlength="200"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text name_error"></p>
                </div>

                {{-- Generic Name --}}
                <div>
                    <label for="product_generic_name" class="mb-2 block text-sm font-medium text-gray-700">
                        Generic Name
                    </label>
                    <input type="text" name="generic_name" id="product_generic_name" placeholder="Example: Paracetamol"
                        maxlength="200"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text generic_name_error"></p>
                </div>

                {{-- Brand Name --}}
                <div>
                    <label for="product_brand_name" class="mb-2 block text-sm font-medium text-gray-700">
                        Brand Name
                    </label>
                    <input type="text" name="brand_name" id="product_brand_name" placeholder="Example: Panadol"
                        maxlength="150"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text brand_name_error"></p>
                </div>

                {{-- Category --}}
                <div>
                    <label for="product_category_id" class="mb-2 block text-sm font-medium text-gray-700">
                        Category
                    </label>
                    <select name="category_id" id="product_category_id"
                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">-- Select Active Category --</option>
                    </select>
                    <p class="mt-1 text-xs text-red-600 error-text category_id_error"></p>
                </div>

                {{-- Unit --}}
                <div>
                    <label for="product_unit_id" class="mb-2 block text-sm font-medium text-gray-700">
                        Unit
                    </label>
                    <select name="unit_id" id="product_unit_id"
                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">-- Select Active Unit --</option>
                    </select>
                    <p class="mt-1 text-xs text-red-600 error-text unit_id_error"></p>
                </div>

                {{-- SKU --}}
                <div>
                    <label for="product_sku" class="mb-2 block text-sm font-medium text-gray-700">
                        SKU
                    </label>
                    <div class="flex gap-2">
                        <input type="text" name="sku" id="product_sku" placeholder="Auto-generated if left blank"
                            maxlength="60"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <button type="button" id="generateProductSkuBtn"
                            class="shrink-0 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                            Generate
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-gray-500" id="productSkuHint">
                        Leave blank to auto-generate a unique SKU (PRD-000001).
                    </p>
                    <p class="mt-1 text-xs text-red-600 error-text sku_error"></p>
                </div>

                {{-- Barcode (generated automatically using Milon barcode generator) --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Barcode
                    </label>
                    <div
                        class="flex h-[42px] items-center rounded-lg border border-gray-200 bg-gray-50 px-4 text-sm text-gray-500">
                        Auto-generated on save (EAN-13)
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Generated with the Milon barcode generator.</p>
                </div>

                {{-- Reorder Level --}}
                <div>
                    <label for="product_reorder_level" class="mb-2 block text-sm font-medium text-gray-700">
                        Reorder Level
                    </label>
                    <input type="number" name="reorder_level" id="product_reorder_level" value="0" min="0"
                        step="0.001" max="99999999999.999"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <p class="mt-1 text-xs text-red-600 error-text reorder_level_error"></p>
                </div>

                {{-- Prescription Required --}}
                <div class="flex items-end">
                    <div class="w-full">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Prescription
                        </label>
                        <label class="flex h-[42px] cursor-pointer items-center gap-3">
                            <input type="hidden" name="prescription_required" value="0">
                            <input type="checkbox" name="prescription_required" id="product_prescription_required"
                                value="1"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-sm text-gray-700">Prescription Required</span>
                        </label>
                        <p class="mt-1 text-xs text-red-600 error-text prescription_required_error"></p>
                    </div>
                </div>

                {{-- Active Status --}}
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Product Status
                    </label>
                    <label class="flex h-[42px] cursor-pointer items-center gap-3">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="product_is_active" value="1" checked
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-sm text-gray-700">Active Product</span>
                    </label>
                    <p class="mt-1 text-xs text-red-600 error-text is_active_error"></p>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                <button type="button" id="cancelProductModal"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>

                <button type="submit" id="saveProductBtn"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                    Save Product
                </button>
            </div>
        </form>
    </div>
</div>
