<?php

use App\Models\Delegation;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->pejabat = userWithRole('PEJABAT_PERSETUJUAN');
    $this->delegate = userWithRole('PEJABAT_PERSETUJUAN');
});

test('users who are neither approvers nor admins cannot open delegations', function () {
    $this->actingAs(userWithRole('STAF_UNIT'))->get(route('delegations.index'))->assertForbidden();
});

test('an approver delegates their own authority even if another delegator is submitted', function () {
    $otherApprover = userWithRole('MANAJEMEN');

    $this->actingAs($this->pejabat)->post(route('delegations.store'), [
        'delegator_id' => $otherApprover->id,
        'delegate_id' => $this->delegate->id,
        'starts_on' => now()->toDateString(),
        'ends_on' => now()->addDays(5)->toDateString(),
        'reason' => 'Dinas luar kota',
    ])->assertSessionHasNoErrors();

    expect(Delegation::sole())
        ->delegator_id->toBe($this->pejabat->id)
        ->created_by->toBe($this->pejabat->id);
});

test('a delegation cannot be given to oneself, start in the past or end before it starts', function () {
    $this->actingAs($this->pejabat)->post(route('delegations.store'), [
        'delegate_id' => $this->pejabat->id,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->subDays(3)->toDateString(),
        'reason' => 'Cuti',
    ])->assertSessionHasErrors([
        'delegate_id' => 'Penerima delegasi tidak boleh sama dengan pemberi delegasi.',
        'starts_on' => 'Tanggal mulai tidak boleh di masa lalu.',
        'ends_on' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
    ]);
});

test('super admin can only delegate on behalf of an approver', function () {
    $this->actingAs(userWithRole('SUPER_ADMIN'))->post(route('delegations.store'), [
        'delegator_id' => userWithRole('AUDITOR')->id,
        'delegate_id' => $this->delegate->id,
        'starts_on' => now()->toDateString(),
        'ends_on' => now()->addDay()->toDateString(),
        'reason' => 'Cuti tahunan',
    ])->assertSessionHasErrors(['delegator_id' => 'Pemberi delegasi harus Pejabat Persetujuan atau Manajemen.']);
});

test('active delegators are resolved by date range and active flag', function () {
    Delegation::factory()->create(['delegator_id' => $this->pejabat->id, 'delegate_id' => $this->delegate->id, 'starts_on' => now()->subDay(), 'ends_on' => now()->addDay()]);
    $expired = userWithRole('MANAJEMEN');
    Delegation::factory()->create(['delegator_id' => $expired->id, 'delegate_id' => $this->delegate->id, 'starts_on' => now()->subDays(10), 'ends_on' => now()->subDays(2)]);
    $cancelled = userWithRole('MANAJEMEN');
    Delegation::factory()->create(['delegator_id' => $cancelled->id, 'delegate_id' => $this->delegate->id, 'is_active' => false]);

    expect($this->delegate->activeDelegatorsFor()->pluck('id')->all())->toBe([$this->pejabat->id])
        ->and($this->delegate->activeDelegatorsFor(now()->subDays(5))->pluck('id')->all())->toBe([$expired->id]);
});

test('only the delegator or a super admin can cancel a delegation', function () {
    $delegation = Delegation::factory()->create(['delegator_id' => $this->pejabat->id, 'delegate_id' => $this->delegate->id]);

    $this->actingAs(userWithRole('MANAJEMEN'))->patch(route('delegations.cancel', $delegation))->assertForbidden();
    expect($delegation->fresh()->is_active)->toBeTrue();

    $this->actingAs($this->pejabat)->patch(route('delegations.cancel', $delegation))->assertSessionHasNoErrors();
    expect($delegation->fresh()->is_active)->toBeFalse();
});
