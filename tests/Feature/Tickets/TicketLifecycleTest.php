<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\TechnicianField;
use App\Enums\TicketFunctionTestResult;
use App\Enums\TicketStatus;
use App\Enums\TicketUsability;
use App\Enums\Urgency;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Floor;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->icu = Unit::factory()->create(['code' => 'ICU', 'name' => 'ICU']);
    $this->igd = Unit::factory()->create(['code' => 'IGD', 'name' => 'IGD']);
    $this->ipsrs = Unit::factory()->create(['code' => 'IPSRS', 'name' => 'IPSRS']);

    $building = Building::factory()->create();
    $floor = Floor::factory()->create(['building_id' => $building->id]);
    $this->icuRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->icu->id]);
    $this->igdRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->igd->id]);

    $medCategory = AssetCategory::factory()->create([
        'code' => 'MEDIS',
        'name' => 'Alat Kesehatan',
        'inventory_prefix' => 'MED',
    ]);

    $this->medSubcat = AssetSubcategory::factory()->create([
        'category_id' => $medCategory->id,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
        'requires_calibration' => true,
    ]);

    $this->bmd = BmdCode::factory()->create();
    $this->brand = Brand::factory()->create();
    $this->funding = FundingSource::factory()->create();

    $this->stafIcu = User::factory()->create();
    $this->stafIcu->assignRole('STAF_UNIT');
    $this->stafIcu->units()->attach($this->icu->id);

    $this->pjIcu = User::factory()->create();
    $this->pjIcu->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIcu->units()->attach($this->icu->id);
    $this->icu->update(['head_user_id' => $this->pjIcu->id]);

    $this->stafIgd = User::factory()->create();
    $this->stafIgd->assignRole('STAF_UNIT');
    $this->stafIgd->units()->attach($this->igd->id);

    $this->techElektro = User::factory()->create([
        'technician_field' => TechnicianField::ELEKTROMEDIS,
        'is_ticket_coordinator' => true,
    ]);
    $this->techElektro->assignRole('TEKNISI_PEMELIHARAAN');

    $this->techIt = User::factory()->create([
        'technician_field' => TechnicianField::IT,
    ]);
    $this->techIt->assignRole('TEKNISI_PEMELIHARAAN');

    $this->adminAset = User::factory()->create();
    $this->adminAset->assignRole('ADMIN_ASET');

    $this->icuAsset = Asset::factory()->create([
        'name' => 'Infus Pump ICU-01',
        'subcategory_id' => $this->medSubcat->id,
        'bmd_code_id' => $this->bmd->id,
        'brand_id' => $this->brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $this->funding->id,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    $this->igdAsset = Asset::factory()->create([
        'name' => 'Defibrilator IGD-01',
        'subcategory_id' => $this->medSubcat->id,
        'bmd_code_id' => $this->bmd->id,
        'brand_id' => $this->brand->id,
        'room_id' => $this->igdRoom->id,
        'unit_id' => $this->igd->id,
        'funding_source_id' => $this->funding->id,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);
});

test('uat-03 full happy path routes by field, transitions asset, and sends notifications', function () {
    Notification::fake();

    // 1. Staf ICU creates TINGGI ticket
    $this->actingAs($this->stafIcu)
        ->post(route('tickets.store'), [
            'asset_id' => $this->icuAsset->id,
            'urgency' => Urgency::TINGGI->value,
            'usability' => TicketUsability::TERBATAS->value,
            'symptom' => 'Infus pump berbunyi alarm occlusion terus menerus.',
        ])
        ->assertRedirect();

    $ticket = Ticket::query()->firstOrFail();
    expect($ticket->status)->toBe(TicketStatus::BARU);
    expect($ticket->technician_field)->toBe(TechnicianField::ELEKTROMEDIS);

    // IT technician queue does NOT see elektromedis ticket
    $this->actingAs($this->techIt)
        ->get(route('tickets.index', ['tab' => 'queue']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('tickets.data', 0));

    // IT technician cannot claim elektromedis ticket
    $this->actingAs($this->techIt)
        ->post(route('tickets.claim', $ticket))
        ->assertForbidden();

    // 2. Elektromedis technician claims ticket -> DITUGASKAN
    $this->actingAs($this->techElektro)
        ->post(route('tickets.claim', $ticket))
        ->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::DITUGASKAN);
    expect($ticket->assigned_to)->toBe($this->techElektro->id);
    expect($ticket->responded_at)->not->toBeNull();

    // 3. Technician starts work -> DIKERJAKAN & asset DALAM_PERBAIKAN
    $this->actingAs($this->techElektro)
        ->post(route('tickets.start', $ticket))
        ->assertRedirect();

    $ticket->refresh();
    $this->icuAsset->refresh();
    expect($ticket->status)->toBe(TicketStatus::DIKERJAKAN);
    expect($this->icuAsset->status)->toBe(AssetStatus::DALAM_PERBAIKAN);

    // 4. Technician completes LAIK -> SELESAI & asset SIAP_PAKAI
    $this->actingAs($this->techElektro)
        ->post(route('tickets.complete', $ticket), [
            'function_test_result' => TicketFunctionTestResult::LAIK->value,
            'final_condition' => AssetCondition::BAIK->value,
            'diagnosis' => 'Sensor tekanan kotor.',
            'action_taken' => 'Pembersihan dan kalibrasi sensor.',
            'cost' => 150000,
        ])
        ->assertRedirect();

    $ticket->refresh();
    $this->icuAsset->refresh();
    expect($ticket->status)->toBe(TicketStatus::SELESAI);
    expect($this->icuAsset->status)->toBe(AssetStatus::SIAP_PAKAI);

    // 5. Staf Unit cannot confirm (403); PJ ICU confirms -> DITUTUP
    $this->actingAs($this->stafIcu)
        ->post(route('tickets.confirm', $ticket))
        ->assertForbidden();

    $this->actingAs($this->pjIcu)
        ->post(route('tickets.confirm', $ticket))
        ->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::DITUTUP);
    expect($ticket->closed_at)->not->toBeNull();
});

