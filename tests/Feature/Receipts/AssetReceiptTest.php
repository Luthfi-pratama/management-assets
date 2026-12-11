<?php

use App\Enums\AssetReceiptStatus;
use App\Enums\AssetStatus;
use App\Enums\FunctionTestResult;
use App\Enums\MaintenanceType;
use App\Enums\TechnicianField;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use App\Models\AssetStatusHistory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\MaintenanceSchedule;
use App\Models\PmChecklistTemplate;
use App\Models\Room;
use App\Models\Unit;
use App\Models\Vendor;
use App\Services\MaintenanceScheduler;
use App\Services\NumberGenerator;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function receiptSetup(): array
{
    $medCat = AssetCategory::query()->firstOrCreate(
        ['code' => 'MEDIS'],
        ['name' => 'Alat Medis', 'inventory_prefix' => 'MED'],
    );
    $nonMedCat = AssetCategory::query()->firstOrCreate(
        ['code' => 'NON_MEDIS'],
        ['name' => 'Non-Medis', 'inventory_prefix' => 'NMD'],
    );

    $medSub = AssetSubcategory::factory()->create([
        'category_id' => $medCat->id,
        'code' => 'PATIENT-MONITOR',
        'name' => 'Patient Monitor',
        'pm_interval_months' => 6,
        'requires_calibration' => true,
        'calibration_interval_months' => 12,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
    ]);

    PmChecklistTemplate::factory()->create([
        'subcategory_id' => $medSub->id,
        'name' => 'Checklist PM Monitor',
        'is_active' => true,
    ]);

    $pcSub = AssetSubcategory::factory()->create([
        'category_id' => $nonMedCat->id,
        'code' => 'PC',
        'name' => 'Komputer (PC)',
        'pm_interval_months' => 3,
        'requires_calibration' => false,
        'calibration_interval_months' => null,
        'technician_field' => TechnicianField::IT,
    ]);

    $icu = Unit::factory()->create(['code' => 'ICU', 'name' => 'ICU']);
    $igd = Unit::factory()->create(['code' => 'IGD', 'name' => 'IGD']);
    $roomIcu = Room::factory()->create(['unit_id' => $icu->id]);
    $roomIgd = Room::factory()->create(['unit_id' => $igd->id]);

    $pjIcu = userWithRole('PENANGGUNG_JAWAB_UNIT');
    $pjIcu->units()->sync([$icu->id]);
    $icu->update(['head_user_id' => $pjIcu->id]);

    $pjIgd = userWithRole('PENANGGUNG_JAWAB_UNIT');
    $pjIgd->units()->sync([$igd->id]);
    $igd->update(['head_user_id' => $pjIgd->id]);

    $techMed = userWithRole('TEKNISI_PEMELIHARAAN', ['technician_field' => TechnicianField::ELEKTROMEDIS]);
    $admin = userWithRole('ADMIN_ASET');

    return compact('medSub', 'pcSub', 'icu', 'igd', 'roomIcu', 'roomIgd', 'pjIcu', 'pjIgd', 'techMed', 'admin');
}

