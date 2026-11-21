<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Account administration by SUPER_ADMIN (PRD FR-01.2): create, update, (de)activate,
 * reset password. Accounts are never deleted so history stays traceable.
 */
class UserAccountService
{
    public const SUPER_ADMIN = 'SUPER_ADMIN';

    /**
     * @param  array{name: string, username: string, email: string, nip?: ?string, phone?: ?string, roles: list<string>, unit_ids?: list<int>, technician_field?: ?string, is_ticket_coordinator?: bool}  $data
     * @return array{user: User, temporary_password: string}
     */
    public function create(array $data): array
    {
        $temporaryPassword = $this->generateTemporaryPassword();

        $user = DB::transaction(function () use ($data, $temporaryPassword) {
            $user = User::query()->create([
                ...$this->profileAttributes($data),
                'password' => Hash::make($temporaryPassword),
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $this->syncAccess($user, $data);

            return $user;
        });

        return ['user' => $user, 'temporary_password' => $temporaryPassword];
    }

    /**
     * @param  array{name: string, username: string, email: string, nip?: ?string, phone?: ?string, roles: list<string>, unit_ids?: list<int>, technician_field?: ?string, is_ticket_coordinator?: bool}  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        $removesSuperAdmin = $user->hasRole(self::SUPER_ADMIN) && ! in_array(self::SUPER_ADMIN, $data['roles'], true);

        if ($removesSuperAdmin) {
            $this->ensureNotSelf($user, $actor, 'roles', 'Anda tidak dapat mencabut role Super Admin dari akun Anda sendiri.');
            $this->ensureAnotherActiveSuperAdmin($user, 'roles');
        }

        return DB::transaction(function () use ($user, $data) {
            $user->update($this->profileAttributes($data));
            $this->syncAccess($user, $data);

            return $user->refresh();
        });
    }

    public function setActive(User $user, bool $active, User $actor): void
    {
        if (! $active) {
            $this->ensureNotSelf($user, $actor, 'is_active', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');

            if ($user->hasRole(self::SUPER_ADMIN)) {
                $this->ensureAnotherActiveSuperAdmin($user, 'is_active');
            }
        }

        $user->update(['is_active' => $active]);
    }

    /**
     * Sets a new random password that must be changed at next login and unlocks the account.
     */
    public function resetPassword(User $user, User $actor): string
    {
        $temporaryPassword = $this->generateTemporaryPassword();

        $user->forceFill([
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        activity('user')
            ->causedBy($actor)
            ->performedOn($user)
            ->log('Kata sandi direset oleh administrator');

        return $temporaryPassword;
    }

    /**
     * 12 characters, always containing upper- and lowercase letters and digits.
     */
    public function generateTemporaryPassword(): string
    {
        do {
            $password = Str::password(12, symbols: false);
        } while (! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function profileAttributes(array $data): array
    {
        $isTechnician = in_array('TEKNISI_PEMELIHARAAN', $data['roles'], true);

        return [
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'nip' => $data['nip'] ?? null,
            'phone' => $data['phone'] ?? null,
            'technician_field' => $isTechnician ? ($data['technician_field'] ?? null) : null,
            'is_ticket_coordinator' => $isTechnician && ! empty($data['is_ticket_coordinator']),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncAccess(User $user, array $data): void
    {
        $before = ['roles' => $user->getRoleNames()->sort()->values()->all(), 'unit_ids' => $user->units()->pluck('units.id')->sort()->values()->all()];

        $user->syncRoles($data['roles']);
        $user->units()->sync($data['unit_ids'] ?? []);

        $after = ['roles' => collect($data['roles'])->sort()->values()->all(), 'unit_ids' => collect($data['unit_ids'] ?? [])->map(fn ($id) => (int) $id)->sort()->values()->all()];

        if ($before !== $after) {
            activity('user')
                ->performedOn($user)
                ->withProperties(['old' => $before, 'attributes' => $after])
                ->log('Role / unit pengguna diperbarui');
        }
    }

    private function ensureNotSelf(User $user, User $actor, string $field, string $message): void
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private function ensureAnotherActiveSuperAdmin(User $user, string $field): void
    {
        $others = User::role(self::SUPER_ADMIN)
            ->where('is_active', true)
            ->whereKeyNot($user->getKey())
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages([
                $field => 'Harus ada minimal satu Super Admin aktif. Tetapkan Super Admin lain terlebih dahulu.',
            ]);
        }
    }
}
