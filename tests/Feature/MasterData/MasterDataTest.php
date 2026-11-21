<?php

use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\Brand;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Unit;
use App\Support\MasterData\MasterDataRegistry;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = userWithRole('SUPER_ADMIN');
});

dataset('master_resources', fn () => collect(MasterDataRegistry::all())->map->key()->all());

test('guests are redirected to login', function () {
    $this->get(route('master-data.index', 'buildings'))->assertRedirect(route('login'));
});

test('every role with master.view can open every master data list read-only', function (string $resource) {
    $this->actingAs(userWithRole('AUDITOR'))
        ->get(route('master-data.index', $resource))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('MasterData/Index')
            ->where('resource.key', $resource)
            ->where('canManage', false));
})->with('master_resources');

test('roles without master.manage cannot create or update master data', function () {
    $building = Building::factory()->create();
    $auditor = userWithRole('AUDITOR');

    $this->actingAs($auditor)
        ->post(route('master-data.store', 'buildings'), ['code' => 'GX', 'name' => 'Gedung X'])
        ->assertForbidden();

    $this->actingAs($auditor)
        ->put(route('master-data.update', ['buildings', $building->id]), ['code' => $building->code, 'name' => 'Diubah'])
        ->assertForbidden();

    expect(Building::where('code', 'GX')->exists())->toBeFalse()
        ->and($building->fresh()->name)->not->toBe('Diubah');
});

test('unknown master data type returns 404', function () {
    $this->actingAs($this->admin)->get('/master-data/tidak-ada')->assertNotFound();
});

test('master data cannot be deleted', function () {
    $brand = Brand::factory()->create();

    $this->actingAs($this->admin)->delete("/master-data/brands/{$brand->id}")->assertMethodNotAllowed();

    expect($brand->fresh())->not->toBeNull();
});

test('super admin creates a building and the change is audited with request context', function () {
    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'buildings'), ['code' => 'GB', 'name' => 'Gedung B', 'is_active' => true])
        ->assertRedirect()
        ->assertSessionHas('success', 'Gedung berhasil ditambahkan.');

    $building = Building::where('code', 'GB')->firstOrFail();
    $activity = Activity::where('subject_type', Building::class)->where('subject_id', $building->id)->firstOrFail();

    expect($activity->causer_id)->toBe($this->admin->id)
        ->and($activity->attribute_changes['attributes']['name'])->toBe('Gedung B')
        ->and($activity->properties)->toHaveKey('ip');
});

test('master data is deactivated instead of deleted', function () {
    $brand = Brand::factory()->create(['name' => 'Merek Lama']);

    $this->actingAs($this->admin)
        ->put(route('master-data.update', ['brands', $brand->id]), ['name' => 'Merek Lama', 'is_active' => false])
        ->assertSessionHasNoErrors();

    expect($brand->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->get(route('master-data.index', ['brands', 'status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page->has('rows.data', 1)->where('rows.data.0.id', $brand->id));
});

test('search filters the list', function () {
    Brand::factory()->create(['name' => 'Philips']);
    Brand::factory()->create(['name' => 'Mindray']);

    $this->actingAs($this->admin)
        ->get(route('master-data.index', ['brands', 'q' => 'phil']))
        ->assertInertia(fn (Assert $page) => $page->has('rows.data', 1)->where('rows.data.0.display.name', 'Philips'));
});

test('codes must be unique', function () {
    Building::factory()->create(['code' => 'GU']);

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'buildings'), ['code' => 'GU', 'name' => 'Gedung Ganda'])
        ->assertSessionHasErrors(['code' => 'Kode sudah ada sebelumnya.']);
});

test('a room requires a floor and a unit', function () {
    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'rooms'), ['code' => 'R-1', 'name' => 'Ruang 1'])
        ->assertSessionHasErrors(['floor_id', 'unit_id']);

    expect(Room::count())->toBe(0);
});

