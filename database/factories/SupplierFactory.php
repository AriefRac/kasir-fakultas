<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Enums\SupplierType;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'SUP-'.fake()->unique()->numerify('####'),
            'name' => fake()->company(),
            'type' => SupplierType::External,
            'identity_number' => null,
            'phone' => fake()->numerify('08##########'),
            'status' => RecordStatus::Active,
        ];
    }

    public function withBank(): static
    {
        return $this->afterCreating(function (Supplier $supplier): void {
            $supplier->bankAccounts()->create([
                'bank_name' => 'BSI',
                'account_number' => fake()->numerify('7#########'),
                'account_holder' => $supplier->name,
                'valid_from' => now()->subYear(),
            ]);
        });
    }
}
