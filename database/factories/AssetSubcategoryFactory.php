<?php

namespace Database\Factories;

use App\Enums\TechnicianField;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetSubcategory>
 */
class AssetSubcategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => AssetCategory::factory(),
            'code' => strtoupper(fake()->unique()->bothify('SUB-###')),
            'name' => fake()->unique()->words(2, true),
            'default_useful_life_months' => 60,
            'pm_interval_months' => 6,
            'requires_calibration' => false,
            'calibration_interval_months' => null,
            'technician_field' => TechnicianField::SARPRAS,
            'is_active' => true,
        ];
    }
}
