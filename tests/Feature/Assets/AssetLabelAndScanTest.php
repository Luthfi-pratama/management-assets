<?php

use App\Models\Asset;
use App\Models\LabelPrint;
use App\Models\Unit;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('label print page renders QR SVG pointing to APP_URL /a/{code} without acquisition value', function () {
    config()->set('app.url', 'https://simaset.rsud.local');
    $admin = userWithRole('ADMIN_ASET');
    $asset = Asset::factory()->create([
        'inventory_code' => 'MED-2026-00777',
        'acquisition_value' => 123_456_789,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('assets.labels.index', ['ids' => $asset->id, 'format' => '50x25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Assets/Labels')
            ->where('format', '50x25')
            ->where('assets.0.inventory_code', 'MED-2026-00777')
            ->where('assets.0.qr_url', 'https://simaset.rsud.local/a/MED-2026-00777')
            ->missing('assets.0.acquisition_value'));

    $qrSvg = $response->viewData('page')['props']['assets'][0]['qr_svg'];
    expect($qrSvg)->toContain('<svg')->not->toContain('123456789');
});

test('first print succeeds without reason, reprint requires reason and records audit log', function () {
    $admin = userWithRole('ADMIN_ASET');
    $asset = Asset::factory()->create();

    // First print
    $this->actingAs($admin)
        ->post(route('assets.labels.store'), [
            'asset_ids' => [$asset->id],
            'format' => '50x25',
            'reason' => '',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(LabelPrint::where('asset_id', $asset->id)->where('is_reprint', false)->count())->toBe(1);

    // Reprint without reason -> error
    $this->actingAs($admin)
        ->post(route('assets.labels.store'), [
            'asset_ids' => [$asset->id],
            'format' => 'a4',
            'reason' => '',
        ])
        ->assertSessionHasErrors('reason');

    expect(LabelPrint::where('asset_id', $asset->id)->count())->toBe(1);

    // Reprint with valid reason -> succeeds and logs activity
    $this->actingAs($admin)
        ->post(route('assets.labels.store'), [
            'asset_ids' => [$asset->id],
            'format' => 'a4',
            'reason' => 'Label lama terkelupas terkena cairan disinfektan',
        ])
        ->assertSessionHasNoErrors();

    expect(LabelPrint::where('asset_id', $asset->id)->where('is_reprint', true)->count())->toBe(1)
        ->and(Activity::where('subject_type', Asset::class)->where('subject_id', $asset->id)->where('description', 'Cetak ulang label QR aset')->exists())->toBeTrue();
});

test('scan page and qr short route enforce authentication and unit scope', function () {
    $unitA = Unit::factory()->create();
    $unitB = Unit::factory()->create();

    $pjA = userWithRole('PENANGGUNG_JAWAB_UNIT');
    $pjA->units()->sync([$unitA->id]);

    $assetA = Asset::factory()->create(['unit_id' => $unitA->id, 'inventory_code' => 'MED-2026-00010']);
    $assetB = Asset::factory()->create(['unit_id' => $unitB->id, 'inventory_code' => 'MED-2026-00020']);

    // Guest redirected to login
    $this->get(route('assets.qr', $assetA->inventory_code))->assertRedirect(route('login'));
    $this->get(route('scan.index'))->assertRedirect(route('login'));

    // Authenticated user accesses /scan
    $this->actingAs($pjA)->get(route('scan.index'))->assertOk();

    // Unit A user resolves unit A QR -> redirects to detail; unit B QR -> 403
    $this->actingAs($pjA)
        ->get(route('assets.qr', $assetA->inventory_code))
        ->assertRedirect(route('assets.show', $assetA));

    $this->actingAs($pjA)
        ->get(route('assets.qr', $assetB->inventory_code))
        ->assertForbidden();
});
