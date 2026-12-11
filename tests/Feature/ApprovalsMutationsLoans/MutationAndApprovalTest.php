<?php

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStep;
use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\MutationStatus;
use App\Enums\TechnicianField;
use App\Models\Approval;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLocationHistory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Delegation;
use App\Models\Floor;
use App\Models\FundingSource;
use App\Models\Mutation;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\AppNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->icu = Unit::factory()->create(['code' => 'ICU', 'name' => 'ICU']);
    $this->igd = Unit::factory()->create(['code' => 'IGD', 'name' => 'IGD']);
    $building = Building::factory()->create();
    $floor = Floor::factory()->create(['building_id' => $building->id]);
    $this->icuRoom1 = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->icu->id, 'name' => 'ICU Bed 1']);
    $this->icuRoom2 = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->icu->id, 'name' => 'ICU Bed 2']);
    $this->igdRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->igd->id, 'name' => 'IGD Resusitasi']);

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
    $this->icu->update(['head_user_id' => $this->pjIcu->id]);

    $this->pjIgd = User::factory()->create();
    $this->pjIgd->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIgd->units()->attach($this->igd->id);
    $this->igd->update(['head_user_id' => $this->pjIgd->id]);

    $this->pejabat = User::factory()->create();
    $this->pejabat->assignRole('PEJABAT_PERSETUJUAN');

    $this->manajemen = User::factory()->create();
    $this->manajemen->assignRole('MANAJEMEN');

    $this->delegateUser = User::factory()->create();
    $this->delegateUser->assignRole('PEJABAT_PERSETUJUAN');

    $this->cheapAsset = Asset::factory()->create([
        'name' => 'Infus Pump ICU',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom1->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'acquisition_value' => 25_000_000,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    $this->expensiveAsset = Asset::factory()->create([
        'name' => 'Ventilator ICU',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom1->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'acquisition_value' => 250_000_000,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    AssetLocationHistory::query()->create([
        'asset_id' => $this->cheapAsset->id,
        'room_id' => $this->icuRoom1->id,
        'unit_id' => $this->icu->id,
        'started_at' => now()->subDays(10),
    ]);
});

test('same-unit mutation skips approval and updates room on receive', function () {
    $this->actingAs($this->pjIcu)
        ->post(route('mutations.store'), [
            'asset_id' => $this->cheapAsset->id,
            'to_room_id' => $this->icuRoom2->id,
            'reason' => 'Penataan ulang ruang perawatan ICU.',
        ])
        ->assertRedirect();

    $mutation = Mutation::query()->firstOrFail();
    expect($mutation->is_cross_unit)->toBeFalse();

    $this->actingAs($this->admin)
        ->post(route('mutations.process', $mutation))
        ->assertRedirect();

    $mutation->refresh();
    expect($mutation->status)->toBe(MutationStatus::DISETUJUI);
    expect($mutation->approvals()->count())->toBe(0);
    expect($this->cheapAsset->fresh()->status)->toBe(AssetStatus::DALAM_MUTASI);

    $this->actingAs($this->pjIcu)
        ->post(route('mutations.receive', $mutation))
        ->assertRedirect();

    $this->cheapAsset->refresh();
    expect($this->cheapAsset->status)->toBe(AssetStatus::SIAP_PAKAI);
    expect($this->cheapAsset->room_id)->toBe($this->icuRoom2->id);
});

test('cross-unit mutation >= threshold creates sequential PEJABAT and MANAJEMEN steps, and generates PDF', function () {
    $this->actingAs($this->pjIcu)
        ->post(route('mutations.store'), [
            'asset_id' => $this->expensiveAsset->id,
            'to_room_id' => $this->igdRoom->id,
            'reason' => 'Kebutuhan ventilator permanen di IGD.',
        ])
        ->assertRedirect();

    $mutation = Mutation::query()->firstOrFail();
    $this->actingAs($this->admin)->post(route('mutations.process', $mutation))->assertRedirect();

    $steps = $mutation->approvals()->orderBy('sequence')->get();
    expect($steps)->toHaveCount(2);
    expect($steps[0]->step)->toBe(ApprovalStep::PEJABAT);
    expect($steps[1]->step)->toBe(ApprovalStep::MANAJEMEN);

    // MANAJEMEN cannot decide before PEJABAT
    $this->actingAs($this->manajemen)
        ->post(route('approvals.decide', $steps[1]), ['approve' => true])
        ->assertSessionHasErrors('decision');

    // PEJABAT approves step 1
    $this->actingAs($this->pejabat)
        ->post(route('approvals.decide', $steps[0]), ['approve' => true])
        ->assertRedirect();

    // MANAJEMEN approves step 2 -> Mutation DISETUJUI
    $this->actingAs($this->manajemen)
        ->post(route('approvals.decide', $steps[1]), ['approve' => true])
        ->assertRedirect();

    expect($mutation->fresh()->status)->toBe(MutationStatus::DISETUJUI);

    // PJ IGD receives
    $this->actingAs($this->pjIgd)
        ->post(route('mutations.receive', $mutation))
        ->assertRedirect();

    $this->expensiveAsset->refresh();
    expect($this->expensiveAsset->unit_id)->toBe($this->igd->id);
    expect($this->expensiveAsset->room_id)->toBe($this->igdRoom->id);
    expect($this->expensiveAsset->status)->toBe(AssetStatus::SIAP_PAKAI);

    // PDF Berita Acara downloads cleanly
    $this->actingAs($this->admin)
        ->get(route('mutations.berita-acara', $mutation))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('requester who is also pejabat cannot approve their own mutation', function () {
    $this->pejabat->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pejabat->units()->attach($this->icu->id);

    $this->actingAs($this->pejabat)
        ->post(route('mutations.store'), [
            'asset_id' => $this->cheapAsset->id,
            'to_room_id' => $this->igdRoom->id,
            'reason' => 'Pengajuan oleh pejabat sendiri untuk uji larangan.',
        ])
        ->assertRedirect();

    $mutation = Mutation::query()->firstOrFail();
    $this->actingAs($this->admin)->post(route('mutations.process', $mutation))->assertRedirect();

    $step = $mutation->approvals()->firstOrFail();

    $this->actingAs($this->pejabat)
        ->post(route('approvals.decide', $step), ['approve' => true])
        ->assertForbidden();
});

test('active delegation can approve on_behalf_of, expired delegation cannot', function () {
    $delegateOnly = User::factory()->create();
    $delegateOnly->givePermissionTo('mutation.approve');

    $this->actingAs($this->pjIcu)
        ->post(route('mutations.store'), [
            'asset_id' => $this->cheapAsset->id,
            'to_room_id' => $this->igdRoom->id,
            'reason' => 'Uji delegasi persetujuan mutasi lintas unit.',
        ])
        ->assertRedirect();

    $mutation = Mutation::query()->firstOrFail();
    $this->actingAs($this->admin)->post(route('mutations.process', $mutation))->assertRedirect();
    $step = $mutation->approvals()->firstOrFail();

    // Expired delegation cannot approve
    $expired = Delegation::factory()->create([
        'delegator_id' => $this->pejabat->id,
        'delegate_id' => $delegateOnly->id,
        'starts_on' => now()->subDays(10)->toDateString(),
        'ends_on' => now()->subDays(2)->toDateString(),
        'is_active' => true,
    ]);

    $this->actingAs($delegateOnly)
        ->post(route('approvals.decide', $step), ['approve' => true])
        ->assertSessionHasErrors('decision');

    $expired->update([
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addDays(5)->toDateString(),
    ]);

    $this->actingAs($delegateOnly)
        ->post(route('approvals.decide', $step), ['approve' => true])
        ->assertRedirect();

    $step->refresh();
    expect($step->decision)->toBe(ApprovalDecision::DISETUJUI);
    expect($step->on_behalf_of_id)->toBe($this->pejabat->id);
});

test('rejection requires reason and restores asset status and location', function () {
    $this->actingAs($this->pjIcu)
        ->post(route('mutations.store'), [
            'asset_id' => $this->cheapAsset->id,
            'to_room_id' => $this->igdRoom->id,
            'reason' => 'Pengajuan untuk diuji penolakan oleh pejabat.',
        ])
        ->assertRedirect();

    $mutation = Mutation::query()->firstOrFail();
    $this->actingAs($this->admin)->post(route('mutations.process', $mutation))->assertRedirect();
    $step = $mutation->approvals()->firstOrFail();

    // Reject without reason fails
    $this->actingAs($this->pejabat)
        ->post(route('approvals.decide', $step), ['approve' => false, 'reason' => 'kurang'])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->pejabat)
        ->post(route('approvals.decide', $step), [
            'approve' => false,
            'reason' => 'Unit asal masih membutuhkan alat ini setiap hari.',
        ])
        ->assertRedirect();

    expect($mutation->fresh()->status)->toBe(MutationStatus::DITOLAK);
    expect($this->cheapAsset->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);
    expect($this->cheapAsset->fresh()->room_id)->toBe($this->icuRoom1->id);
});

test('asset DALAM_PERBAIKAN cannot be mutated and approvals:remind sends notification', function () {
    Notification::fake();

    $this->cheapAsset->forceFill(['status' => AssetStatus::DALAM_PERBAIKAN])->save();

    $this->actingAs($this->pjIcu)
        ->post(route('mutations.store'), [
            'asset_id' => $this->cheapAsset->id,
            'to_room_id' => $this->igdRoom->id,
            'reason' => 'Mencoba mutasi saat aset dalam perbaikan.',
        ])
        ->assertSessionHasErrors('asset_id');

    // Create pending approval aged 5 days for reminder command
    $this->expensiveAsset->forceFill(['status' => AssetStatus::SIAP_PAKAI])->save();
    $mutation = Mutation::query()->create([
        'number' => 'MUT/2026/12/0999',
        'asset_id' => $this->expensiveAsset->id,
        'from_room_id' => $this->icuRoom1->id,
        'from_unit_id' => $this->icu->id,
        'to_room_id' => $this->igdRoom->id,
        'to_unit_id' => $this->igd->id,
        'reason' => 'Uji reminder persetujuan tertunda.',
        'is_cross_unit' => true,
        'status' => MutationStatus::DIAJUKAN,
        'requested_by' => $this->pjIcu->id,
        'previous_status' => AssetStatus::SIAP_PAKAI,
    ]);

    Approval::query()->create([
        'approvable_type' => $mutation->getMorphClass(),
        'approvable_id' => $mutation->id,
        'step' => ApprovalStep::PEJABAT,
        'sequence' => 1,
        'decision' => ApprovalDecision::MENUNGGU,
    ]);

    $this->travel(5)->days();
    $this->artisan('approvals:remind')->assertExitCode(0);

    Notification::assertSentTo($this->pejabat, AppNotification::class);
});
