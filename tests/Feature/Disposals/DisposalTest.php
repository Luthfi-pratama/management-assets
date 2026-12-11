<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\DisposalFollowUpType;
use App\Enums\DisposalReasonType;
use App\Enums\DisposalStatus;
use App\Enums\TechnicianField;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Disposal;
use App\Models\Floor;
use App\Models\FundingSource;
use App\Models\MaintenanceSchedule;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::fake('local');

    $this->icu = Unit::factory()->create(['code' => 'ICU', 'name' => 'ICU']);
    $this->igd = Unit::factory()->create(['code' => 'IGD', 'name' => 'IGD']);
    $building = Building::factory()->create();
    $floor = Floor::factory()->create(['building_id' => $building->id]);
    $this->icuRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->icu->id]);
    $this->igdRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->igd->id]);

    $cat = AssetCategory::factory()->create(['code' => 'MEDIS', 'name' => 'Medis', 'inventory_prefix' => 'MED']);
    $subcat = AssetSubcategory::factory()->create(['category_id' => $cat->id, 'technician_field' => TechnicianField::ELEKTROMEDIS]);
    $bmd = BmdCode::factory()->create();
    $brand = Brand::factory()->create();
    $funding = FundingSource::factory()->create();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('ADMIN_ASET');

    $this->teknisi = User::factory()->create(['technician_field' => TechnicianField::ELEKTROMEDIS]);
    $this->teknisi->assignRole('TEKNISI_PEMELIHARAAN');

    $this->pjIcu = User::factory()->create();
    $this->pjIcu->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIcu->units()->attach($this->icu->id);

    $this->pejabat = User::factory()->create();
    $this->pejabat->assignRole('PEJABAT_PERSETUJUAN');

    $this->manajemen = User::factory()->create();
    $this->manajemen->assignRole('MANAJEMEN');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('AUDITOR');

    $this->asset1 = Asset::factory()->create([
        'name' => 'Ventilator Rusak 1',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'acquisition_value' => 80_000_000,
        'status' => AssetStatus::TIDAK_LAIK_PAKAI,
        'condition' => AssetCondition::RUSAK_BERAT,
    ]);

    $this->asset2 = Asset::factory()->create([
        'name' => 'Monitor Rusak 2',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'acquisition_value' => 50_000_000,
        'status' => AssetStatus::TIDAK_LAIK_PAKAI,
        'condition' => AssetCondition::RUSAK_BERAT,
    ]);
});

