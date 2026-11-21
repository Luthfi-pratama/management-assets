<?php

namespace Database\Factories;

use App\Models\AssetSubcategory;
use App\Models\PmChecklistTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PmChecklistTemplate>
 */
class PmChecklistTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subcategory_id' => AssetSubcategory::factory(),
            'name' => 'Checklist PM '.fake()->word(),
            'items' => [
                ['label' => 'Pemeriksaan fisik', 'type' => 'check'],
                ['label' => 'Catatan teknisi', 'type' => 'text'],
            ],
            'is_active' => true,
        ];
    }
}
