<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\NotificationType;
use App\Enums\TechnicianField;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Floor;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\ServiceContract;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\AppNotification;
use App\Services\NotificationDispatcher;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->icu = Unit::factory()->create(['code' => 'ICU', 'name' => 'ICU']);
    $building = Building::factory()->create();
    $floor = Floor::factory()->create(['building_id' => $building->id]);
    $this->icuRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->icu->id]);

    $cat = AssetCategory::factory()->create(['code' => 'MEDIS', 'name' => 'Medis', 'inventory_prefix' => 'MED']);
    $subcat = AssetSubcategory::factory()->create(['category_id' => $cat->id, 'technician_field' => TechnicianField::ELEKTROMEDIS]);
    $bmd = BmdCode::factory()->create();
    $brand = Brand::factory()->create();
    $funding = FundingSource::factory()->create();
    $this->vendor = Vendor::factory()->create();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('ADMIN_ASET');

    $this->pjIcu = User::factory()->create();
    $this->pjIcu->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIcu->units()->attach($this->icu->id);

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('AUDITOR');

    $this->asset = Asset::factory()->create([
        'name' => 'Ventilator Garansi',
        'subcategory_id' => $subcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'vendor_id' => $this->vendor->id,
        'warranty_ends_on' => now('Asia/Jakarta')->addDays(45)->toDateString(),
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);
});

test('only admin aset can manage contracts and ends_on >= starts_on is validated', function () {
    $this->actingAs($this->pjIcu)
        ->get(route('contracts.create'))
        ->assertForbidden();

    $this->actingAs($this->auditor)
        ->get(route('contracts.create'))
        ->assertForbidden();

    // Invalid dates (ends_on < starts_on)
    $this->actingAs($this->admin)
        ->post(route('contracts.store'), [
            'number' => 'KTR/001',
            'vendor_id' => $this->vendor->id,
            'starts_on' => '2026-12-10',
            'ends_on' => '2026-12-01',
            'scope' => 'Pemeliharaan tahunan',
            'value' => 10_000_000,
            'asset_ids' => [$this->asset->id],
        ])
        ->assertSessionHasErrors('ends_on');

    $this->actingAs($this->admin)
        ->post(route('contracts.store'), [
            'number' => 'KTR/001',
            'vendor_id' => $this->vendor->id,
            'starts_on' => now()->subMonth()->toDateString(),
            'ends_on' => now()->addDays(40)->toDateString(),
            'scope' => 'Pemeliharaan tahunan ventilator',
            'value' => 10_000_000,
            'asset_ids' => [$this->asset->id],
        ])
        ->assertRedirect();

    expect(ServiceContract::query()->count())->toBe(1);
    expect($this->asset->complianceFlags())->toContain('GARANSI_HAMPIR_HABIS');
});

test('warranty:check sends notification once per asset and contract in H-60 window', function () {
    Notification::fake();

    $contract = ServiceContract::query()->create([
        'number' => 'KTR/EXP/001',
        'vendor_id' => $this->vendor->id,
        'starts_on' => now()->subMonths(11)->toDateString(),
        'ends_on' => now()->addDays(30)->toDateString(),
        'scope' => 'Kontrak servis kalibrasi',
        'value' => 15_000_000,
        'is_active' => true,
    ]);

    $this->artisan('warranty:check')->assertExitCode(0);

    Notification::assertSentTo($this->admin, AppNotification::class);
    expect($this->asset->fresh()->last_warranty_warned_on)->not->toBeNull();
    expect($contract->fresh()->last_warned_on)->not->toBeNull();

    // Idempotent: second run does not send again
    Notification::fake();
    $this->artisan('warranty:check')->assertExitCode(0);
    Notification::assertNothingSent();
});

test('notification email preference is respected and users can only mark their own notifications', function () {
    $this->actingAs($this->admin)
        ->patch(route('profile.notifications.update'), [
            'preferences' => [
                NotificationType::TICKET_CREATED->value => ['email' => true],
            ],
        ])
        ->assertRedirect();

    $notif = new AppNotification(NotificationType::TICKET_CREATED->value, [
        'title' => 'Tes',
        'body' => 'Isi pesan',
    ]);

    expect($notif->via($this->admin->fresh()))->toBe(['database', 'mail']);
    expect($notif->via($this->pjIcu))->toBe(['database']);

    // Real database notification isolation test
    NotificationDispatcher::send($this->admin, NotificationType::WARRANTY_EXPIRING->value, [
        'title' => 'Garansi',
        'body' => 'Akan habis',
    ]);

    $dbNotif = $this->admin->notifications()->firstOrFail();

    // Another user cannot mark admin's notification as read
    $this->actingAs($this->pjIcu)
        ->post(route('notifications.mark-read', $dbNotif->id))
        ->assertNotFound();

    // Admin can mark their own notification as read
    $this->actingAs($this->admin)
        ->post(route('notifications.mark-read', $dbNotif->id))
        ->assertRedirect();

    expect($dbNotif->fresh()->read_at)->not->toBeNull();
});

test('contract index only lists expiring-warranty assets visible to the user unit', function () {
    $otherUnit = Unit::factory()->create(['code' => 'IGD', 'name' => 'IGD']);
    $otherRoom = Room::factory()->create(['floor_id' => $this->icuRoom->floor_id, 'unit_id' => $otherUnit->id]);
    $otherAsset = Asset::factory()->create([
        'name' => 'Aset Unit Lain',
        'subcategory_id' => $this->asset->subcategory_id,
        'bmd_code_id' => $this->asset->bmd_code_id,
        'brand_id' => $this->asset->brand_id,
        'room_id' => $otherRoom->id,
        'unit_id' => $otherUnit->id,
        'funding_source_id' => $this->asset->funding_source_id,
        'vendor_id' => $this->vendor->id,
        'warranty_ends_on' => now('Asia/Jakarta')->addDays(30)->toDateString(),
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    $this->actingAs($this->pjIcu)
        ->get(route('contracts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('expiringAssets', 1)
            ->where('expiringAssets.0.id', $this->asset->id));

    $this->actingAs($this->admin)
        ->get(route('contracts.index'))
        ->assertInertia(fn ($page) => $page->has('expiringAssets', 2));

    expect($otherAsset->id)->not->toBe($this->asset->id);
});
