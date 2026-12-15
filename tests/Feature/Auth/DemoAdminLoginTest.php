<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('demo seeder provides an admin account that can sign in with username', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('login'), ['login' => 'admin', 'password' => 'admin12345'])
        ->assertRedirect();

    $this->assertAuthenticated();
    expect(User::query()->where('username', 'admin')->first()->hasRole('SUPER_ADMIN'))->toBeTrue();
});
