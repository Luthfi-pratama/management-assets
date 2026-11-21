<?php

namespace App\Http\Requests\Users;

use App\Enums\TechnicianField;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create/update a user account (PRD FR-01.2).
 */
class UserRequest extends FormRequest
{
    /** Roles that work inside specific units and therefore need at least one unit. */
    public const UNIT_ROLES = ['PENANGGUNG_JAWAB_UNIT', 'STAF_UNIT'];

    public function authorize(): bool
    {
        return $this->user()?->can('user.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');
        $roles = (array) $this->input('roles', []);

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.]+$/', Rule::unique('users')->ignore($user)],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'nip' => ['nullable', 'digits:18', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'distinct', Rule::exists('roles', 'name')],
            'unit_ids' => [Rule::requiredIf(array_intersect($roles, self::UNIT_ROLES) !== []), 'array'],
            'unit_ids.*' => ['integer', 'distinct', Rule::exists('units', 'id')],
            'technician_field' => [Rule::requiredIf(in_array('TEKNISI_PEMELIHARAAN', $roles, true)), 'nullable', Rule::enum(TechnicianField::class)],
            'is_ticket_coordinator' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, dan garis bawah.',
            'nip.digits' => 'NIP harus 18 digit angka.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, + dan -.',
            'roles.required' => 'Pilih minimal satu role.',
            'unit_ids.required' => 'Role Penanggung Jawab Unit / Staf Unit wajib dikaitkan ke minimal satu unit.',
            'technician_field.required' => 'Role Teknisi Pemeliharaan wajib memiliki bidang teknisi.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'username' => 'Username',
            'email' => 'Email',
            'nip' => 'NIP',
            'phone' => 'Nomor HP',
            'roles' => 'Role',
            'unit_ids' => 'Unit',
            'technician_field' => 'Bidang teknisi',
        ];
    }
}
