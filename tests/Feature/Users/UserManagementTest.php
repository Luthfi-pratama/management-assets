<?php

use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = userWithRole('SUPER_ADMIN');
});

/**
 * @return array<string, mixed>
 */
function newUserPayload(array $overrides = []): array
{
    return [
        'name' => 'Siti Aminah',
        'username' => 'siti.aminah',
        'email' => 'siti@rsud.local',
        'nip' => '199001012015032001',
        'phone' => '081234567890',
        'roles' => ['STAF_UNIT'],
        'unit_ids' => [Unit::factory()->create()->id],
        ...$overrides,
    ];
}

test('only super admin can manage users', function (string $role) {
    $this->actingAs(userWithRole($role))->get(route('users.index'))->assertForbidden();
    $this->actingAs(userWithRole($role))->post(route('users.store'), newUserPayload())->assertForbidden();

    expect(User::where('username', 'siti.aminah')->exists())->toBeFalse();
})->with(['ADMIN_ASET', 'AUDITOR', 'PEJABAT_PERSETUJUAN']);

test('super admin creates an account that must change its temporary password', function () {
    $payload = newUserPayload();

    $response = $this->actingAs($this->admin)->post(route('users.store'), $payload);

    $response->assertSessionHasNoErrors()->assertSessionHas('temporary_password');
    $temporary = session('temporary_password');
    $user = User::where('username', 'siti.aminah')->firstOrFail();

    expect($user->must_change_password)->toBeTrue()
        ->and($user->hasRole('STAF_UNIT'))->toBeTrue()
        ->and($user->units->pluck('id')->all())->toBe($payload['unit_ids'])
        ->and($temporary['username'])->toBe('siti.aminah')
        ->and(Hash::check($temporary['password'], $user->password))->toBeTrue();

    auth()->logout();
    $this->post('/login', ['login' => 'siti.aminah', 'password' => $temporary['password']])
        ->assertRedirect(route('password.force_change'));
});

test('unit roles require at least one unit', function (string $role) {
    $this->actingAs($this->admin)
        ->post(route('users.store'), newUserPayload(['roles' => [$role], 'unit_ids' => []]))
        ->assertSessionHasErrors(['unit_ids' => 'Role Penanggung Jawab Unit / Staf Unit wajib dikaitkan ke minimal satu unit.']);
})->with(['PENANGGUNG_JAWAB_UNIT', 'STAF_UNIT']);

test('technicians require a technician field', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), newUserPayload(['roles' => ['TEKNISI_PEMELIHARAAN'], 'unit_ids' => []]))
        ->assertSessionHasErrors(['technician_field' => 'Role Teknisi Pemeliharaan wajib memiliki bidang teknisi.']);

    $this->actingAs($this->admin)
        ->post(route('users.store'), newUserPayload(['roles' => ['TEKNISI_PEMELIHARAAN'], 'unit_ids' => [], 'technician_field' => 'IT', 'is_ticket_coordinator' => true]))
        ->assertSessionHasNoErrors();

    expect(User::where('username', 'siti.aminah')->first())
        ->technician_field->value->toBe('IT')
        ->is_ticket_coordinator->toBeTrue();
});

test('technician field and coordinator flag are cleared for non-technicians', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), newUserPayload(['technician_field' => 'IT', 'is_ticket_coordinator' => true]))
        ->assertSessionHasNoErrors();

    expect(User::where('username', 'siti.aminah')->first())
        ->technician_field->toBeNull()
        ->is_ticket_coordinator->toBeFalse();
});

test('username, email and nip must be unique and well formed', function () {
    User::factory()->create(['username' => 'siti.aminah', 'email' => 'siti@rsud.local']);

    $this->actingAs($this->admin)
        ->post(route('users.store'), newUserPayload(['nip' => '123']))
        ->assertSessionHasErrors(['username', 'email', 'nip' => 'NIP harus 18 digit angka.']);
});