test('happy path medical and mixed asset receipt creates SIAP_PAKAI assets with initial schedules and notifications', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta'));

    $ctx = receiptSetup();
    $vendor = Vendor::factory()->create();
    $funding = FundingSource::factory()->create();
    $bmd = BmdCode::factory()->create();
    $brand = Brand::factory()->create();

    $draftMonitor = Asset::factory()->create([
        'name' => 'Patient Monitor Bed 1',
        'subcategory_id' => $ctx['medSub']->id,
        'room_id' => $ctx['roomIcu']->id,
        'unit_id' => $ctx['icu']->id,
        'requires_calibration' => true,
    ]);

    $bastFile = UploadedFile::fake()->create('bast-icu.pdf', 150, 'application/pdf');

    // Create receipt with 1 existing draft monitor + 1 inline new PC
    $this->actingAs($ctx['admin'])
        ->post(route('receipts.store'), [
            'bast_number' => 'BAST/010/RSUD/2026',
            'received_on' => '2026-12-08',
            'vendor_id' => $vendor->id,
            'funding_source_id' => $funding->id,
            'contract_number' => 'SPK/010/2026',
            'bast_file' => $bastFile,
            'existing_asset_ids' => [$draftMonitor->id],
            'new_assets' => [
                [
                    'name' => 'PC Nurse Station ICU',
                    'subcategory_id' => $ctx['pcSub']->id,
                    'bmd_code_id' => $bmd->id,
                    'brand_id' => $brand->id,
                    'model' => 'ThinkCentre M70q',
                    'serial_number' => 'PC-ICU-001',
                    'room_id' => $ctx['roomIcu']->id,
                    'unit_id' => $ctx['icu']->id,
                    'acquisition_value' => 11_000_000,
                ],
            ],
        ])
        ->assertRedirect();

    $receipt = AssetReceipt::query()->with('items.asset', 'attachments')->firstOrFail();
    $pcAsset = Asset::query()->where('serial_number', 'PC-ICU-001')->firstOrFail();

    expect($receipt->number)->toBe('PNR/2026/12/0001')
        ->and($receipt->status)->toBe(AssetReceiptStatus::DRAF)
        ->and($receipt->attachments)->toHaveCount(1)
        ->and($receipt->items)->toHaveCount(2);

    // Submit receipt -> transitions to MENUNGGU_UJI_FUNGSI and notifies ELEKTROMEDIS technician
    $this->actingAs($ctx['admin'])
        ->post(route('receipts.submit', $receipt))
        ->assertSessionHasNoErrors();

    expect($receipt->fresh()->status)->toBe(AssetReceiptStatus::MENUNGGU_UJI_FUNGSI)
        ->and($ctx['techMed']->fresh()->unreadNotifications()->count())->toBe(1);

    $monitorItem = $receipt->items->firstWhere('asset_id', $draftMonitor->id);
    $pcItem = $receipt->items->firstWhere('asset_id', $pcAsset->id);

    expect($monitorItem->requires_function_test)->toBeTrue()
        ->and($pcItem->requires_function_test)->toBeFalse();

    // Technician records LULUS with certificate attachment
    $certFile = UploadedFile::fake()->create('uji-fungsi.pdf', 120, 'application/pdf');
    $this->actingAs($ctx['techMed'])
        ->post(route('receipts.items.function-test', [$receipt, $monitorItem]), [
            'function_test_result' => FunctionTestResult::LULUS->value,
            'function_test_notes' => 'Semua parameter akurat.',
            'attachment' => $certFile,
        ])
        ->assertSessionHasNoErrors();

    // Receipt advances to MENUNGGU_KONFIRMASI_UNIT and notifies PJ ICU
    expect($receipt->fresh()->status)->toBe(AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT)
        ->and($monitorItem->fresh()->attachments)->toHaveCount(1)
        ->and($ctx['pjIcu']->fresh()->unreadNotifications()->count())->toBe(1);

    // PJ ICU confirms both items
    $this->actingAs($ctx['pjIcu'])
        ->post(route('receipts.items.confirm', [$receipt, $monitorItem]))
        ->assertSessionHasNoErrors();

    $this->actingAs($ctx['pjIcu'])
        ->post(route('receipts.items.confirm', [$receipt, $pcItem]))
        ->assertSessionHasNoErrors();

    expect($receipt->fresh()->status)->toBe(AssetReceiptStatus::SELESAI)
        ->and($draftMonitor->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI)
        ->and($pcAsset->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);

    // Status history points to receipt item as source
    $history = AssetStatusHistory::query()
        ->where('asset_id', $draftMonitor->id)
        ->where('to_status', AssetStatus::SIAP_PAKAI)
        ->firstOrFail();
    expect($history->source_id)->toBe($monitorItem->id)
        ->and($history->source_type)->toBe($monitorItem->getMorphClass());

    // Initial schedules: Monitor gets PM (6 months) + KALIBRASI (12 months); PC gets PM (3 months) only
    $monitorSchedules = MaintenanceSchedule::query()->where('asset_id', $draftMonitor->id)->get()->keyBy(fn ($s) => $s->type->value);
    $pcSchedules = MaintenanceSchedule::query()->where('asset_id', $pcAsset->id)->get()->keyBy(fn ($s) => $s->type->value);

    expect($monitorSchedules)->toHaveCount(2)
        ->and($monitorSchedules['PM']->next_due_on->toDateString())->toBe('2027-06-08')
        ->and($monitorSchedules['PM']->checklist_template_id)->not->toBeNull()
        ->and($monitorSchedules['KALIBRASI']->next_due_on->toDateString())->toBe('2027-12-08')
        ->and($pcSchedules)->toHaveCount(1)
        ->and($pcSchedules['PM']->next_due_on->toDateString())->toBe('2027-03-08');

    Carbon::setTestNow();
});

