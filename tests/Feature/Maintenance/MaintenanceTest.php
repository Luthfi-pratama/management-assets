<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\MaintenanceResult;
use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Enums\TechnicianField;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\Attachment;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Floor;
use App\Models\FundingSource;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\AppNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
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

    $medCat = AssetCategory::factory()->create(['code' => 'MEDIS', 'name' => 'Medis', 'inventory_prefix' => 'MED']);
    $this->medSubcat = AssetSubcategory::factory()->create([
        'category_id' => $medCat->id,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
        'pm_interval_months' => 6,
        'requires_calibration' => true,
        'calibration_interval_months' => 12,
    ]);

    $this->bmd = BmdCode::factory()->create();
    $this->brand = Brand::factory()->create();
    $this->funding = FundingSource::factory()->create();

    $this->adminAset = User::factory()->create();
    $this->adminAset->assignRole('ADMIN_ASET');

    $this->teknisi = User::factory()->create(['technician_field' => TechnicianField::ELEKTROMEDIS]);
    $this->teknisi->assignRole('TEKNISI_PEMELIHARAAN');

    $this->pjIcu = User::factory()->create();
    $this->pjIcu->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIcu->units()->attach($this->icu->id);
    $this->icu->update(['head_user_id' => $this->pjIcu->id]);

    $this->pjIgd = User::factory()->create();
    $this->pjIgd->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIgd->units()->attach($this->igd->id);

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('AUDITOR');

    $this->icuAsset = Asset::factory()->create([
        'name' => 'USG ICU-01',
        'subcategory_id' => $this->medSubcat->id,
        'bmd_code_id' => $this->bmd->id,
        'brand_id' => $this->brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $this->funding->id,
        'requires_calibration' => true,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);
});

