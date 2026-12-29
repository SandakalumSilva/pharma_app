{{-- Edit Settings Modal --}}
<div id="settingModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

    <div class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Edit General Settings</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Changes apply to every branch in PharmaCare.
                </p>
            </div>

            <button type="button" id="closeSettingModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        {{-- Modal Form --}}
        <form id="settingForm" action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="space-y-5 px-6 py-6">

                {{-- Pharmacy Name --}}
                <div>
                    <label for="setting_name" class="mb-2 block text-sm font-medium text-gray-700">
                        Pharmacy Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="pharmacy_name" id="setting_name" maxlength="150"
                        placeholder="Enter pharmacy name"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <span class="pharmacy_name_error error-text text-sm text-red-500"></span>
                </div>

                {{-- Pharmacy Logo --}}
                <div>
                    <label for="setting_logo" class="mb-2 block text-sm font-medium text-gray-700">
                        Pharmacy Logo
                    </label>

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div id="modalLogoBox"
                            class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                            <div id="modalLogoPlaceholder"
                                class="flex h-full w-full flex-col items-center justify-center text-gray-400">
                                <i class="fa-solid fa-image text-xl"></i>
                                <span class="mt-1 text-[11px]">No logo</span>
                            </div>
                            <img id="modalLogoImage" src="" alt="Logo preview"
                                class="hidden h-full w-full object-contain p-2">
                        </div>

                        <div class="flex-1">
                            <input type="file" name="pharmacy_logo" id="setting_logo"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100">
                            <p class="mt-1.5 text-xs text-gray-500">
                                JPG, PNG or WebP. Maximum 2 MB.
                            </p>
                            <img id="logoPreview" src="" alt="New logo preview"
                                class="mt-2 hidden h-20 w-20 rounded-lg border border-gray-200 object-contain p-1">

                            <label id="removeLogoWrapper" for="remove_logo"
                                class="mt-2 hidden cursor-pointer items-center gap-2 text-sm text-red-600">
                                <input type="checkbox" name="remove_logo" id="remove_logo" value="1"
                                    class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                                Remove current logo
                            </label>
                        </div>
                    </div>
                    <span class="pharmacy_logo_error error-text text-sm text-red-500"></span>
                </div>

                {{-- Currency --}}
                <div>
                    <label for="setting_currency_code" class="mb-2 block text-sm font-medium text-gray-700">
                        Currency <span class="text-red-500">*</span>
                    </label>
                    <select name="currency_code" id="setting_currency_code"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        @foreach ($currencies as $currency)
                            <option value="{{ $currency['code'] }}" data-symbol="{{ $currency['symbol'] }}">
                                {{ $currency['name'] }} ({{ $currency['code'] }} - {{ $currency['symbol'] }})
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="currency_symbol" id="setting_currency_symbol" value="">
                    <p class="mt-1.5 text-xs text-gray-500">
                        Selected symbol: <span id="selectedCurrencySymbol" class="font-semibold text-gray-800"></span>
                    </p>
                    <span class="currency_code_error error-text text-sm text-red-500"></span>
                    <span class="currency_symbol_error error-text text-sm text-red-500"></span>
                </div>

            </div>

            {{-- Modal Footer --}}
            <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                <button type="button" id="cancelSettingModal"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>

                <button type="submit" id="saveSettingBtn"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>