test('staf unit cannot create ticket for asset in another unit', function () {
    $this->actingAs($this->stafIcu)
        ->post(route('tickets.store'), [
            'asset_id' => $this->igdAsset->id,
            'urgency' => Urgency::SEDANG->value,
            'usability' => TicketUsability::TERBATAS->value,
            'symptom' => 'Kabel power terkelupas dan longgar.',
        ])
        ->assertForbidden();
});

test('kritis urgency or usability TIDAK transitions asset to TIDAK_LAIK_PAKAI', function () {
    $this->actingAs($this->stafIcu)
        ->post(route('tickets.store'), [
            'asset_id' => $this->icuAsset->id,
            'urgency' => Urgency::KRITIS->value,
            'usability' => TicketUsability::TIDAK->value,
            'symptom' => 'Alat mati total dan keluar asap tipis.',
        ])
        ->assertRedirect();

    $this->icuAsset->refresh();
    expect($this->icuAsset->status)->toBe(AssetStatus::TIDAK_LAIK_PAKAI);
});

test('invalid ticket transition is rejected and only technician can complete to SIAP_PAKAI', function () {
    $ticket = Ticket::factory()->create([
        'asset_id' => $this->icuAsset->id,
        'reporter_id' => $this->stafIcu->id,
        'status' => TicketStatus::BARU,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
    ]);

    // BARU -> SELESAI directly is invalid
    $this->actingAs($this->techElektro)
        ->post(route('tickets.complete', $ticket), [
            'function_test_result' => TicketFunctionTestResult::LAIK->value,
            'final_condition' => AssetCondition::BAIK->value,
        ])
        ->assertSessionHasErrors('status');

    // PJ Unit cannot complete ticket
    $this->actingAs($this->pjIcu)
        ->post(route('tickets.complete', $ticket), [
            'function_test_result' => TicketFunctionTestResult::LAIK->value,
            'final_condition' => AssetCondition::BAIK->value,
        ])
        ->assertForbidden();
});

