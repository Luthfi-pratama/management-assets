<?php

namespace Database\Factories;

use App\Models\AssetCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetCategory>
 */
class AssetCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('KAT???')),
            'name' => 'Kategori '.fake()->unique()->word(),
            'inventory_prefix' => strtoupper(fake()->unique()->lexify('???')),
        ];
    }
}
