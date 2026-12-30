<?php

namespace App\Models;

use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    use HasFactory;
    use RecordsActivity;

    public const WALKING_CUSTOMER_NAME = 'Walking Customer';

    protected $fillable = [
        'branch_id',
        'name',
        'phone',
        'email',
        'date_of_birth',
        'address',
        'city',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isWalkingCustomer(): bool
    {
        return $this->name === self::WALKING_CUSTOMER_NAME;
    }
}
