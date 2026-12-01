<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Exceptions\InvalidAssetTransition;
use App\Models\Asset;
use App\Models\AssetStatusHistory;
use App\Services\AssetStatusService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->service = app(AssetStatusService::class);
});

/**
 * Every 8x8 pair of (fromStatus, toStatus) according to PRD §3.2 & ARCHITECTURE §5.1.
 */
dataset('all_status_pairs', function () {
    $map = AssetStatusService::transitionMap();
    $cases = [];

    foreach (AssetStatus::cases() as $from) {
        $allowed = $map[$from->value] ?? [];
        foreach (AssetStatus::cases() as $to) {
            $cases["{$from->value} -> {$to->value}"] = [
                $from,
                $to,
                in_array($to, $allowed, true),
            ];
        }
    }

    return $cases;
});

test('transition matrix enforces every 8x8 status pair', function (AssetStatus $from, AssetStatus $to, bool $shouldPass) {
    $technician = userWithRole('TEKNISI_PEMELIHARAAN');
    $asset = Asset::factory()->withStatus($from)->create();

    if ($shouldPass) {
        $this->service->transition(
            $asset,
            $to,
            $technician,
            'Uji pasangan transisi sah',
            $asset,
        );

        expect($asset->fresh()->status)->toBe($to);

        $history = AssetStatusHistory::query()->where('asset_id', $asset->id)->latest('id')->firstOrFail();
        expect($history->from_status)->toBe($from)
            ->and($history->to_status)->toBe($to)
            ->and($history->reason)->toBe('Uji pasangan transisi sah');

        $activity = Activity::query()
            ->where('subject_type', Asset::class)
            ->where('subject_id', $asset->id)
            ->latest('id')
            ->firstOrFail();
        expect($activity->causer_id)->toBe($technician->id);
    } else {
        expect(fn () => $this->service->transition($asset, $to, $technician, 'Uji transisi tidak sah'))
            ->toThrow(InvalidAssetTransition::class);

        expect($asset->fresh()->status)->toBe($from);
    }
})->with('all_status_pairs');

test('only technician or system can return asset from repair or unfit to ready to use', function (AssetStatus $from) {
    $admin = userWithRole('ADMIN_ASET');
    $technician = userWithRole('TEKNISI_PEMELIHARAAN');

    $assetByAdmin = Asset::factory()->withStatus($from)->create();
    expect(fn () => $this->service->transition($assetByAdmin, AssetStatus::SIAP_PAKAI, $admin, 'Coba oleh admin'))
        ->toThrow(InvalidAssetTransition::class);
    expect($assetByAdmin->fresh()->status)->toBe($from);

    $assetByTech = Asset::factory()->withStatus($from)->create();
    $this->service->transition($assetByTech, AssetStatus::SIAP_PAKAI, $technician, 'Lulus perbaikan', null, AssetCondition::BAIK);
    expect($assetByTech->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);

    $assetBySystem = Asset::factory()->withStatus($from)->create();
    $this->service->transition($assetBySystem, AssetStatus::SIAP_PAKAI, null, 'Kalibrasi otomatis lulus');
    expect($assetBySystem->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);
})->with([
    'DALAM_PERBAIKAN' => [AssetStatus::DALAM_PERBAIKAN],
    'TIDAK_LAIK_PAKAI' => [AssetStatus::TIDAK_LAIK_PAKAI],
]);

test('rejected disposal returns asset only to its recorded previous status', function () {
    $admin = userWithRole('ADMIN_ASET');
    $pejabat = userWithRole('PEJABAT_PERSETUJUAN');
    $asset = Asset::factory()->withStatus(AssetStatus::TIDAK_LAIK_PAKAI)->create();

    $this->service->transition($asset, AssetStatus::DIUSULKAN_HAPUS, $admin, 'Usul penghapusan');

    expect(fn () => $this->service->transition($asset, AssetStatus::SIAP_PAKAI, $pejabat, 'Tolak ke status salah'))
        ->toThrow(InvalidAssetTransition::class);

    $this->service->transition($asset, AssetStatus::TIDAK_LAIK_PAKAI, $pejabat, 'Usulan ditolak, kembali ke status asal');
    expect($asset->fresh()->status)->toBe(AssetStatus::TIDAK_LAIK_PAKAI);
});

test('cancelled draft cannot transition', function () {
    $admin = userWithRole('ADMIN_ASET');
    $asset = Asset::factory()->create([
        'cancelled_at' => now(),
        'cancelled_reason' => 'Salah input data aset',
    ]);

    expect(fn () => $this->service->transition($asset, AssetStatus::SIAP_PAKAI, $admin, 'Validasi'))
        ->toThrow(InvalidAssetTransition::class);
});
