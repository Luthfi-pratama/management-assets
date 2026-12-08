<?php

namespace Database\Factories;

use App\Enums\AssetReceiptStatus;
use App\Models\AssetReceipt;
use App\Models\FundingSource;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetReceipt>
 */
class AssetReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $now = now('Asia/Jakarta');

        return [
            'number' => sprintf('PNR/%s/%s/%04d', $now->format('Y'), $now->format('m'), fake()->unique()->numberBetween(1, 9999)),
            'bast_number' => 'BAST/'.fake()->unique()->bothify('###/RSUD/2026'),
            'received_on' => $now->toDateString(),
            'vendor_id' => Vendor::factory(),
            'funding_source_id' => FundingSource::factory(),
            'contract_number' => 'SPK/'.fake()->bothify('###/2026'),
            'notes' => null,
            'status' => AssetReceiptStatus::DRAF,
            'created_by' => User::factory(),
        ];
    }
}
