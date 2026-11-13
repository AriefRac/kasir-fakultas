<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Enums\ShowcaseType;
use App\Models\Showcase;
use App\Models\ShowcaseOwner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Showcase>
 */
class ShowcaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'SC-'.fake()->unique()->numerify('###'),
            'name' => 'Rak '.fake()->word(),
            'type' => ShowcaseType::GeneralShelf,
            'owner_id' => fn () => ShowcaseOwner::manager()->id,
            'cold_fee' => 0,
            'status' => RecordStatus::Active,
        ];
    }

    public function fridge(int $coldFee = 500): static
    {
        return $this->state(['name' => 'Kulkas '.fake()->word(), 'type' => ShowcaseType::Fridge, 'cold_fee' => $coldFee]);
    }
}