test('non-medical receipt skips function test directly to waiting unit confirmation', function () {
    $ctx = receiptSetup();
    $pcAsset = Asset::factory()->create([
        'subcategory_id' => $ctx['pcSub']->id,
        'room_id' => $ctx['roomIcu']->id,
        'unit_id' => $ctx['icu']->id,
        'requires_calibration' => false,
    ]);

    $receipt = AssetReceipt::factory()->create(['created_by' => $ctx['admin']->id]);
    $item = $receipt->items()->create([
        'asset_id' => $pcAsset->id,
        'requires_function_test' => false,
    ]);

    $this->actingAs($ctx['admin'])
        ->post(route('receipts.submit', $receipt))
        ->assertSessionHasNoErrors();

    expect($receipt->fresh()->status)->toBe(AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT)
        ->and($ctx['pjIcu']->fresh()->unreadNotifications()->count())->toBe(1);

    $this->actingAs($ctx['pjIcu'])
        ->post(route('receipts.items.confirm', [$receipt, $item]))
        ->assertSessionHasNoErrors();

    expect($receipt->fresh()->status)->toBe(AssetReceiptStatus::SELESAI)
        ->and($pcAsset->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);
});

test('non-technician cannot record function test and other unit pj cannot confirm item', function () {
    $ctx = receiptSetup();
    $monitor = Asset::factory()->create([
        'subcategory_id' => $ctx['medSub']->id,
        'room_id' => $ctx['roomIcu']->id,
        'unit_id' => $ctx['icu']->id,
        'requires_calibration' => true,
    ]);

    $receipt = AssetReceipt::factory()->create([
        'status' => AssetReceiptStatus::MENUNGGU_UJI_FUNGSI,
        'created_by' => $ctx['admin']->id,
    ]);
    $item = $receipt->items()->create([
        'asset_id' => $monitor->id,
        'requires_function_test' => true,
    ]);

    // Non-technicians rejected (403)
    $this->actingAs($ctx['admin'])
        ->post(route('receipts.items.function-test', [$receipt, $item]), [
            'function_test_result' => FunctionTestResult::LULUS->value,
        ])
        ->assertForbidden();

    $this->actingAs($ctx['pjIcu'])
        ->post(route('receipts.items.function-test', [$receipt, $item]), [
            'function_test_result' => FunctionTestResult::LULUS->value,
        ])
        ->assertForbidden();

    // Pass function test by technician
    $this->actingAs($ctx['techMed'])
        ->post(route('receipts.items.function-test', [$receipt, $item]), [
            'function_test_result' => FunctionTestResult::LULUS->value,
        ])
        ->assertSessionHasNoErrors();

    // PJ IGD (other unit) and Admin Aset cannot confirm ICU item (403)
    $this->actingAs($ctx['pjIgd'])
        ->post(route('receipts.items.confirm', [$receipt, $item]))
        ->assertForbidden();

    $this->actingAs($ctx['admin'])
        ->post(route('receipts.items.confirm', [$receipt, $item]))
        ->assertForbidden();
});

test('failed function test item cannot be confirmed and notifies admin aset', function () {
    $ctx = receiptSetup();
    $monitor = Asset::factory()->create([
        'subcategory_id' => $ctx['medSub']->id,
        'room_id' => $ctx['roomIcu']->id,
        'unit_id' => $ctx['icu']->id,
        'requires_calibration' => true,
    ]);

    $receipt = AssetReceipt::factory()->create([
        'status' => AssetReceiptStatus::MENUNGGU_UJI_FUNGSI,
        'created_by' => $ctx['admin']->id,
    ]);
    $item = $receipt->items()->create([
        'asset_id' => $monitor->id,
        'requires_function_test' => true,
    ]);

    // Notes required when TIDAK_LULUS
    $this->actingAs($ctx['techMed'])
        ->post(route('receipts.items.function-test', [$receipt, $item]), [
            'function_test_result' => FunctionTestResult::TIDAK_LULUS->value,
            'function_test_notes' => '',
        ])
        ->assertSessionHasErrors('function_test_notes');

    $this->actingAs($ctx['techMed'])
        ->post(route('receipts.items.function-test', [$receipt, $item]), [
            'function_test_result' => FunctionTestResult::TIDAK_LULUS->value,
            'function_test_notes' => 'Layar tidak menyala, diretur ke vendor untuk penggantian unit.',
        ])
        ->assertSessionHasNoErrors();

    expect($receipt->fresh()->status)->toBe(AssetReceiptStatus::MENUNGGU_UJI_FUNGSI)
        ->and($monitor->fresh()->status)->toBe(AssetStatus::TERDAFTAR_DRAFT)
        ->and($ctx['admin']->fresh()->unreadNotifications()->count())->toBe(1);

    // PJ ICU trying to confirm TIDAK_LULUS item is rejected
    $this->actingAs($ctx['pjIcu'])
        ->post(route('receipts.items.confirm', [$receipt, $item]))
        ->assertSessionHasErrors('item');

    expect($monitor->fresh()->status)->toBe(AssetStatus::TERDAFTAR_DRAFT);
});

