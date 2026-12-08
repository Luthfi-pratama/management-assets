<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLocationHistory;
use App\Models\AssetStatusHistory;
use App\Models\AssetSubcategory;
use App\Models\Attachment;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\Unit;
use App\Services\InventoryCodeGenerator;
use App\Support\Settings;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function validAssetPayload(array $overrides = []): array
{
    $category = AssetCategory::query()->firstOrCreate(
        ['code' => 'MEDIS'],
        ['name' => 'Alat Medis', 'inventory_prefix' => 'MED'],
    );
    $subcategory = AssetSubcategory::factory()->create([
        'category_id' => $category->id,
        'default_useful_life_months' => 84,
        'requires_calibration' => true,
        'calibration_interval_months' => 12,
    ]);
    $room = Room::factory()->create();
    $bmd = BmdCode::factory()->create();
    $brand = Brand::factory()->create();
    $funding = FundingSource::factory()->create();

    return array_merge([
        'inventory_code' => '',
        'name' => 'Patient Monitor Mindray',
        'subcategory_id' => $subcategory->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'model' => 'iMEC 12',
        'serial_number' => 'SN-PM-'.fake()->unique()->numerify('#####'),
        'room_id' => $room->id,
        'unit_id' => $room->unit_id,
        'acquisition_date' => now('Asia/Jakarta')->subMonth()->toDateString(),
        'acquisition_value' => 50_000_000,
        'residual_value' => 0,
        'funding_source_id' => $funding->id,
    ], $overrides);
}

test('admin aset can create draft asset with subcategory defaults, auto code, extracomptable flag, and initial histories', function () {
    $admin = userWithRole('ADMIN_ASET');
    $payload = validAssetPayload(['acquisition_value' => 500_000]);

    $this->actingAs($admin)
        ->post(route('assets.store'), $payload)
        ->assertRedirect();

    $asset = Asset::query()->firstOrFail();

    expect($asset->inventory_code)->toMatch('/^MED-\d{4}-00001$/')
        ->and($asset->status)->toBe(AssetStatus::TERDAFTAR_DRAFT)
        ->and($asset->condition)->toBe(AssetCondition::BAIK)
        ->and($asset->useful_life_months)->toBe(84)
        ->and($asset->requires_calibration)->toBeTrue()
        ->and($asset->is_extracomptable)->toBeTrue();

    expect(AssetStatusHistory::where('asset_id', $asset->id)->count())->toBe(1)
        ->and(AssetLocationHistory::where('asset_id', $asset->id)->whereNull('ended_at')->count())->toBe(1);
});

test('a generated inventory code that collides with a concurrent save is retried with a fresh code', function () {
    $payload = validAssetPayload();
    Asset::factory()->create(['inventory_code' => 'MED-2026-00001']);

    $this->mock(InventoryCodeGenerator::class)
        ->shouldReceive('generate')
        ->twice()
        ->andReturn('MED-2026-00001', 'MED-2026-00002');

    $this->actingAs(userWithRole('ADMIN_ASET'))
        ->post(route('assets.store'), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Asset::where('serial_number', $payload['serial_number'])->value('inventory_code'))->toBe('MED-2026-00002');
});

test('a manually entered duplicate inventory code is rejected by validation', function () {
    Asset::factory()->create(['inventory_code' => 'MED-2026-00001']);

    $this->actingAs(userWithRole('ADMIN_ASET'))
        ->post(route('assets.store'), validAssetPayload(['inventory_code' => 'MED-2026-00001']))
        ->assertSessionHasErrors('inventory_code');
});

test('inventory code generator generates unique sequential codes following settings format', function () {
    Settings::set('asset.inventory_code_format', '{CAT}/{YYYY}/{SEQ:4}');

    $med = AssetCategory::factory()->create(['code' => 'MEDIS', 'inventory_prefix' => 'MED']);
    $nmd = AssetCategory::factory()->create(['code' => 'NON_MEDIS', 'inventory_prefix' => 'NMD']);
    $generator = app(InventoryCodeGenerator::class);

    $year = now('Asia/Jakarta')->format('Y');
    $code1 = $generator->generate($med);
    Asset::factory()->create(['inventory_code' => $code1]);
    $code2 = $generator->generate($med);
    $codeNmd = $generator->generate($nmd);

    expect($code1)->toBe("MED/{$year}/0001")
        ->and($code2)->toBe("MED/{$year}/0002")
        ->and($codeNmd)->toBe("NMD/{$year}/0001");
});

