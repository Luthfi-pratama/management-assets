<?php

use App\Models\User;
use App\Support\Settings;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = userWithRole('SUPER_ADMIN');
});

/**
 * A complete, valid settings payload built from the current values.
 *
 * @return array<string, mixed>
 */
function settingsPayload(array $overrides = []): array
{
    $payload = [];
    foreach (Settings::all() as $key => $value) {
        data_set($payload, $key, $value);
    }
    foreach ($overrides as $key => $value) {
        data_set($payload, $key, $value);
    }

    return $payload;
}

test('defaults from the architecture apply while nothing is stored', function () {
    expect(Settings::get('approval.management_threshold'))->toBe(100_000_000)
        ->and(Settings::get('maintenance.warning_days'))->toBe([30, 7])
        ->and(Settings::get('ticket.sla')['KRITIS'])->toBe(['response_min' => 30, 'resolve_hours' => 24]);
});

test('only super admin can change the configuration', function () {
    $this->actingAs(userWithRole('ADMIN_ASET'))->get(route('settings.edit'))->assertForbidden();
    $this->actingAs(userWithRole('ADMIN_ASET'))->put(route('settings.update'), settingsPayload())->assertForbidden();
});

test('super admin saves settings and they take effect immediately', function () {
    $this->actingAs($this->admin)
        ->put(route('settings.update'), settingsPayload([
            'approval.management_threshold' => 250_000_000,
            'ticket.sla.KRITIS.response_min' => 15,
            'maintenance.warning_days' => [45, 14],
        ]))
        ->assertSessionHasNoErrors();

    expect(Settings::get('approval.management_threshold'))->toBe(250_000_000)
        ->and(Settings::get('ticket.sla')['KRITIS']['response_min'])->toBe(15)
        ->and(Settings::get('maintenance.warning_days'))->toBe([45, 14]);
});

test('invalid settings are rejected with clear messages', function () {
    $this->actingAs($this->admin)
        ->put(route('settings.update'), settingsPayload([
            'work_hours.start' => '16:00',
            'work_hours.end' => '07:30',
            'depreciation.period' => 'HARIAN',
        ]))
        ->assertSessionHasErrors(['work_hours.end' => 'Jam selesai harus setelah jam mulai.', 'depreciation.period']);

    expect(Settings::get('depreciation.period'))->toBe('MONTHLY');
});

test('the login lockout follows the configured number of attempts', function () {
    Settings::set('security.max_login_attempts', 3);
    $user = User::factory()->create(['username' => 'target', 'password' => Hash::make('Password123')]);

    foreach (range(1, 3) as $attempt) {
        $this->post('/login', ['login' => 'target', 'password' => 'Salah12345']);
    }

    expect($user->fresh()->isLocked())->toBeTrue();
});