test('uat-08 full disposal lifecycle with 2-step approval, SK finalization, and read-only DIHAPUSKAN archive', function () {
    MaintenanceSchedule::factory()->create(['asset_id' => $this->asset1->id, 'is_active' => true]);

    // 1. Admin creates draft for 2 assets (total 130jt >= 100jt threshold)
    $this->actingAs($this->admin)
        ->post(route('disposals.store'), [
            'asset_ids' => [$this->asset1->id, $this->asset2->id],
            'reason_type' => DisposalReasonType::RUSAK_BERAT->value,
            'description' => 'Kedua alat rusak berat dan tidak ekonomis untuk diperbaiki.',
        ])
        ->assertRedirect();

    $disposal = Disposal::query()->with('items')->firstOrFail();
    expect($disposal->requires_management)->toBeTrue();

    // 2. Request technical recommendations -> assets become DIUSULKAN_HAPUS
    $this->actingAs($this->admin)
        ->post(route('disposals.request-recommendations', $disposal))
        ->assertRedirect();

    expect($this->asset1->fresh()->status)->toBe(AssetStatus::DIUSULKAN_HAPUS);

    // Cannot submit before all recommendations are filled
    $this->actingAs($this->admin)
        ->post(route('disposals.submit', $disposal))
        ->assertSessionHasErrors('status');

    // 3. Technician fills recommendations for both items
    foreach ($disposal->items as $item) {
        $this->actingAs($this->teknisi)
            ->post(route('disposals.items.recommend', [$disposal, $item]), [
                'technical_recommendation' => 'Komponen utama rusak permanen dan suku cadang sudah diskontinyu.',
            ])
            ->assertRedirect();
    }

    // 4. Admin submits -> DIAJUKAN with 2 approval steps
    $this->actingAs($this->admin)
        ->post(route('disposals.submit', $disposal))
        ->assertRedirect();

    $steps = $disposal->approvals()->orderBy('sequence')->get();
    expect($steps)->toHaveCount(2);

    $this->actingAs($this->pejabat)->post(route('approvals.decide', $steps[0]), ['approve' => true])->assertRedirect();
    $this->actingAs($this->manajemen)->post(route('approvals.decide', $steps[1]), ['approve' => true])->assertRedirect();

    // Before SK is filled, assets are still DIUSULKAN_HAPUS (not DIHAPUSKAN)
    expect($disposal->fresh()->status)->toBe(DisposalStatus::DISETUJUI);
    expect($this->asset1->fresh()->status)->toBe(AssetStatus::DIUSULKAN_HAPUS);

    // 5. Admin fills SK -> assets become DIHAPUSKAN and schedules deactivated
    $this->actingAs($this->admin)
        ->post(route('disposals.finalize', $disposal), [
            'sk_number' => 'SK/HPS/2026/001',
            'sk_date' => now('Asia/Jakarta')->toDateString(),
            'follow_up_type' => DisposalFollowUpType::PEMUSNAHAN->value,
            'sk_file' => UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($this->asset1->fresh()->status)->toBe(AssetStatus::DIHAPUSKAN);
    expect($this->asset2->fresh()->status)->toBe(AssetStatus::DIHAPUSKAN);
    expect(MaintenanceSchedule::query()->where('asset_id', $this->asset1->id)->first()->is_active)->toBeFalse();

    // 6. DIHAPUSKAN asset rejects update, mutation, loan, and ticket
    $this->actingAs($this->admin)
        ->get(route('assets.edit', $this->asset1))
        ->assertForbidden();

    $this->actingAs($this->pjIcu)
        ->post(route('mutations.store'), [
            'asset_id' => $this->asset1->id,
            'to_room_id' => $this->igdRoom->id,
            'reason' => 'Coba mutasi aset dihapuskan.',
        ])
        ->assertSessionHasErrors('asset_id');

    $this->actingAs($this->pjIcu)
        ->post(route('tickets.store'), [
            'asset_id' => $this->asset1->id,
            'urgency' => 'SEDANG',
            'usability' => 'TIDAK',
            'symptom' => 'Coba lapor kerusakan aset yang sudah dihapuskan.',
        ])
        ->assertSessionHasErrors('asset_id');
});

test('rejected disposal restores asset previous status and blocks ineligible statuses', function () {
    $this->asset1->forceFill(['status' => AssetStatus::DALAM_MUTASI])->save();

    $this->actingAs($this->admin)
        ->post(route('disposals.store'), [
            'asset_ids' => [$this->asset1->id],
            'reason_type' => DisposalReasonType::RUSAK_BERAT->value,
            'description' => 'Mencoba mengusulkan aset yang sedang dalam mutasi.',
        ])
        ->assertSessionHasErrors('asset_ids');

    // HILANG skips recommendation requirement
    $this->actingAs($this->admin)
        ->post(route('disposals.store'), [
            'asset_ids' => [$this->asset2->id],
            'reason_type' => DisposalReasonType::HILANG->value,
            'description' => 'Aset tidak ditemukan saat stock opname dan berita acara kehilangan.',
        ])
        ->assertRedirect();

    $disposal = Disposal::query()->firstOrFail();
    $this->actingAs($this->admin)->post(route('disposals.submit', $disposal))->assertRedirect();
    expect($this->asset2->fresh()->status)->toBe(AssetStatus::DIUSULKAN_HAPUS);

    $step = $disposal->approvals()->firstOrFail();
    $this->actingAs($this->pejabat)
        ->post(route('approvals.decide', $step), [
            'approve' => false,
            'reason' => 'Perlu penelusuran ulang oleh unit terlebih dahulu.',
        ])
        ->assertRedirect();

    expect($disposal->fresh()->status)->toBe(DisposalStatus::DITOLAK);
    expect($this->asset2->fresh()->status)->toBe(AssetStatus::TIDAK_LAIK_PAKAI);
});

test('permissions enforce disposal roles', function () {
    $this->actingAs($this->pjIcu)->get(route('disposals.create'))->assertForbidden();
    $this->actingAs($this->auditor)->get(route('disposals.create'))->assertForbidden();

    $disposal = Disposal::query()->create([
        'number' => 'HPS/2026/12/0099',
        'reason_type' => DisposalReasonType::RUSAK_BERAT,
        'description' => 'Uji izin rekomendasi teknis.',
        'status' => DisposalStatus::MENUNGGU_REKOMENDASI_TEKNIS,
        'proposed_by' => $this->admin->id,
    ]);
    $item = $disposal->items()->create([
        'asset_id' => $this->asset2->id,
        'previous_status' => AssetStatus::TIDAK_LAIK_PAKAI,
        'book_value_at_proposal' => 50_000_000,
    ]);

    $this->actingAs($this->admin)
        ->post(route('disposals.items.recommend', [$disposal, $item]), [
            'technical_recommendation' => 'Admin Aset tidak boleh mengisi rekomendasi teknis.',
        ])
        ->assertForbidden();
});
