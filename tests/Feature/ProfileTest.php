<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@rsud.local',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->name)->toBe('Budi Santoso');
    expect($user->email)->toBe('budi.santoso@rsud.local');
});

test('user can update their password complying with password policy', function () {
    $user = User::factory()->create([
        'password' => Hash::make('PasswordLama123!'),
    ]);

    $response = $this
        ->actingAs($user)
        ->put('/password', [
            'current_password' => 'PasswordLama123!',
            'password' => 'PasswordBaru2026!',
            'password_confirmation' => 'PasswordBaru2026!',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Hash::check('PasswordBaru2026!', $user->fresh()->password))->toBeTrue();
});