test('pj unit only views receipts containing assets from their unit', function () {
    $ctx = receiptSetup();
    $assetIgd = Asset::factory()->create([
        'subcategory_id' => $ctx['pcSub']->id,
        'room_id' => $ctx['roomIgd']->id,
        'unit_id' => $ctx['igd']->id,
    ]);

    $receiptIgd = AssetReceipt::factory()->create([
        'status' => AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT,
        'created_by' => $ctx['admin']->id,
    ]);
    $receiptIgd->items()->create([
        'asset_id' => $assetIgd->id,
        'requires_function_test' => false,
    ]);

    $this->actingAs($ctx['pjIcu'])->get(route('receipts.show', $receiptIgd))->assertForbidden();
    $this->actingAs($ctx['pjIgd'])->get(route('receipts.show', $receiptIgd))->assertOk();

    $this->actingAs($ctx['pjIcu'])
        ->get(route('receipts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('receipts.data', 0));
});

test('number generator resets per month and maintenance scheduler creates idempotent schedules', function () {
    $generator = app(NumberGenerator::class);
    $dec = Carbon::create(2026, 12, 8, 9, 0, 0, 'Asia/Jakarta');
    $jan = Carbon::create(2027, 1, 5, 9, 0, 0, 'Asia/Jakarta');

    $n1 = $generator->generate('PNR', 'asset_receipts', 'number', $dec);
    AssetReceipt::factory()->create(['number' => $n1]);
    $n2 = $generator->generate('PNR', 'asset_receipts', 'number', $dec);
    $nJan = $generator->generate('PNR', 'asset_receipts', 'number', $jan);

    expect($n1)->toBe('PNR/2026/12/0001')
        ->and($n2)->toBe('PNR/2026/12/0002')
        ->and($nJan)->toBe('PNR/2027/01/0001');

    $ctx = receiptSetup();
    $asset = Asset::factory()->readyToUse()->create([
        'subcategory_id' => $ctx['medSub']->id,
        'requires_calibration' => true,
    ]);

    $scheduler = app(MaintenanceScheduler::class);
    $scheduler->createInitialSchedules($asset, $dec);
    $scheduler->createInitialSchedules($asset, $dec);

    expect(MaintenanceSchedule::where('asset_id', $asset->id)->count())->toBe(2)
        ->and(MaintenanceSchedule::where('asset_id', $asset->id)->where('type', MaintenanceType::PM)->value('interval_months'))->toBe(6)
        ->and(MaintenanceSchedule::where('asset_id', $asset->id)->where('type', MaintenanceType::KALIBRASI)->value('interval_months'))->toBe(12);
});

test('draft receipt can be updated and attachments obey unit access scope', function () {
    Storage::fake('local');
    $ctx = receiptSetup();
    $assetIcu = Asset::factory()->create([
        'subcategory_id' => $ctx['pcSub']->id,
        'room_id' => $ctx['roomIcu']->id,
        'unit_id' => $ctx['icu']->id,
    ]);
    $assetSecond = Asset::factory()->create([
        'subcategory_id' => $ctx['pcSub']->id,
        'room_id' => $ctx['roomIcu']->id,
        'unit_id' => $ctx['icu']->id,
    ]);

    $receipt = AssetReceipt::factory()->create(['created_by' => $ctx['admin']->id]);
    $receipt->items()->create(['asset_id' => $assetIcu->id, 'requires_function_test' => false]);

    $this->actingAs($ctx['admin'])
        ->put(route('receipts.update', $receipt), [
            'bast_number' => 'BAST/REV/001',
            'received_on' => now('Asia/Jakarta')->toDateString(),
            'vendor_id' => $receipt->vendor_id,
            'funding_source_id' => $receipt->funding_source_id,
            'existing_asset_ids' => [$assetSecond->id],
        ])
        ->assertRedirect(route('receipts.show', $receipt));

    expect($receipt->fresh()->bast_number)->toBe('BAST/REV/001')
        ->and($receipt->items()->pluck('asset_id')->all())->toBe([$assetSecond->id]);

    $bastFile = UploadedFile::fake()->create('bast-signed.pdf', 100, 'application/pdf');
    $this->actingAs($ctx['admin'])
        ->post(route('receipts.bast', $receipt), ['file' => $bastFile])
        ->assertSessionHasNoErrors();

    $attachment = $receipt->attachments()->firstOrFail();
    $this->actingAs($ctx['pjIcu'])->get(route('attachments.download', $attachment))->assertOk();
    $this->actingAs($ctx['pjIgd'])->get(route('attachments.download', $attachment))->assertForbidden();

    // After submission, edit is forbidden
    $this->actingAs($ctx['admin'])->post(route('receipts.submit', $receipt))->assertSessionHasNoErrors();
    $this->actingAs($ctx['admin'])->get(route('receipts.edit', $receipt))->assertForbidden();
});

test('receipt validation errors use capitalized indonesian attribute labels', function () {
    $ctx = receiptSetup();

    $this->actingAs($ctx['admin'])
        ->post(route('receipts.store'), [])
        ->assertSessionHasErrors([
            'bast_number' => 'Nomor BAST wajib diisi.',
            'received_on' => 'Tanggal diterima wajib diisi.',
            'vendor_id' => 'Vendor wajib diisi.',
            'funding_source_id' => 'Sumber dana wajib diisi.',
            'items' => 'Tambahkan minimal satu aset ke dalam dokumen penerimaan.',
        ]);
});

/**
 * Builds a submitted receipt with one ICU monitor and one IGD PC (review 03-01 fixture).
 *
 * @return array{receipt: AssetReceipt, icuItem: AssetReceiptItem, igdItem: AssetReceiptItem, icuAsset: Asset, igdAsset: Asset}
 */
function mixedUnitReceipt(array $ctx, AssetReceiptStatus $status = AssetReceiptStatus::MENUNGGU_UJI_FUNGSI): array
{
    $icuAsset = Asset::factory()->create([
        'name' => 'Monitor ICU',
        'subcategory_id' => $ctx['medSub']->id,
        'room_id' => $ctx['roomIcu']->id,
        'unit_id' => $ctx['icu']->id,
        'requires_calibration' => true,
    ]);
    $igdAsset = Asset::factory()->create([
        'name' => 'PC Triase IGD',
        'serial_number' => 'SN-IGD-RAHASIA',
        'subcategory_id' => $ctx['pcSub']->id,
        'room_id' => $ctx['roomIgd']->id,
        'unit_id' => $ctx['igd']->id,
    ]);

    $receipt = AssetReceipt::factory()->create(['status' => $status, 'created_by' => $ctx['admin']->id]);
    $icuItem = $receipt->items()->create(['asset_id' => $icuAsset->id, 'requires_function_test' => true]);
    $igdItem = $receipt->items()->create(['asset_id' => $igdAsset->id, 'requires_function_test' => false]);

    return compact('receipt', 'icuItem', 'igdItem', 'icuAsset', 'igdAsset');
}

test('pj unit sees only their own unit items and counts in a mixed-unit receipt', function () {
    $ctx = receiptSetup();
    $mixed = mixedUnitReceipt($ctx);

    $this->actingAs($ctx['pjIcu'])
        ->get(route('receipts.show', $mixed['receipt']))
        ->assertOk()
        ->assertDontSee('SN-IGD-RAHASIA')
        ->assertInertia(fn (Assert $page) => $page
            ->has('receipt.items', 1)
            ->where('receipt.items.0.asset_id', $mixed['icuAsset']->id));

    $this->actingAs($ctx['pjIcu'])
        ->get(route('receipts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('receipts.data.0.items_count', 1)
            ->where('receipts.data.0.function_test_items_count', 1));

    $this->actingAs($ctx['admin'])
        ->get(route('receipts.show', $mixed['receipt']))
        ->assertInertia(fn (Assert $page) => $page->has('receipt.items', 2));
});

test('function test is limited to technicians of the asset subcategory field', function () {
    $ctx = receiptSetup();
    $mixed = mixedUnitReceipt($ctx);
    $techIt = userWithRole('TEKNISI_PEMELIHARAAN', [
        'technician_field' => TechnicianField::IT,
        'is_ticket_coordinator' => true,
    ]);

    $this->actingAs($techIt)
        ->post(route('receipts.items.function-test', [$mixed['receipt'], $mixed['icuItem']]), [
            'function_test_result' => FunctionTestResult::LULUS->value,
        ])
        ->assertForbidden();

    $this->actingAs($techIt)
        ->get(route('receipts.show', $mixed['receipt']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('receipt.items.0.can_function_test', false));

    expect($mixed['icuItem']->fresh()->function_test_result)->toBeNull();

    $this->actingAs($ctx['techMed'])
        ->post(route('receipts.items.function-test', [$mixed['receipt'], $mixed['icuItem']]), [
            'function_test_result' => FunctionTestResult::LULUS->value,
        ])
        ->assertSessionHasNoErrors();

    expect($mixed['icuItem']->fresh()->function_test_result)->toBe(FunctionTestResult::LULUS);
});

test('admin aset returns a failed item to the vendor so the receipt can be completed', function () {
    $ctx = receiptSetup();
    $mixed = mixedUnitReceipt($ctx);

    $this->actingAs($ctx['techMed'])
        ->post(route('receipts.items.function-test', [$mixed['receipt'], $mixed['icuItem']]), [
            'function_test_result' => FunctionTestResult::TIDAK_LULUS->value,
            'function_test_notes' => 'Layar tidak menyala.',
        ])
        ->assertSessionHasNoErrors();

    // Only failed items can be returned and only by Admin Aset.
    $this->actingAs($ctx['admin'])
        ->post(route('receipts.items.return', [$mixed['receipt'], $mixed['igdItem']]), [
            'reason' => 'Percobaan retur item yang tidak gagal.',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['pjIcu'])
        ->post(route('receipts.items.return', [$mixed['receipt'], $mixed['icuItem']]), [
            'reason' => 'Layar tidak menyala, minta unit pengganti.',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['admin'])
        ->post(route('receipts.items.return', [$mixed['receipt'], $mixed['icuItem']]), ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Alasan retur wajib diisi.']);

    $this->actingAs($ctx['admin'])
        ->post(route('receipts.items.return', [$mixed['receipt'], $mixed['icuItem']]), [
            'reason' => 'Layar tidak menyala, minta unit pengganti.',
        ])
        ->assertSessionHasNoErrors();

    $icuItem = $mixed['icuItem']->fresh();
    expect($icuItem->returned_at)->not->toBeNull()
        ->and($icuItem->returned_by)->toBe($ctx['admin']->id)
        ->and($mixed['icuAsset']->fresh()->isCancelled())->toBeTrue()
        ->and($mixed['icuAsset']->fresh()->status)->toBe(AssetStatus::TERDAFTAR_DRAFT)
        ->and($mixed['receipt']->fresh()->status)->toBe(AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT)
        ->and($ctx['pjIgd']->fresh()->unreadNotifications()->count())->toBe(1);

    // A returned item cannot be returned or tested again.
    $this->actingAs($ctx['admin'])
        ->post(route('receipts.items.return', [$mixed['receipt'], $mixed['icuItem']]), [
            'reason' => 'Retur kedua kalinya untuk item yang sama.',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['pjIgd'])
        ->post(route('receipts.items.confirm', [$mixed['receipt'], $mixed['igdItem']]))
        ->assertSessionHasNoErrors();

    expect($mixed['receipt']->fresh()->status)->toBe(AssetReceiptStatus::SELESAI)
        ->and($mixed['igdAsset']->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI)
        ->and(MaintenanceSchedule::query()->where('asset_id', $mixed['icuAsset']->id)->exists())->toBeFalse();
});

test('forbidden page shows the authorization message in indonesian', function () {
    $ctx = receiptSetup();
    $assetIgd = Asset::factory()->create([
        'subcategory_id' => $ctx['pcSub']->id,
        'room_id' => $ctx['roomIgd']->id,
        'unit_id' => $ctx['igd']->id,
    ]);
    $receipt = AssetReceipt::factory()->create(['created_by' => $ctx['admin']->id]);
    $receipt->items()->create(['asset_id' => $assetIgd->id]);

    $this->actingAs($ctx['pjIcu'])
        ->get(route('receipts.show', $receipt))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Errors/403')
            ->where('message', 'Anda tidak berwenang melakukan tindakan ini.'));
});
