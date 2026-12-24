<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->numerify('商品 ####'),
            'description' => fake()->optional()->realText(50),
            'price' => fake()->numberBetween(1, 100) * 100,
        ];
    }
}
