<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));
        $shortName = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3));

        if (strlen($shortName) < 2) {
            $shortName = strtoupper(fake()->unique()->lexify('???'));
        }

        return [
            'name' => $name,
            'short_name' => $shortName.fake()->unique()->numerify('#'),
            'is_active' => fake()->boolean(90),
        ];
    }
}
