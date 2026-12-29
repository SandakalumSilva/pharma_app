<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingRequest;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settingService) {}

    public function index(): View
    {
        return view('settings.index', [
            'settings' => $this->settingService->getSettings(),
            'currencies' => collect(config('currencies'))->values(),
        ]);
    }

    public function update(UpdateSettingRequest $request): JsonResponse
    {
        $setting = $this->settingService->updateSettings(
            $request->validated(),
            $request->file('pharmacy_logo'),
        );

        if ($setting === null) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update settings.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Settings updated successfully!',
            'data' => [
                'pharmacy_name' => $setting->pharmacy_name,
                'pharmacy_logo' => $setting->pharmacy_logo,
                'logo_url' => $setting->logo_url,
                'currency_code' => $setting->currency_code,
                'currency_symbol' => $setting->currency_symbol,
                'currency_name' => $setting->currencyName(),
            ],
        ]);
    }
}
