<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Branch> */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Pharmacy',
            'code' => 'BR-'.fake()->unique()->numberBetween(100, 999),
            'phone' => sprintf(
                '%03d%03d%04d',
                fake()->numberBetween(200, 989),
                fake()->numberBetween(100, 999),
                fake()->numberBetween(1000, 9999),
            ),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the branch is located in the United States.
     */
    public function usa(): static
    {
        return $this->state(fn (): array => [
            'phone' => sprintf(
                '%03d%03d%04d',
                fake()->numberBetween(201, 989),
                fake()->numberBetween(200, 999),
                fake()->numberBetween(1000, 9999),
            ),
            'address' => fake()->streetAddress().', '.fake()->city().', '
                .fake()->stateAbbr().' '.fake()->postcode(),
        ]);
    }
}