test('super admin updates roles and units and the change is audited without the password', function () {
    $user = userWithRole('STAF_UNIT');
    $unit = Unit::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('users.update', $user), newUserPayload([
            'username' => $user->username, 'email' => $user->email, 'nip' => null,
            'roles' => ['PENANGGUNG_JAWAB_UNIT'], 'unit_ids' => [$unit->id],
        ]))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->getRoleNames()->all())->toBe(['PENANGGUNG_JAWAB_UNIT']);

    $accessLog = Activity::where('description', 'Role / unit pengguna diperbarui')->where('subject_id', $user->id)->firstOrFail();
    $loggedFields = Activity::where('subject_type', User::class)->get()
        ->flatMap(fn (Activity $activity) => array_keys($activity->attribute_changes['attributes'] ?? []));

    expect($accessLog->properties['attributes']['roles'])->toBe(['PENANGGUNG_JAWAB_UNIT'])
        ->and($loggedFields)->not->toContain('password')
        ->and($loggedFields)->not->toContain('remember_token');
});

test('super admin cannot deactivate their own account', function () {
    $this->actingAs($this->admin)
        ->patch(route('users.status', $this->admin), ['is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);

    expect($this->admin->fresh()->is_active)->toBeTrue();
});

test('the last active super admin cannot lose the role', function () {
    $other = userWithRole('SUPER_ADMIN', ['is_active' => false]);

    $this->actingAs($this->admin)
        ->put(route('users.update', $other), newUserPayload(['username' => $other->username, 'email' => $other->email, 'nip' => null, 'roles' => ['AUDITOR'], 'unit_ids' => []]))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->put(route('users.update', $this->admin), newUserPayload(['username' => $this->admin->username, 'email' => $this->admin->email, 'nip' => null, 'roles' => ['AUDITOR'], 'unit_ids' => []]))
        ->assertSessionHasErrors('roles');

    expect($this->admin->fresh()->hasRole('SUPER_ADMIN'))->toBeTrue();
});

test('a super admin cannot be deactivated when no other active super admin exists', function () {
    $secondAdmin = userWithRole('SUPER_ADMIN');

    $this->actingAs($secondAdmin)->patch(route('users.status', $this->admin), ['is_active' => false])->assertSessionHasNoErrors();
    expect($this->admin->fresh()->is_active)->toBeFalse();

    $thirdActor = userWithRole('SUPER_ADMIN');
    $thirdActor->update(['is_active' => true]);
    $this->actingAs($thirdActor)->patch(route('users.status', $secondAdmin), ['is_active' => false])->assertSessionHasNoErrors();

    $this->actingAs($secondAdmin)->patch(route('users.status', $thirdActor), ['is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'Harus ada minimal satu Super Admin aktif. Tetapkan Super Admin lain terlebih dahulu.']);
});

test('deactivated users can no longer log in', function () {
    $user = userWithRole('AUDITOR', ['username' => 'auditor2', 'password' => Hash::make('Password123')]);

    $this->actingAs($this->admin)->patch(route('users.status', $user), ['is_active' => false])->assertSessionHasNoErrors();
    auth()->logout();

    $this->post('/login', ['login' => 'auditor2', 'password' => 'Password123']);
    $this->assertGuest();
});

test('password reset issues a temporary password, unlocks the account and logs no secret', function () {
    $user = userWithRole('AUDITOR', ['failed_login_attempts' => 5, 'locked_until' => now()->addMinutes(10)]);

    $this->actingAs($this->admin)->post(route('users.reset-password', $user))->assertSessionHas('temporary_password');

    $password = session('temporary_password')['password'];
    $fresh = $user->fresh();

    expect($fresh->must_change_password)->toBeTrue()
        ->and($fresh->isLocked())->toBeFalse()
        ->and(Hash::check($password, $fresh->password))->toBeTrue()
        ->and(Activity::where('description', 'Kata sandi direset oleh administrator')->where('subject_id', $user->id)->exists())->toBeTrue()
        ->and(Activity::all()->toJson())->not->toContain($password);
});
