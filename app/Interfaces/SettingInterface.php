<?php

namespace App\Interfaces;

use App\Models\Setting;

interface SettingInterface
{
    /**
     * Retrieve the single global settings record, initializing defaults if needed.
     */
    public function getSettings(): Setting;

    /**
     * Update the single global settings record.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data): Setting;
}
