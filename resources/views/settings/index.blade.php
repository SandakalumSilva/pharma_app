@extends('layouts.app')

@section('content')
    <div class="space-y-6" id="settingsPage"
        data-pharmacy-name="{{ $settings->pharmacy_name }}"
        data-currency-code="{{ $settings->currency_code }}"
        data-currency-symbol="{{ $settings->currency_symbol }}"
        data-currency-name="{{ $settings->currencyName() }}"
        data-logo-url="{{ $settings->logo_url ?? '' }}">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">General Settings</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Configure pharmacy details applied globally across all branches.
                </p>
            </div>

            <button type="button" id="openSettingModal"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Edit Settings
            </button>
        </div>

        {{-- Settings Overview --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        Pharmacy Profile
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Single global configuration shared by every branch.
                    </p>
                </div>

                <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                    Global Settings
                </span>
            </div>

            <div class="grid grid-cols-1 gap-6 px-6 py-6 lg:grid-cols-3">

                {{-- Current Logo --}}
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Pharmacy Logo</p>
                    <div id="overviewLogoBox"
                        class="flex h-32 w-32 items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                        @if ($settings->logo_url)
                            <img id="overviewLogoImage" src="{{ $settings->logo_url }}" alt="Pharmacy Logo"
                                class="h-full w-full object-contain p-2">
                        @else
                            <div id="overviewLogoPlaceholder"
                                class="flex h-full w-full flex-col items-center justify-center text-gray-400">
                                <i class="fa-solid fa-image text-2xl"></i>
                                <span class="mt-1 text-xs">No logo</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Settings Details --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-2">
                    <div class="rounded-lg border border-gray-100 bg-gray-50/60 p-4">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Pharmacy Name</p>
                        <p class="mt-1.5 text-base font-semibold text-gray-900" id="overviewPharmacyName">
                            {{ $settings->pharmacy_name }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-gray-100 bg-gray-50/60 p-4">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Currency</p>
                        <p class="mt-1.5 text-base font-semibold text-gray-900" id="overviewCurrencyName">
                            {{ $settings->currencyName() }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-gray-100 bg-gray-50/60 p-4">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Currency Code</p>
                        <p class="mt-1.5 text-base font-semibold text-gray-900" id="overviewCurrencyCode">
                            {{ $settings->currency_code }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-gray-100 bg-gray-50/60 p-4">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Currency Symbol</p>
                        <p class="mt-1.5 text-base font-semibold text-gray-900" id="overviewCurrencySymbol">
                            {{ $settings->currency_symbol }}
                        </p>
                    </div>
                </div>

            </div>
        </div>

        @include('settings.partials.setting-modal')
    </div>
@endsection

@section('script')
    @vite('resources/js/setting.js')
@endsection