test('uat-04 schedule calibration, reject duplicate, record with certificate updates next_due_on', function () {
    $dueDate = now('Asia/Jakarta')->addDays(10)->toDateString();

    $this->actingAs($this->adminAset)
        ->post(route('maintenance.schedules.store'), [
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::KALIBRASI->value,
            'interval_months' => 12,
            'next_due_on' => $dueDate,
            'planned_executor' => PlannedExecutor::INSTITUSI_PENGUJI->value,
        ])
        ->assertRedirect();

    $schedule = MaintenanceSchedule::query()->firstOrFail();
    expect($schedule->next_due_on->format('Y-m-d'))->toBe($dueDate);

    // Duplicate active schedule rejected
    $this->actingAs($this->adminAset)
        ->post(route('maintenance.schedules.store'), [
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::KALIBRASI->value,
            'interval_months' => 12,
            'next_due_on' => $dueDate,
            'planned_executor' => PlannedExecutor::INSTITUSI_PENGUJI->value,
        ])
        ->assertSessionHasErrors('type');

    // Calibration without certificate fails validation
    $performedOn = now('Asia/Jakarta')->subDay()->toDateString();
    $this->actingAs($this->teknisi)
        ->post(route('maintenance.records.store'), [
            'schedule_id' => $schedule->id,
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::KALIBRASI->value,
            'performed_on' => $performedOn,
            'executor_type' => PlannedExecutor::INSTITUSI_PENGUJI->value,
            'executor_name' => 'BPFK Jakarta',
            'result' => MaintenanceResult::LULUS->value,
            'certificate_number' => 'CERT-001',
        ])
        ->assertSessionHasErrors('certificate');

    // Calibration with certificate & valid_until updates next_due_on
    $validUntil = now('Asia/Jakarta')->addYear()->toDateString();
    $this->actingAs($this->teknisi)
        ->post(route('maintenance.records.store'), [
            'schedule_id' => $schedule->id,
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::KALIBRASI->value,
            'performed_on' => $performedOn,
            'executor_type' => PlannedExecutor::INSTITUSI_PENGUJI->value,
            'executor_name' => 'BPFK Jakarta',
            'result' => MaintenanceResult::LULUS->value,
            'certificate_number' => 'CERT-001',
            'certificate_valid_until' => $validUntil,
            'certificate' => UploadedFile::fake()->create('sertifikat.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($schedule->fresh()->next_due_on->format('Y-m-d'))->toBe($validUntil);

    $record = MaintenanceRecord::query()->firstOrFail();
    $attachment = Attachment::query()->where('attachable_id', $record->id)->firstOrFail();
    expect($attachment->category)->toBe(AttachmentCategory::SERTIFIKAT);

    // PJ of another unit gets 403 when downloading certificate
    $this->actingAs($this->pjIgd)
        ->get(route('maintenance.certificates.download', [$record->id, $attachment->id]))
        ->assertForbidden();

    // PJ of asset's unit can download certificate
    $this->actingAs($this->pjIcu)
        ->get(route('maintenance.certificates.download', [$record->id, $attachment->id]))
        ->assertOk();
});

test('manual next_due_on override requires reason', function () {
    $performedOn = now('Asia/Jakarta')->subDay()->toDateString();
    $manualDue = now('Asia/Jakarta')->addMonths(3)->toDateString();

    $this->actingAs($this->teknisi)
        ->post(route('maintenance.records.store'), [
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::PM->value,
            'performed_on' => $performedOn,
            'executor_type' => PlannedExecutor::INTERNAL->value,
            'executor_name' => 'Teknisi Elektromedis',
            'result' => MaintenanceResult::LULUS->value,
            'next_due_on' => $manualDue,
        ])
        ->assertSessionHasErrors('next_due_override_reason');

    $this->actingAs($this->teknisi)
        ->post(route('maintenance.records.store'), [
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::PM->value,
            'performed_on' => $performedOn,
            'executor_type' => PlannedExecutor::INTERNAL->value,
            'executor_name' => 'Teknisi Elektromedis',
            'result' => MaintenanceResult::LULUS->value,
            'next_due_on' => $manualDue,
            'next_due_override_reason' => 'Jadwal disesuaikan dengan kontrak vendor.',
        ])
        ->assertRedirect();
});

test('check-due sends idempotent warnings and marks overdue required calibration as TIDAK_LAIK_PAKAI', function () {
    Notification::fake();

    $today = now('Asia/Jakarta')->startOfDay();

    // Overdue required calibration
    $overdueCal = MaintenanceSchedule::factory()->create([
        'asset_id' => $this->icuAsset->id,
        'type' => MaintenanceType::KALIBRASI,
        'next_due_on' => $today->copy()->subDays(2)->toDateString(),
    ]);

    // H-7 PM on non-calibration asset
    $nonCalAsset = Asset::factory()->create([
        'name' => 'AC ICU',
        'subcategory_id' => $this->medSubcat->id,
        'bmd_code_id' => $this->bmd->id,
        'brand_id' => $this->brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $this->funding->id,
        'requires_calibration' => false,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    $overduePm = MaintenanceSchedule::factory()->create([
        'asset_id' => $nonCalAsset->id,
        'type' => MaintenanceType::PM,
        'next_due_on' => $today->copy()->subDay()->toDateString(),
    ]);

    $this->artisan('maintenance:check-due')->assertExitCode(0);

    expect($this->icuAsset->fresh()->status)->toBe(AssetStatus::TIDAK_LAIK_PAKAI);
    expect($nonCalAsset->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);
    expect($overdueCal->fresh()->last_notified_on->format('Y-m-d'))->toBe($today->toDateString());
    expect($overduePm->fresh()->last_notified_on->format('Y-m-d'))->toBe($today->toDateString());

    Notification::assertSentTo($this->teknisi, AppNotification::class);

    // Running again same day does not send duplicate notifications
    Notification::fake();
    $this->artisan('maintenance:check-due')->assertExitCode(0);
    Notification::assertNothingSent();
});

test('TIDAK_LULUS creates corrective ticket automatically and marks asset TIDAK_LAIK_PAKAI', function () {
    $this->actingAs($this->teknisi)
        ->post(route('maintenance.records.store'), [
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::PM->value,
            'performed_on' => now('Asia/Jakarta')->toDateString(),
            'executor_type' => PlannedExecutor::INTERNAL->value,
            'executor_name' => 'Teknisi Elektromedis',
            'result' => MaintenanceResult::TIDAK_LULUS->value,
            'notes' => 'Tegangan output tidak stabil.',
        ])
        ->assertRedirect();

    $record = MaintenanceRecord::query()->firstOrFail();
    expect($record->generated_ticket_id)->not->toBeNull();
    expect($this->icuAsset->fresh()->status)->toBe(AssetStatus::TIDAK_LAIK_PAKAI);
    expect(Ticket::query()->find($record->generated_ticket_id))->not->toBeNull();
});

test('permissions enforce who can schedule and record maintenance', function () {
    // PJ Unit & Auditor cannot schedule or record
    $this->actingAs($this->pjIcu)
        ->post(route('maintenance.schedules.store'), [
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::PM->value,
            'interval_months' => 6,
            'next_due_on' => now()->addMonth()->toDateString(),
            'planned_executor' => PlannedExecutor::INTERNAL->value,
        ])
        ->assertForbidden();

    $this->actingAs($this->auditor)
        ->get(route('maintenance.schedules.create'))
        ->assertForbidden();

    // Admin Aset can schedule, cannot record
    $this->actingAs($this->adminAset)
        ->get(route('maintenance.schedules.create'))
        ->assertOk();

    $this->actingAs($this->adminAset)
        ->post(route('maintenance.records.store'), [
            'asset_id' => $this->icuAsset->id,
            'type' => MaintenanceType::PM->value,
            'performed_on' => now()->toDateString(),
            'executor_type' => PlannedExecutor::INTERNAL->value,
            'executor_name' => 'Admin',
            'result' => MaintenanceResult::LULUS->value,
        ])
        ->assertForbidden();
});