test('admin aset can validate non-medical draft to ready to use and cancel unvalidated draft with reason', function () {
    $admin = userWithRole('ADMIN_ASET');
    $draftA = Asset::factory()->create(['requires_calibration' => false]);
    $draftB = Asset::factory()->create();

    $this->actingAs($admin)
        ->post(route('assets.validate', $draftA))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($draftA->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);

    $this->actingAs($admin)
        ->post(route('assets.cancel', $draftB), ['reason' => 'Salah input data pencatatan awal'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $draftB->refresh();
    expect($draftB->cancelled_at)->not->toBeNull()
        ->and($draftB->cancelled_reason)->toBe('Salah input data pencatatan awal');

    // Cancelled draft cannot be validated
    $this->actingAs($admin)
        ->post(route('assets.validate', $draftB))
        ->assertForbidden();
});

test('medical or calibration-required draft asset cannot be validated directly without function test', function () {
    $admin = userWithRole('ADMIN_ASET');
    $medCategory = AssetCategory::query()->firstOrCreate(
        ['code' => 'MEDIS'],
        ['name' => 'Alat Medis', 'inventory_prefix' => 'MED'],
    );
    $medSub = AssetSubcategory::factory()->create([
        'category_id' => $medCategory->id,
        'requires_calibration' => true,
        'calibration_interval_months' => 12,
    ]);
    $medAsset = Asset::factory()->create([
        'subcategory_id' => $medSub->id,
        'requires_calibration' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('assets.show', $medAsset))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('asset.requires_function_test', true)
            ->where('can.validate', false));

    $this->actingAs($admin)
        ->post(route('assets.validate', $medAsset))
        ->assertForbidden();

    expect($medAsset->fresh()->status)->toBe(AssetStatus::TERDAFTAR_DRAFT);
});

test('pj unit only sees assets of their own unit across show, qr url, search, photo, and attachments', function () {
    Storage::fake('local');

    $unitA = Unit::factory()->create(['code' => 'ICU']);
    $unitB = Unit::factory()->create(['code' => 'IGD']);
    $pjA = userWithRole('PENANGGUNG_JAWAB_UNIT');
    $pjA->units()->sync([$unitA->id]);

    $assetA = Asset::factory()->readyToUse()->create([
        'unit_id' => $unitA->id,
        'name' => 'Monitor ICU Spesifik',
        'inventory_code' => 'MED-2026-00101',
    ]);

    $photoPath = UploadedFile::fake()->image('igd.jpg')->store('assets/photos', 'local');
    $assetB = Asset::factory()->readyToUse()->create([
        'unit_id' => $unitB->id,
        'name' => 'Ventilator IGD Rahasia',
        'inventory_code' => 'MED-2026-00202',
        'photo_path' => $photoPath,
    ]);

    $attPath = UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf')->store("assets/{$assetB->id}/attachments", 'local');
    $attachmentB = Attachment::query()->create([
        'attachable_type' => Asset::class,
        'attachable_id' => $assetB->id,
        'category' => AttachmentCategory::MANUAL,
        'path' => $attPath,
        'original_name' => 'manual.pdf',
        'mime' => 'application/pdf',
        'size' => 102400,
        'uploaded_by' => userWithRole('ADMIN_ASET')->id,
    ]);

    $this->actingAs($pjA)->get(route('assets.show', $assetA))->assertOk();
    $this->actingAs($pjA)->get(route('assets.show', $assetB))->assertForbidden();
    $this->actingAs($pjA)->get(route('assets.qr', $assetB->inventory_code))->assertForbidden();
    $this->actingAs($pjA)->get(route('assets.photo', $assetB))->assertForbidden();
    $this->actingAs($pjA)->get(route('attachments.download', $attachmentB))->assertForbidden();

    $this->actingAs($pjA)
        ->getJson(route('assets.search', ['q' => 'Ventilator']))
        ->assertOk()
        ->assertJsonCount(0, 'results');

    $this->actingAs($pjA)
        ->getJson(route('assets.search', ['q' => 'Monitor']))
        ->assertOk()
        ->assertJsonCount(1, 'results');

    $this->actingAs($pjA)
        ->get(route('assets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('assets.data', 1)
            ->where('assets.data.0.id', $assetA->id));
});

test('staf unit does not see acquisition value in list or detail', function () {
    $unit = Unit::factory()->create();
    $staf = userWithRole('STAF_UNIT');
    $staf->units()->sync([$unit->id]);

    $asset = Asset::factory()->readyToUse()->create([
        'unit_id' => $unit->id,
        'acquisition_value' => 75_000_000,
    ]);

    $this->actingAs($staf)
        ->get(route('assets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewValue', false)
            ->where('assets.data.0.acquisition_value', null));

    $this->actingAs($staf)
        ->get(route('assets.show', $asset))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewValue', false)
            ->where('asset.acquisition_value', null)
            ->where('asset.residual_value', null));
});

test('auditor can read assets but is forbidden from creating, updating, validating, or cancelling', function () {
    $auditor = userWithRole('AUDITOR');
    $asset = Asset::factory()->create();

    $this->actingAs($auditor)->get(route('assets.index'))->assertOk();
    $this->actingAs($auditor)->get(route('assets.show', $asset))->assertOk();
    $this->actingAs($auditor)->get(route('assets.create'))->assertForbidden();
    $this->actingAs($auditor)->post(route('assets.store'), validAssetPayload())->assertForbidden();
    $this->actingAs($auditor)->put(route('assets.update', $asset), validAssetPayload(['inventory_code' => $asset->inventory_code]))->assertForbidden();
    $this->actingAs($auditor)->post(route('assets.validate', $asset))->assertForbidden();
    $this->actingAs($auditor)->post(route('assets.cancel', $asset), ['reason' => 'Coba membatalkan draf'])->assertForbidden();
});

test('validation rejects duplicate code, duplicate brand+serial, future date, negative value, invalid warranty range, self parent, and bad attachment mime', function () {
    Storage::fake('local');
    $admin = userWithRole('ADMIN_ASET');

    $existing = Asset::factory()->create([
        'inventory_code' => 'MED-2026-99999',
        'serial_number' => 'DUP-SERIAL-01',
    ]);

    // Duplicate inventory_code, duplicate (brand_id, serial_number), negative value, future date, bad warranty
    $badPayload = validAssetPayload([
        'inventory_code' => 'MED-2026-99999',
        'brand_id' => $existing->brand_id,
        'serial_number' => 'DUP-SERIAL-01',
        'acquisition_value' => -1000,
        'acquisition_date' => now('Asia/Jakarta')->addDay()->toDateString(),
        'warranty_starts_on' => '2026-06-10',
        'warranty_ends_on' => '2026-06-01',
    ]);

    $this->actingAs($admin)
        ->post(route('assets.store'), $badPayload)
        ->assertSessionHasErrors([
            'inventory_code',
            'serial_number' => 'Nomor seri sudah terdaftar untuk merek ini.',
            'acquisition_value',
            'acquisition_date',
            'warranty_ends_on',
        ]);

    // Same serial_number on a DIFFERENT brand is permitted
    $otherBrand = Brand::factory()->create();
    $this->actingAs($admin)
        ->post(route('assets.store'), validAssetPayload([
            'brand_id' => $otherBrand->id,
            'serial_number' => 'DUP-SERIAL-01',
        ]))
        ->assertSessionHasNoErrors();

    // Parent asset cannot reference itself on update
    $this->actingAs($admin)
        ->put(route('assets.update', $existing), validAssetPayload([
            'inventory_code' => $existing->inventory_code,
            'brand_id' => $existing->brand_id,
            'serial_number' => $existing->serial_number,
            'room_id' => $existing->room_id,
            'unit_id' => $existing->unit_id,
            'parent_asset_id' => $existing->id,
        ]))
        ->assertSessionHasErrors('parent_asset_id');

    // Attachment MIME validation & private storage download
    $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');
    $this->actingAs($admin)
        ->post(route('assets.attachments.store', $existing), [
            'category' => AttachmentCategory::MANUAL->value,
            'file' => $badFile,
        ])
        ->assertSessionHasErrors('file');

    $goodPdf = UploadedFile::fake()->create('manual-book.pdf', 200, 'application/pdf');
    $this->actingAs($admin)
        ->post(route('assets.attachments.store', $existing), [
            'category' => AttachmentCategory::MANUAL->value,
            'file' => $goodPdf,
        ])
        ->assertSessionHasNoErrors();

    $attachment = Attachment::query()->where('attachable_id', $existing->id)->firstOrFail();
    Storage::disk('local')->assertExists($attachment->path);

    $this->actingAs($admin)
        ->get(route('attachments.download', $attachment))
        ->assertOk();
});
