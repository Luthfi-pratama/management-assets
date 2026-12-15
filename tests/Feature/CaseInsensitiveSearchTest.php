<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('like comparisons match regardless of letter case on every database driver', function () {
    User::factory()->create(['name' => 'Budi Santoso']);

    expect(User::query()->where('name', 'like', '%budi san%')->count())->toBe(1);
    expect(User::query()->where('name', 'not like', '%BUDI%')->count())->toBe(0);
});