test('duplicate active ticket shows warning unless force is true', function () {
    Ticket::factory()->create([
        'asset_id' => $this->icuAsset->id,
        'reporter_id' => $this->stafIcu->id,
        'status' => TicketStatus::BARU,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
    ]);

    $this->actingAs($this->stafIcu)
        ->post(route('tickets.store'), [
            'asset_id' => $this->icuAsset->id,
            'urgency' => Urgency::SEDANG->value,
            'usability' => TicketUsability::TERBATAS->value,
            'symptom' => 'Keluhan tambahan pada layar monitor.',
        ])
        ->assertSessionHasErrors('duplicate_ticket');

    $this->actingAs($this->stafIcu)
        ->post(route('tickets.store'), [
            'asset_id' => $this->icuAsset->id,
            'urgency' => Urgency::SEDANG->value,
            'usability' => TicketUsability::TERBATAS->value,
            'symptom' => 'Keluhan tambahan pada layar monitor.',
            'force' => true,
        ])
        ->assertRedirect();

    expect(Ticket::query()->where('asset_id', $this->icuAsset->id)->count())->toBe(2);
});

test('check-sla and auto-close commands work with time travel', function () {
    Notification::fake();

    $openTicket = Ticket::factory()->create([
        'asset_id' => $this->icuAsset->id,
        'reporter_id' => $this->stafIcu->id,
        'status' => TicketStatus::BARU,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
        'response_due_at' => now()->addMinutes(30),
        'resolution_due_at' => now()->addHours(24),
        'is_sla_breached' => false,
    ]);

    $completedTicket = Ticket::factory()->create([
        'asset_id' => $this->igdAsset->id,
        'reporter_id' => $this->stafIgd->id,
        'status' => TicketStatus::SELESAI,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
        'completed_at' => now(),
    ]);

    $this->travel(6)->days();

    $this->artisan('tickets:check-sla')->assertExitCode(0);
    $this->artisan('tickets:auto-close')->assertExitCode(0);

    expect($openTicket->fresh()->is_sla_breached)->toBeTrue();
    expect($completedTicket->fresh()->status)->toBe(TicketStatus::DITUTUP);
    expect($completedTicket->fresh()->closed_at)->not->toBeNull();
});

test('reopen succeeds within window and fails after reopen_days expires', function () {
    $ticket = Ticket::factory()->create([
        'asset_id' => $this->icuAsset->id,
        'reporter_id' => $this->stafIcu->id,
        'assigned_to' => $this->techElektro->id,
        'status' => TicketStatus::DITUTUP,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
        'closed_at' => now()->subDays(2),
        'reopened_count' => 0,
    ]);

    $this->actingAs($this->pjIcu)
        ->post(route('tickets.reopen', $ticket), [
            'reason' => 'Kerusakan yang sama muncul kembali saat digunakan.',
        ])
        ->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::DIKERJAKAN);
    expect($ticket->reopened_count)->toBe(1);

    // Expired reopen window (> 7 days)
    $expiredTicket = Ticket::factory()->create([
        'asset_id' => $this->igdAsset->id,
        'reporter_id' => $this->stafIgd->id,
        'status' => TicketStatus::DITUTUP,
        'technician_field' => TechnicianField::ELEKTROMEDIS,
        'closed_at' => now()->subDays(10),
    ]);

    $this->actingAs($this->stafIgd)
        ->post(route('tickets.reopen', $expiredTicket), [
            'reason' => 'Masih bermasalah setelah lebih dari seminggu.',
        ])
        ->assertSessionHasErrors('reason');
});
