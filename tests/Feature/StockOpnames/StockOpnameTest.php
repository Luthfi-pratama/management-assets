<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\StockOpnameFollowUp;
use App\Enums\StockOpnameItemResult;
use App\Enums\StockOpnameStatus;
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
use App\Models\Mutation;
use App\Models\Room;
use App\Models\StockOpname;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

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

    $this->pjIcu = User::factory()->create();
    $this->pjIcu->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIcu->units()->attach($this->icu->id);

    $this->pjIgd = User::factory()->create();
    $this->pjIgd->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIgd->units()->attach($this->igd->id);

    $this->pejabat = User::factory()->create();
    $this->pejabat->assignRole('PEJABAT_PERSETUJUAN');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('AUDITOR');

    $this->icuAsset1 = Asset::factory()->create([
        'name' => 'Monitor ICU 1',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    $this->icuAsset2 = Asset::factory()->create([
        'name' => 'Syringe Pump ICU 2',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    $this->icuAsset3 = Asset::factory()->create([
        'name' => 'Infus Pump ICU 3',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    // Excluded statuses
    $this->draftAsset = Asset::factory()->create([
        'name' => 'Draft ICU',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'status' => AssetStatus::TERDAFTAR_DRAFT,
    ]);

    $this->igdAsset = Asset::factory()->create([
        'name' => 'Aset IGD Luar Cakupan',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->igdRoom->id,
        'unit_id' => $this->igd->id,
        'funding_source_id' => $funding->id,
        'status' => AssetStatus::SIAP_PAKAI,
    ]);
});

test('uat-07 full stock opname lifecycle with snapshot, scan, reconciliation, follow-ups, close, and BA PDF', function () {
    // 1. Admin creates session for ICU
    $this->actingAs($this->admin)
        ->post(route('stock-opnames.store'), [
            'name' => 'Opname ICU',
            'period_start' => now()->toDateString(),
            'period_end' => now()->addDays(3)->toDateString(),
            'unit_ids' => [$this->icu->id],
        ])
        ->assertRedirect();

    $opname = StockOpname::query()->firstOrFail();

    // 2. Start -> snapshots only the 3 operational ICU assets (excludes draft and IGD)
    $this->actingAs($this->admin)
        ->post(route('stock-opnames.start', $opname))
        ->assertRedirect();

    expect($opname->items()->count())->toBe(3);

    // Second BERJALAN session for same unit is rejected
    $second = StockOpname::query()->create([
        'number' => 'SO/2026/12/0999',
        'name' => 'Opname Ganda',
        'period_start' => now()->toDateString(),
        'period_end' => now()->addDay()->toDateString(),
        'scope' => ['unit_ids' => [$this->icu->id]],
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->post(route('stock-opnames.start', $second))
        ->assertSessionHasErrors('status');

    // 3. PJ ICU scans asset1 in expected room (SESUAI), asset2 in IGD room (LOKASI_LAIN), skips asset3
    $this->actingAs($this->pjIcu)
        ->post(route('stock-opnames.check', $opname), [
            'code' => $this->icuAsset1->inventory_code,
            'found_room_id' => $this->icuRoom->id,
            'condition_found' => AssetCondition::BAIK->value,
            'label_ok' => true,
        ])
        ->assertRedirect();

    $this->actingAs($this->pjIcu)
        ->post(route('stock-opnames.check', $opname), [
            'code' => $this->icuAsset2->inventory_code,
            'found_room_id' => $this->igdRoom->id,
            'condition_found' => AssetCondition::BAIK->value,
            'label_ok' => true,
        ])
        ->assertRedirect();

    // Scanning out-of-scope asset fails
    $this->actingAs($this->admin)
        ->post(route('stock-opnames.check', $opname), [
            'code' => $this->igdAsset->inventory_code,
            'found_room_id' => $this->igdRoom->id,
            'condition_found' => AssetCondition::BAIK->value,
            'label_ok' => true,
        ])
        ->assertSessionHasErrors('code');

    // 4. Reconcile -> asset3 becomes TIDAK_DITEMUKAN
    $this->actingAs($this->admin)
        ->post(route('stock-opnames.reconcile', $opname))
        ->assertRedirect();

    $item1 = $opname->items()->where('asset_id', $this->icuAsset1->id)->firstOrFail();
    $item2 = $opname->items()->where('asset_id', $this->icuAsset2->id)->firstOrFail();
    $item3 = $opname->items()->where('asset_id', $this->icuAsset3->id)->firstOrFail();

    expect($item1->result)->toBe(StockOpnameItemResult::SESUAI);
    expect($item2->result)->toBe(StockOpnameItemResult::LOKASI_LAIN);
    expect($item3->result)->toBe(StockOpnameItemResult::TIDAK_DITEMUKAN);

    // Cannot close before follow-ups are set
    $this->actingAs($this->admin)
        ->post(route('stock-opnames.close', $opname))
        ->assertSessionHasErrors('status');

    // 5. Follow-up: MUTASI on item2, USULAN_HAPUS on item3
    $this->actingAs($this->admin)
        ->post(route('stock-opnames.items.follow-up', [$opname, $item2]), [
            'follow_up' => StockOpnameFollowUp::MUTASI->value,
        ])
        ->assertRedirect();

    $this->actingAs($this->admin)
        ->post(route('stock-opnames.items.follow-up', [$opname, $item3]), [
            'follow_up' => StockOpnameFollowUp::USULAN_HAPUS->value,
        ])
        ->assertRedirect();

    expect($item2->fresh()->follow_up_ref)->not->toBeNull();
    expect(Mutation::query()->count())->toBe(1);
    expect($item3->fresh()->follow_up_ref)->not->toBeNull();
    expect(Disposal::query()->count())->toBe(1);

    // 6. Close & sign & download BA PDF
    $this->actingAs($this->admin)
        ->post(route('stock-opnames.close', $opname))
        ->assertRedirect();

    expect($opname->fresh()->status)->toBe(StockOpnameStatus::DITUTUP);

    $this->actingAs($this->pejabat)
        ->post(route('stock-opnames.sign', $opname))
        ->assertRedirect();

    expect($opname->fresh()->signed_by)->toBe($this->pejabat->id);

    $this->actingAs($this->admin)
        ->get(route('stock-opnames.berita-acara', $opname))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('pj unit of another unit and auditor cannot check or manage stock opname', function () {
    $opname = StockOpname::query()->create([
        'number' => 'SO/2026/12/0888',
        'name' => 'Opname ICU Only',
        'period_start' => now()->toDateString(),
        'period_end' => now()->addDay()->toDateString(),
        'scope' => ['unit_ids' => [$this->icu->id]],
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)->post(route('stock-opnames.start', $opname))->assertRedirect();

    // PJ IGD cannot check ICU opname
    $this->actingAs($this->pjIgd)
        ->post(route('stock-opnames.check', $opname), [
            'code' => $this->icuAsset1->inventory_code,
            'found_room_id' => $this->icuRoom->id,
            'condition_found' => AssetCondition::BAIK->value,
            'label_ok' => true,
        ])
        ->assertForbidden();

    // Auditor is read-only
    $this->actingAs($this->auditor)
        ->get(route('stock-opnames.create'))
        ->assertForbidden();
});
