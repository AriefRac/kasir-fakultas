<?php

namespace Database\Factories;

use App\Enums\PlacementStatus;
use App\Models\Placement;
use App\Models\Product;
use App\Models\Showcase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Stok awal diisi lewat StockService di test (agar invarian stok terjaga), bukan di sini.
 *
 * @extends Factory<Placement>
 */
class PlacementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'showcase_id' => Showcase::factory(),
            'stock' => 0,
            'starts_at' => now()->subMonth(),
            'status' => PlacementStatus::Active,
        ];
    }
}
