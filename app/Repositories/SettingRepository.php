<?php

namespace App\Repositories;

use App\Interfaces\SettingInterface;
use App\Models\Setting;
use App\Traits\RecordsActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class SettingRepository implements SettingInterface
{
    use RecordsActivity;

    /** @var array<string, string> */
    private const DEFAULT_SETTINGS = [
        'pharmacy_name' => 'PharmaCare',
        'pharmacy_logo' => null,
        'currency_code' => 'USD',
        'currency_symbol' => '$',
    ];

    public function getSettings(): Setting
    {
        return DB::transaction(function (): Setting {
            $setting = $this->resolveSettings();

            if ($setting->wasRecentlyCreated) {
                $this->recordActivity(
                    Auth::user(),
                    'settings',
                    'created',
                    'Pharmacy settings created.',
                    [
                        'settings_id' => $setting->id,
                        'pharmacy_name' => $setting->pharmacy_name,
                        'currency_code' => $setting->currency_code,
                        'currency_symbol' => $setting->currency_symbol,
                    ],
                    $setting
                );
            }

            return $setting;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data): Setting
    {
        return DB::transaction(function () use ($data): Setting {
            $setting = $this->resolveSettings();
            $setting->update($data);

            return $setting;
        });
    }

    private function resolveSettings(): Setting
    {
        try {
            return Setting::firstOrCreate(['id' => 1], self::DEFAULT_SETTINGS);
        } catch (Throwable $exception) {
            report($exception);

            throw $exception;
        }
    }
}
