<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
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
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->icu = Unit::factory()->create(['code' => 'ICU', 'name' => 'ICU']);
    $this->igd = Unit::factory()->create(['code' => 'IGD', 'name' => 'IGD']);
    $building = Building::factory()->create();
    $floor = Floor::factory()->create(['building_id' => $building->id]);
    $this->icuRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->icu->id]);
    $this->igdRoom = Room::factory()->create(['floor_id' => $floor->id, 'unit_id' => $this->igd->id]);

    $medCat = AssetCategory::factory()->create(['code' => 'MEDIS', 'name' => 'Medis', 'inventory_prefix' => 'MED']);
    $medSubcat = AssetSubcategory::factory()->create(['category_id' => $medCat->id, 'technician_field' => TechnicianField::ELEKTROMEDIS]);
    $bmd = BmdCode::factory()->create();
    $brand = Brand::factory()->create();
    $funding = FundingSource::factory()->create();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('ADMIN_ASET');

    $this->pjIcu = User::factory()->create();
    $this->pjIcu->assignRole('PENANGGUNG_JAWAB_UNIT');
    $this->pjIcu->units()->attach($this->icu->id);

    $this->stafIcu = User::factory()->create();
    $this->stafIcu->assignRole('STAF_UNIT');
    $this->stafIcu->units()->attach($this->icu->id);

    $this->manajemen = User::factory()->create();
    $this->manajemen->assignRole('MANAJEMEN');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('AUDITOR');

    $this->icuAsset = Asset::factory()->create([
        'name' => 'Monitor ICU',
        'subcategory_id' => $medSubcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->icuRoom->id,
        'unit_id' => $this->icu->id,
        'funding_source_id' => $funding->id,
        'acquisition_value' => 24_000_000,
        'acquisition_date' => '2026-01-01',
        'useful_life_months' => 24,
        'status' => AssetStatus::SIAP_PAKAI,
        'condition' => AssetCondition::BAIK,
    ]);

    $this->igdAsset = Asset::factory()->create([
        'name' => 'Defib IGD',
        'subcategory_id' => $medSubcat->id,
        'bmd_code_id' => $bmd->id,
        'brand_id' => $brand->id,
        'room_id' => $this->igdRoom->id,
        'unit_id' => $this->igd->id,
        'funding_source_id' => $funding->id,
        'acquisition_value' => 30_000_000,
        'acquisition_date' => '2026-01-01',
        'useful_life_months' => 30,
        'status' => AssetStatus::DALAM_PERBAIKAN,
        'condition' => AssetCondition::RUSAK_RINGAN,
    ]);

    Ticket::factory()->create([
        'asset_id' => $this->icuAsset->id,
        'reporter_id' => $this->stafIcu->id,
        'status' => 'SELESAI',
        'cost' => 500_000,
        'created_at' => now()->subHours(4),
        'completed_at' => now(),
    ]);
});

test('dashboard scopes data by unit and hides rupiah fields from staf unit', function () {
    // Management sees both assets (1 ready / 2 total = 50% readiness)
    $this->actingAs($this->manajemen)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboard.summary.total_assets', 2)
            ->where('dashboard.readiness.numerator', 1)
            ->where('dashboard.readiness.denominator', 2)
            ->where('dashboard.readiness.percentage', 50)
            ->where('dashboard.can_view_value', true)
        );

    // PJ ICU sees only 1 asset
    $this->actingAs($this->pjIcu)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboard.summary.total_assets', 1)
            ->where('dashboard.can_view_value', true)
        );

    // Staf ICU receives null for all rupiah fields
    $this->actingAs($this->stafIcu)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboard.summary.total_assets', 1)
            ->where('dashboard.can_view_value', false)
            ->where('dashboard.summary.total_acquisition_value', null)
            ->where('dashboard.summary.total_book_value', null)
            ->where('dashboard.maintenance_cost_monthly', null)
        );
});

test('uat-10 reports export to excel, csv, pdf and log export in activity log; unauthorized returns 403', function () {
    // Staf Unit cannot access executive depreciation report
    $this->actingAs($this->stafIcu)
        ->get(route('reports.show', 'depreciation'))
        ->assertForbidden();

    // Admin Aset exports KIR to Excel and PDF
    $this->actingAs($this->admin)
        ->get(route('reports.export', ['type' => 'kir', 'format' => 'xlsx']))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('reports.export', ['type' => 'kir', 'format' => 'pdf']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Management exports depreciation to CSV
    $this->actingAs($this->manajemen)
        ->get(route('reports.export', ['type' => 'depreciation', 'format' => 'csv']))
        ->assertOk();

    expect(Activity::query()->where('log_name', 'report')->count())->toBe(3);
});

test('audit log is strictly read-only, has no modify/delete routes, and covers module actions', function () {
    // Verify no POST/PUT/PATCH/DELETE routes exist for audit-logs
    $auditRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_starts_with($r->uri(), 'audit-logs'));

    foreach ($auditRoutes as $route) {
        $methods = array_diff($route->methods(), ['GET', 'HEAD']);
        expect($methods)->toBeEmpty();
    }

    // Non-auditor/non-super-admin cannot view audit log
    $this->actingAs($this->stafIcu)
        ->get(route('audit-logs.index'))
        ->assertForbidden();

    // Auditor can view and export audit log
    $this->actingAs($this->auditor)
        ->get(route('audit-logs.index'))
        ->assertOk();

    $this->actingAs($this->auditor)
        ->get(route('audit-logs.export', ['format' => 'xlsx']))
        ->assertOk();
});
