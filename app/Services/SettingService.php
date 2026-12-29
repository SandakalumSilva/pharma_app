<?php

namespace App\Services;

use App\Interfaces\SettingInterface;
use App\Models\Setting;
use App\Traits\RecordsActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SettingService
{
    use RecordsActivity;

    public const CACHE_KEY = 'pharmacy.settings';

    public function __construct(protected SettingInterface $settingRepository) {}

    public function getSettings(): Setting
    {
        $settings = Cache::rememberForever(
            self::CACHE_KEY,
            fn() => $this->settingRepository->getSettings()->toArray()
        );

        return (new Setting())->forceFill($settings);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data, ?UploadedFile $logo = null): ?Setting
    {
        $current = $this->getSettings();
        $storage = Storage::disk('public');
        $newLogoPath = null;
        $oldLogoPath = $current->pharmacy_logo;
        $removeLogo = ! empty($data['remove_logo']);

        try {
            if ($logo !== null) {
                $newLogoPath = $logo->store('settings', 'public');

                if ($newLogoPath === false) {
                    throw new RuntimeException('Failed to store the pharmacy logo.');
                }
            }

            $updates = [
                'pharmacy_name' => $data['pharmacy_name'],
                'currency_code' => $data['currency_code'],
                'currency_symbol' => $data['currency_symbol'],
            ];

            if ($newLogoPath !== null) {
                $updates['pharmacy_logo'] = $newLogoPath;
            } elseif ($removeLogo) {
                $updates['pharmacy_logo'] = null;
            }

            $updated = DB::transaction(function () use ($current, $updates): Setting {
                $setting = $this->settingRepository->updateSettings($updates);
                $this->recordChanges($current, $setting);

                return $setting;
            });

            Cache::forget(self::CACHE_KEY);

            if (($newLogoPath !== null || ($removeLogo && $oldLogoPath !== null)) && $oldLogoPath !== null) {
                $storage->delete($oldLogoPath);
            }

            return $updated;
        } catch (Throwable $exception) {
            if ($newLogoPath !== null) {
                $storage->delete($newLogoPath);
            }

            Log::error('Failed to update pharmacy settings: ' . $exception->getMessage(), [
                'exception' => $exception,
                'settings_id' => $current->id,
            ]);

            return null;
        }
    }

    public function formatCurrency(int|float|string $amount, ?Setting $setting = null): string
    {
        return ($setting ?? $this->getSettings())->formatAmount($amount);
    }

    private function recordChanges(Setting $old, Setting $new): void
    {
        $actor = Auth::user();

        if ($old->pharmacy_name !== $new->pharmacy_name) {
            $this->recordActivity(
                $actor,
                'settings',
                'updated',
                'Pharmacy settings updated.',
                [
                    'settings_id' => $new->id,
                    'old' => ['pharmacy_name' => $old->pharmacy_name],
                    'attributes' => ['pharmacy_name' => $new->pharmacy_name],
                ],
                $new
            );
        }

        if ($old->currency_code !== $new->currency_code || $old->currency_symbol !== $new->currency_symbol) {
            $this->recordActivity(
                $actor,
                'settings',
                'currency_changed',
                "Pharmacy currency changed from {$old->currency_code} to {$new->currency_code}.",
                [
                    'settings_id' => $new->id,
                    'old' => [
                        'currency_code' => $old->currency_code,
                        'currency_symbol' => $old->currency_symbol,
                    ],
                    'attributes' => [
                        'currency_code' => $new->currency_code,
                        'currency_symbol' => $new->currency_symbol,
                    ],
                ],
                $new
            );
        }

        if ($new->pharmacy_logo !== $old->pharmacy_logo) {
            $logoRemoved = $new->pharmacy_logo === null;

            $this->recordActivity(
                $actor,
                'settings',
                $logoRemoved ? 'logo_removed' : 'logo_updated',
                $logoRemoved ? 'Pharmacy logo removed.' : 'Pharmacy logo updated.',
                [
                    'settings_id' => $new->id,
                    'old_logo' => $old->pharmacy_logo,
                    'logo' => $new->pharmacy_logo,
                ],
                $new
            );
        }
    }
}
