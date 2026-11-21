<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using email', function () {
    $user = User::factory()->create([
        'username' => 'budi_aset',
        'email' => 'budi@rsud.local',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'login' => 'budi@rsud.local',
        'password' => 'Password123!',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));

    $this->assertNotNull($user->fresh()->last_login_at);

    // Verify activity log
    $activity = Activity::where('log_name', 'auth')
        ->where('description', 'Login berhasil')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->properties->has('ip'))->toBeTrue();
});

test('users can authenticate using username', function () {
    $user = User::factory()->create([
        'username' => 'siti_teknisi',
        'email' => 'siti@rsud.local',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'login' => 'siti_teknisi',
        'password' => 'Password123!',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users cannot authenticate with invalid password and failures are logged', function () {
    $user = User::factory()->create([
        'username' => 'andi_staf',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'login' => 'andi_staf',
        'password' => 'KataSandiSalah!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('login');

    expect($user->fresh()->failed_login_attempts)->toBe(1);

    $activity = Activity::where('log_name', 'auth')
        ->where('description', 'Login gagal: kata sandi salah')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($user->id);
});

test('account is locked for 15 minutes after 5 consecutive failed login attempts', function () {
    $user = User::factory()->create([
        'username' => 'target_lockout',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
        'failed_login_attempts' => 4,
    ]);

    // 5th attempt
    $response = $this->post('/login', [
        'login' => 'target_lockout',
        'password' => 'KataSandiSalah!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('login');

    $freshUser = $user->fresh();
    expect($freshUser->failed_login_attempts)->toBe(5);
    expect($freshUser->locked_until)->not->toBeNull();
    expect($freshUser->isLocked())->toBeTrue();

    // 6th attempt while locked shows locked message
    $responseLocked = $this->post('/login', [
        'login' => 'target_lockout',
        'password' => 'Password123!',
    ]);

    $this->assertGuest();
    $responseLocked->assertSessionHasErrors('login');
    $errorMessage = session('errors')->first('login');
    expect($errorMessage)->toContain('terkunci');
});

test('inactive users cannot log in', function () {
    User::factory()->create([
        'username' => 'user_nonaktif',
        'password' => Hash::make('Password123!'),
        'is_active' => false,
    ]);

    $response = $this->post('/login', [
        'login' => 'user_nonaktif',
        'password' => 'Password123!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('login');
    $errorMessage = session('errors')->first('login');
    expect($errorMessage)->toContain('dinonaktifkan');
});

test('user with must_change_password is forced to change password', function () {
    $user = User::factory()->create([
        'username' => 'user_wajib_ganti',
        'password' => Hash::make('Password123!'),
        'must_change_password' => true,
        'is_active' => true,
    ]);

    $loginResponse = $this->post('/login', [
        'login' => 'user_wajib_ganti',
        'password' => 'Password123!',
    ]);

    $loginResponse->assertRedirect(route('password.force_change'));

    // Trying to visit dashboard redirects to force_change
    $dashboardResponse = $this->actingAs($user)->get('/dashboard');
    $dashboardResponse->assertRedirect(route('password.force_change'));

    // Changing password successfully
    $changeResponse = $this->actingAs($user)->post('/force-change-password', [
        'current_password' => 'Password123!',
        'password' => 'KataSandiBaru2026!',
        'password_confirmation' => 'KataSandiBaru2026!',
    ]);

    $changeResponse->assertRedirect(route('dashboard'));
    expect($user->fresh()->must_change_password)->toBeFalse();
    expect(Hash::check('KataSandiBaru2026!', $user->fresh()->password))->toBeTrue();
});

test('remember me is ignored so the session timeout always applies', function () {
    User::factory()->create([
        'username' => 'user_remember',
        'password' => Hash::make('Password123!'),
    ]);

    $response = $this->post('/login', [
        'login' => 'user_remember',
        'password' => 'Password123!',
        'remember' => true,
    ]);

    $this->assertAuthenticated();
    $rememberCookies = collect($response->headers->getCookies())
        ->filter(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_'));
    expect($rememberCookies)->toBeEmpty();
});

test('session expires after 30 minutes of inactivity', function () {
    expect(config('session.lifetime'))->toBe(30)
        ->and(config('session.expire_on_close'))->toBeTrue();
});

test('an expired lock starts a fresh series of attempts', function () {
    $user = User::factory()->create([
        'username' => 'lock_expired',
        'password' => Hash::make('Password123!'),
        'failed_login_attempts' => 5,
        'locked_until' => now()->subMinute(),
    ]);

    $this->post('/login', ['login' => 'lock_expired', 'password' => 'KataSandiSalah1']);

    $fresh = $user->fresh();
    expect($fresh->failed_login_attempts)->toBe(1)
        ->and($fresh->isLocked())->toBeFalse();
});

test('inactive status is not revealed when the password is wrong', function () {
    User::factory()->create([
        'username' => 'nonaktif_salah',
        'password' => Hash::make('Password123!'),
        'is_active' => false,
    ]);

    $this->post('/login', ['login' => 'nonaktif_salah', 'password' => 'KataSandiSalah1'])
        ->assertSessionHasErrors(['login' => trans('auth.failed')]);
});

test('login requests are rate limited per IP', function () {
    foreach (range(1, 20) as $attempt) {
        $this->post('/login', ['login' => "tidak_ada_{$attempt}", 'password' => 'x']);
    }

    $this->post('/login', ['login' => 'tidak_ada_21', 'password' => 'x'])
        ->assertStatus(429);
});

test('users can logout and action is logged', function () {
    $user = User::factory()->create([
        'username' => 'user_logout',
        'password' => Hash::make('Password123!'),
    ]);

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('login'));

    $activity = Activity::where('log_name', 'auth')
        ->where('description', 'Logout berhasil')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($user->id);
});
