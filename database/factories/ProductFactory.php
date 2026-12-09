<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'PRD-'.fake()->unique()->numerify('####'),
            'name' => fake()->words(2, true),
            'supplier_id' => Supplier::factory(),
            'base_selling_price' => 5000,
            'status' => RecordStatus::Active,
        ];
    }
}
