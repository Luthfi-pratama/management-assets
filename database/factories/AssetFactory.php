<?php

namespace Database\Factories;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_code' => strtoupper(fake()->unique()->bothify('MED-2026-#####')),
            'name' => 'Alat '.fake()->words(2, true),
            'subcategory_id' => AssetSubcategory::factory(),
            'bmd_code_id' => BmdCode::factory(),
            'brand_id' => Brand::factory(),
            'model' => strtoupper(fake()->bothify('MDL-###')),
            'serial_number' => strtoupper(fake()->unique()->bothify('SN-########')),
            'room_id' => null,
            'unit_id' => null,
            'acquisition_date' => now()->subMonths(3)->toDateString(),
            'acquisition_value' => 15_000_000,
            'residual_value' => 0,
            'useful_life_months' => 60,
            'funding_source_id' => FundingSource::factory(),
            'contract_number' => null,
            'vendor_id' => null,
            'warranty_starts_on' => null,
            'warranty_ends_on' => null,
            'permit_number' => null,
            'risk_class' => null,
            'requires_calibration' => false,
            'manufacture_year' => (int) now()->format('Y') - 1,
            'parent_asset_id' => null,
            'status' => AssetStatus::TERDAFTAR_DRAFT,
            'condition' => AssetCondition::BAIK,
            'is_extracomptable' => false,
            'photo_path' => null,
            'cancelled_at' => null,
            'cancelled_reason' => null,
            'created_by' => User::factory(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Asset $asset): void {
            if ($asset->room_id !== null && $asset->unit_id === null) {
                $asset->unit_id = Room::query()->whereKey($asset->room_id)->value('unit_id')
                    ?? Unit::factory()->create()->id;
            } elseif ($asset->unit_id !== null && $asset->room_id === null) {
                $asset->room_id = Room::factory()->create(['unit_id' => $asset->unit_id])->id;
            } elseif ($asset->room_id === null && $asset->unit_id === null) {
                $room = Room::factory()->create();
                $asset->room_id = $room->id;
                $asset->unit_id = $room->unit_id;
            }
        });
    }

    public function readyToUse(): static
    {
        return $this->state(fn () => [
            'status' => AssetStatus::SIAP_PAKAI,
        ]);
    }

    public function withStatus(AssetStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
        ]);
    }
}
