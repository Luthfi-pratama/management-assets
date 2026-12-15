<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Enums\TechnicianField;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Floor;
use App\Models\FundingSource;
use App\Models\Loan;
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
    $this->icuRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->icu->id]);
    $this->igdRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->igd->id]);

    $cat = AssetCategory::factory()->create(['code' => 'MEDIS', 'name' => 'Medis', 'inventory_prefix' => 'MED']);
    $subcat = AssetSubcategory::factory()->create(['category_id' => $cat->id, 'technician_field' => TechnicianField::ELEKTROMEDIS]);
    $bmd = BmdCode::factory()->create();
    $brand = Brand::factory()->create();
    $funding = FundingSource::factory()->create();

    $this->pjIcu = User::factory()->create();
    $this->pjIcu->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIcu->units()->attach($this->icu->id);
    $this->icu->update(['head_user_id' => $this->pjIcu->id]);

    $this->pjIgd = User::factory()->create();
    $this->pjIgd->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIgd->units()->attach($this->igd->id);
    $this->igd->update(['head_user_id' => $this->pjIgd->id]);

    $this->icuAsset = Asset::factory()->create([
        'name' => 'Infus Pump ICU-01',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);
});

test('uat-06 loan lifecycle keeps unit_id unchanged, grants temporary borrower visibility, and sends overdue reminder', function () {
    Notification::fake();

    $startsOn = now('Asia/Jakarta')->toDateString();
    $dueOn = now('Asia/Jakarta')->addDays(3)->toDateString();

    // 1. PJ IGD requests to borrow ICU's asset
    $this->actingAs($this->pjIgd)
        ->post(route('loans.store'), [
            'asset_id' => $this->icuAsset->id,
            'borrower_room_id' => $this->igdRoom->id,
            'starts_on' => $startsOn,
            'due_on' => $dueOn,
            'reason' => 'Pinjam sementara untuk pasien observasi IGD.',
        ])
        ->assertRedirect();

    $loan = Loan::query()->firstOrFail();

    // Borrower CANNOT approve their own loan (only owner unit PJ decides)
    $this->actingAs($this->pjIgd)
        ->post(route('loans.decide', $loan), ['approve' => true])
        ->assertForbidden();

    // Before handover, PJ IGD cannot view ICU asset
    $this->actingAs($this->pjIgd)
        ->get(route('assets.show', $this->icuAsset))
        ->assertForbidden();

    // 2. Owner PJ ICU approves & hands over
    $this->actingAs($this->pjIcu)
        ->post(route('loans.decide', $loan), ['approve' => true])
        ->assertRedirect();

    $this->actingAs($this->pjIcu)
        ->post(route('loans.hand-over', $loan))
        ->assertRedirect();

    $this->icuAsset->refresh();
    expect($this->icuAsset->status)->toBe(AssetStatus::DIPINJAM);
    expect($this->icuAsset->unit_id)->toBe($this->icu->id);

    // During DIPINJAM, PJ IGD CAN view the asset
    $this->actingAs($this->pjIgd)
        ->get(route('assets.show', $this->icuAsset))
        ->assertOk();

    // 3. Travel past due_on -> loans:check-overdue sends notification
    $this->travel(5)->days();
    $this->artisan('loans:check-overdue')->assertExitCode(0);
    Notification::assertSentTo($this->pjIgd, AppNotification::class);
    Notification::assertSentTo($this->pjIcu, AppNotification::class);

    // 4. Owner confirms return -> SIAP_PAKAI and borrower loses access
    $this->actingAs($this->pjIcu)
        ->post(route('loans.confirm-return', $loan), [
            'return_condition' => AssetCondition::BAIK->value,
            'return_notes' => 'Kembali lengkap dan bersih.',
        ])
        ->assertRedirect();

    expect($loan->fresh()->status)->toBe(LoanStatus::DIKEMBALIKAN);
    expect($this->icuAsset->fresh()->status)->toBe(AssetStatus::SIAP_PAKAI);

    $this->actingAs($this->pjIgd)
        ->get(route('assets.show', $this->icuAsset))
        ->assertForbidden();
});

test('loan request rejects a borrower room that belongs to a unit the requester is not in', function () {
    $payload = [
        'asset_id' => $this->icuAsset->id,
        'borrower_room_id' => $this->igdRoom->id,
        'starts_on' => now('Asia/Jakarta')->toDateString(),
        'due_on' => now('Asia/Jakarta')->addDays(3)->toDateString(),
        'reason' => 'Pinjam sementara untuk pasien observasi.',
    ];

    // PJ ICU tries to file a loan on behalf of IGD's room (including their own unit's asset).
    $this->actingAs($this->pjIcu)
        ->post(route('loans.store'), $payload)
        ->assertSessionHasErrors('borrower_room_id');

    expect(Loan::query()->count())->toBe(0);
});
