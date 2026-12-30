{{-- View Product Modal --}}
<div id="productViewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white shadow-xl">

        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Product Details</h2>
                <p class="mt-1 text-sm text-gray-500">View the product master information.</p>
            </div>

            <button type="button" id="closeProductViewModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 px-6 py-6 sm:grid-cols-2">
            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Product Name</p>
                <p id="view_product_name" class="mt-1 text-sm font-medium text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Generic Name</p>
                <p id="view_product_generic_name" class="mt-1 text-sm text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Brand Name</p>
                <p id="view_product_brand_name" class="mt-1 text-sm text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Category</p>
                <p id="view_product_category" class="mt-1 text-sm text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Unit</p>
                <p id="view_product_unit" class="mt-1 text-sm text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">SKU</p>
                <p id="view_product_sku" class="mt-1 text-sm text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 sm:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Barcode</p>
                <p id="view_product_barcode" class="mt-1 text-sm text-gray-900">-</p>
                <div id="view_product_barcode_svg" class="mt-3 overflow-x-auto rounded-lg bg-white p-3"></div>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Reorder Level</p>
                <p id="view_product_reorder_level" class="mt-1 text-sm text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Prescription</p>
                <div id="view_product_prescription" class="mt-2"></div>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status</p>
                <div id="view_product_status" class="mt-2"></div>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Created At</p>
                <p id="view_product_created_at" class="mt-1 text-sm text-gray-900">-</p>
            </div>

            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Updated At</p>
                <p id="view_product_updated_at" class="mt-1 text-sm text-gray-900">-</p>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
            <button type="button" id="closeProductViewBtn"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                Close
            </button>
        </div>
    </div>
</div>
