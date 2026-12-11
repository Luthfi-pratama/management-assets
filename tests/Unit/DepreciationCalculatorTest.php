<?php

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Disposal;
use App\Models\DisposalItem;
use App\Services\DepreciationCalculator;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('depreciation calculator handles straight-line, residual, extracomptable, periods, and rounding', function (
    array $assetAttrs,
    string $period,
    string $startMode,
    string $asOf,
    float $expectedAccumulated,
    float $expectedBookValue,
) {
    Settings::set('depreciation.period', $period);
    Settings::set('depreciation.start', $startMode);

    $asset = new Asset($assetAttrs);
    $calc = app(DepreciationCalculator::class);
    $result = $calc->bookValueAt($asset, Carbon::parse($asOf, 'Asia/Jakarta'));

    expect($result['accumulated'])->toBe($expectedAccumulated);
    expect($result['book_value'])->toBe($expectedBookValue);
})->with([
    'monthly normal 6 months' => [
        ['acquisition_value' => 12_000_000, 'residual_value' => 0, 'useful_life_months' => 60, 'acquisition_date' => '2026-01-15', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'MONTHLY', 'NEXT_MONTH', '2026-07-01', 1_200_000.0, 10_800_000.0,
    ],
    'with residual value' => [
        ['acquisition_value' => 13_000_000, 'residual_value' => 1_000_000, 'useful_life_months' => 60, 'acquisition_date' => '2026-01-10', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'MONTHLY', 'NEXT_MONTH', '2026-07-01', 1_200_000.0, 11_800_000.0,
    ],
    'extracomptable does not depreciate' => [
        ['acquisition_value' => 500_000, 'residual_value' => 0, 'useful_life_months' => 24, 'acquisition_date' => '2025-01-01', 'is_extracomptable' => true, 'status' => AssetStatus::SIAP_PAKAI],
        'MONTHLY', 'NEXT_MONTH', '2026-07-01', 0.0, 500_000.0,
    ],
    'useful life exhausted stops at residual value' => [
        ['acquisition_value' => 10_000_000, 'residual_value' => 1_000_000, 'useful_life_months' => 12, 'acquisition_date' => '2024-01-01', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'MONTHLY', 'NEXT_MONTH', '2026-12-01', 9_000_000.0, 1_000_000.0,
    ],
    'semester period before 6 months is zero' => [
        ['acquisition_value' => 12_000_000, 'residual_value' => 0, 'useful_life_months' => 24, 'acquisition_date' => '2026-01-01', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'SEMESTER', 'NEXT_MONTH', '2026-05-01', 0.0, 12_000_000.0,
    ],
    'semester period at 6 months' => [
        ['acquisition_value' => 12_000_000, 'residual_value' => 0, 'useful_life_months' => 24, 'acquisition_date' => '2026-01-01', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'SEMESTER', 'NEXT_MONTH', '2026-07-01', 3_000_000.0, 9_000_000.0,
    ],
    'yearly period at 12 months' => [
        ['acquisition_value' => 24_000_000, 'residual_value' => 0, 'useful_life_months' => 48, 'acquisition_date' => '2025-01-01', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'YEARLY', 'NEXT_MONTH', '2026-02-01', 6_000_000.0, 18_000_000.0,
    ],
    'same month start mode includes acquisition month' => [
        ['acquisition_value' => 12_000_000, 'residual_value' => 0, 'useful_life_months' => 12, 'acquisition_date' => '2026-01-15', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'MONTHLY', 'SAME_MONTH', '2026-01-25', 1_000_000.0, 11_000_000.0,
    ],
    'rounding remainder absorbed at end of useful life' => [
        ['acquisition_value' => 10_000_000, 'residual_value' => 0, 'useful_life_months' => 3, 'acquisition_date' => '2026-01-01', 'is_extracomptable' => false, 'status' => AssetStatus::SIAP_PAKAI],
        'MONTHLY', 'NEXT_MONTH', '2026-04-01', 10_000_000.0, 0.0,
    ],
]);

test('disposed asset stops depreciating at SK date', function () {
    Settings::set('depreciation.period', 'MONTHLY');
    Settings::set('depreciation.start', 'NEXT_MONTH');

    $asset = Asset::factory()->create([
        'acquisition_value' => 12_000_000,
        'residual_value' => 0,
        'useful_life_months' => 12,
        'acquisition_date' => '2026-01-01',
        'is_extracomptable' => false,
        'status' => AssetStatus::DIHAPUSKAN,
    ]);

    $disposal = Disposal::query()->create([
        'number' => 'HPS/2026/04/0001',
        'reason_type' => 'RUSAK_BERAT',
        'description' => 'Rusak berat',
        'status' => 'DISETUJUI',
        'proposed_by' => $asset->created_by,
        'sk_number' => 'SK/001',
        'sk_date' => '2026-04-15',
        'finalized_at' => now(),
    ]);

    DisposalItem::query()->create([
        'disposal_id' => $disposal->id,
        'asset_id' => $asset->id,
        'previous_status' => AssetStatus::TIDAK_LAIK_PAKAI,
        'book_value_at_proposal' => 9_000_000,
    ]);

    $result = app(DepreciationCalculator::class)->bookValueAt($asset, Carbon::parse('2026-12-01', 'Asia/Jakarta'));

    // Feb, Mar, Apr = 3 months = 3_000_000 (stops at April SK date)
    expect($result['accumulated'])->toBe(3_000_000.0);
    expect($result['book_value'])->toBe(9_000_000.0);
});