test('a room is linked to its floor and unit', function () {
    $floor = Floor::factory()->create();
    $unit = Unit::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'rooms'), ['code' => 'ICU-09', 'name' => 'ICU 9', 'floor_id' => $floor->id, 'unit_id' => $unit->id, 'is_active' => true])
        ->assertSessionHasNoErrors();

    expect(Room::where('code', 'ICU-09')->first())
        ->floor_id->toBe($floor->id)
        ->unit_id->toBe($unit->id);
});

test('floor level is unique within a building but may repeat across buildings', function () {
    $floor = Floor::factory()->create(['level' => 2]);

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'floors'), ['building_id' => $floor->building_id, 'name' => 'Lantai 2B', 'level' => 2])
        ->assertSessionHasErrors('level');

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'floors'), ['building_id' => Building::factory()->create()->id, 'name' => 'Lantai 2', 'level' => 2])
        ->assertSessionHasNoErrors();
});

test('a subcategory that requires calibration needs a calibration interval', function () {
    $payload = [
        'category_id' => AssetCategory::factory()->create()->id,
        'code' => 'VENTILATOR',
        'name' => 'Ventilator',
        'technician_field' => 'ELEKTROMEDIS',
        'default_useful_life_months' => 96,
        'requires_calibration' => true,
    ];

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'subcategories'), $payload)
        ->assertSessionHasErrors(['calibration_interval_months' => 'Interval kalibrasi wajib diisi untuk sub-kategori yang wajib kalibrasi.']);

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'subcategories'), [...$payload, 'calibration_interval_months' => 12])
        ->assertSessionHasNoErrors();

    expect(AssetSubcategory::where('code', 'VENTILATOR')->value('calibration_interval_months'))->toBe(12);
});

test('the interval is cleared when calibration is not required', function () {
    $this->actingAs($this->admin)->post(route('master-data.store', 'subcategories'), [
        'category_id' => AssetCategory::factory()->create()->id,
        'code' => 'PC',
        'name' => 'Komputer',
        'technician_field' => 'IT',
        'default_useful_life_months' => 48,
        'requires_calibration' => false,
        'calibration_interval_months' => 12,
    ])->assertSessionHasNoErrors();

    expect(AssetSubcategory::where('code', 'PC')->value('calibration_interval_months'))->toBeNull();
});

test('a unit head must be a unit supervisor', function () {
    $unit = Unit::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('master-data.update', ['units', $unit->id]), ['code' => $unit->code, 'name' => $unit->name, 'head_user_id' => userWithRole('AUDITOR')->id])
        ->assertSessionHasErrors(['head_user_id' => 'Kepala unit harus pengguna dengan role Penanggung Jawab Unit.']);

    $head = userWithRole('PENANGGUNG_JAWAB_UNIT');
    $this->actingAs($this->admin)
        ->put(route('master-data.update', ['units', $unit->id]), ['code' => $unit->code, 'name' => $unit->name, 'head_user_id' => $head->id])
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->head_user_id)->toBe($head->id);
});

test('asset categories are fixed and cannot be created', function () {
    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'categories'), ['name' => 'Baru', 'inventory_prefix' => 'BRU'])
        ->assertForbidden();
});

test('a checklist template needs at least one valid item', function () {
    $subcategory = AssetSubcategory::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'checklist-templates'), ['subcategory_id' => $subcategory->id, 'name' => 'PM', 'items' => []])
        ->assertSessionHasErrors(['items' => 'Tambahkan minimal satu butir pemeriksaan.']);

    $this->actingAs($this->admin)
        ->post(route('master-data.store', 'checklist-templates'), [
            'subcategory_id' => $subcategory->id,
            'name' => 'PM',
            'items' => [['label' => 'Cek alarm', 'type' => 'check'], ['label' => 'Suhu', 'type' => 'angka']],
        ])
        ->assertSessionHasErrors('items.1.type');
});
