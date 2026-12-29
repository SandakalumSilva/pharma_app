<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class Setting extends Model
{
    protected $fillable = [
        'pharmacy_name',
        'pharmacy_logo',
        'currency_code',
        'currency_symbol',
    ];

    protected static function booted(): void
    {
        static::creating(function (Setting $setting): void {
            if (static::query()->exists()) {
                throw new RuntimeException('Only one global pharmacy settings record is allowed.');
            }
        });
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->pharmacy_logo !== null
            ? Storage::disk('public')->url($this->pharmacy_logo)
            : null;
    }

    public function currencyName(): string
    {
        $currency = config('currencies.'.$this->currency_code);

        return is_array($currency) ? (string) $currency['name'] : $this->currency_code;
    }

    public function formatAmount(int|float|string $amount): string
    {
        return $this->currency_symbol.number_format((float) $amount, 2);
    }
}
