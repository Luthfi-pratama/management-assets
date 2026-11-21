<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $loginInput = (string) $this->input('login');
        $password = (string) $this->input('password');

        $user = User::where('username', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        if (! $user) {
            activity('auth')
                ->withProperties([
                    'ip' => $this->ip(),
                    'user_agent' => $this->userAgent(),
                    'login' => $loginInput,
                ])
                ->log('Login gagal: akun tidak ditemukan');

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        // A lock that has expired starts a fresh series of attempts
        if ($user->locked_until !== null && ! $user->isLocked()) {
            $user->update(['failed_login_attempts' => 0, 'locked_until' => null]);
        }

        // Check if account is locked
        if ($user->isLocked()) {
            event(new Lockout($this));

            $remainingMinutes = $user->remainingLockoutMinutes();

            activity('auth')
                ->causedBy($user)
                ->withProperties([
                    'ip' => $this->ip(),
                    'user_agent' => $this->userAgent(),
                    'remaining_minutes' => $remainingMinutes,
                ])
                ->log('Percobaan login pada akun yang terkunci');

            throw ValidationException::withMessages([
                'login' => trans('auth.locked', ['minutes' => $remainingMinutes]),
            ]);
        }

        // Verify password (before revealing whether the account is inactive)
        if (! Hash::check($password, $user->password)) {
            $user->increment('failed_login_attempts');

            $maxAttempts = (int) Settings::get('security.max_login_attempts');
            $lockoutMinutes = (int) Settings::get('security.lockout_minutes');

            if ($user->failed_login_attempts >= $maxAttempts) {
                $user->update([
                    'locked_until' => now()->addMinutes($lockoutMinutes),
                ]);

                event(new Lockout($this));

                activity('auth')
                    ->causedBy($user)
                    ->withProperties([
                        'ip' => $this->ip(),
                        'user_agent' => $this->userAgent(),
                        'failed_attempts' => $user->failed_login_attempts,
                        'locked_until' => $user->locked_until,
                    ])
                    ->log("Akun terkunci setelah {$maxAttempts} kali gagal login");

                throw ValidationException::withMessages([
                    'login' => trans('auth.locked', ['minutes' => $lockoutMinutes]),
                ]);
            }

            activity('auth')
                ->causedBy($user)
                ->withProperties([
                    'ip' => $this->ip(),
                    'user_agent' => $this->userAgent(),
                    'failed_attempts' => $user->failed_login_attempts,
                ])
                ->log('Login gagal: kata sandi salah');

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        // Check if account is active
        if (! $user->is_active) {
            activity('auth')
                ->causedBy($user)
                ->withProperties([
                    'ip' => $this->ip(),
                    'user_agent' => $this->userAgent(),
                ])
                ->log('Percobaan login pada akun nonaktif');

            throw ValidationException::withMessages([
                'login' => trans('auth.inactive'),
            ]);
        }

        // Success: Reset failed attempts, update last login, and log
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ]);

        // No "remember me": the session must expire after the inactivity timeout (FR-01.1).
        Auth::login($user);

        activity('auth')
            ->causedBy($user)
            ->withProperties([
                'ip' => $this->ip(),
                'user_agent' => $this->userAgent(),
            ])
            ->log('Login berhasil');
    }
}
