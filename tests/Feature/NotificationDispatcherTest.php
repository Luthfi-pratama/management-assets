<?php

use App\Enums\TechnicianField;
use App\Models\Unit;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('notification dispatcher sends notification to database channel', function () {
    $user = User::factory()->create();

    NotificationDispatcher::send($user, 'asset_status_changed', [
        'title' => 'Aset Siap Pakai',
        'body' => 'Defibrillator Mindray siap digunakan di ICU',
        'url' => '/assets/1',
        'variant' => 'success',
    ]);

    expect($user->notifications()->count())->toBe(1);

    $notif = $user->notifications()->first();
    expect($notif->data['title'])->toBe('Aset Siap Pakai');
    expect($notif->data['variant'])->toBe('success');
});

test('notification dispatcher helper queries return targeted users', function () {
    $teknisi = User::factory()->create([
        'technician_field' => TechnicianField::ELEKTROMEDIS,
    ]);
    $teknisi->assignRole('TEKNISI_PEMELIHARAAN');

    $headUser = User::factory()->create();
    $unit = Unit::create([
        'code' => 'ICU_TEST',
        'name' => 'ICU Test',
        'head_user_id' => $headUser->id,
        'is_active' => true,
    ]);

    $foundTeknisi = NotificationDispatcher::techniciansOf(TechnicianField::ELEKTROMEDIS);
    expect($foundTeknisi->pluck('id'))->toContain($teknisi->id);

    $foundHeads = NotificationDispatcher::unitHeads($unit);
    expect($foundHeads->pluck('id'))->toContain($headUser->id);
});
