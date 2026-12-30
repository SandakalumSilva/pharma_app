<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)).' '.fake()->numerify('###mg'),
            'generic_name' => ucfirst(fake()->words(2, true)),
            'brand_name' => ucfirst(fake()->word()),
            'sku' => strtoupper(fake()->unique()->bothify('PRD-####??')),
            'barcode' => fake()->unique()->numerify('890100#######'),
            'prescription_required' => fake()->boolean(40),
            'reorder_level' => fake()->randomFloat(3, 0, 500),
            'is_active' => fake()->boolean(90),
        ];
    }
}
