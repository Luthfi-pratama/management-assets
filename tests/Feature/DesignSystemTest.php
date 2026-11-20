<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('unauthenticated users are redirected to login when accessing design-system', function () {
    $response = $this->get('/design-system');

    $response->assertRedirect('/login');
});

test('non-SUPER_ADMIN users receive 403 when accessing design-system', function () {
    $user = User::factory()->create();
    $user->assignRole('ADMIN_ASET');

    $response = $this->actingAs($user)->get('/design-system');

    $response->assertForbidden();
});

test('SUPER_ADMIN can access design-system in non-production environment', function () {
    $admin = User::factory()->create();
    $admin->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($admin)->get('/design-system');

    $response->assertOk();
});
