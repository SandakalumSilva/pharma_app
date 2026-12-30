<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * Real pharmacy-related units.
     *
     * @var list<array{name:string, short_name:string, is_active:bool}>
     */
    private const UNITS = [
        ['name' => 'Tablet', 'short_name' => 'Tab', 'is_active' => true],
        ['name' => 'Capsule', 'short_name' => 'Cap', 'is_active' => true],
        ['name' => 'Syrup', 'short_name' => 'Syr', 'is_active' => true],
        ['name' => 'Bottle', 'short_name' => 'Btl', 'is_active' => true],
        ['name' => 'Injection', 'short_name' => 'Inj', 'is_active' => true],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::UNITS as $unit) {
            Unit::query()->firstOrCreate(
                ['name' => $unit['name']],
                $unit,
            );
        }

        // Extra fake units for local/demo seeding (only when the real baseline was just seeded).
        if (Unit::query()->count() <= count(self::UNITS)) {
            Unit::factory()->count(5)->create();
        }
    }
}
