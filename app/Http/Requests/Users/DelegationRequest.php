<?php

namespace App\Http\Requests\Users;

use App\Models\Delegation;
use App\Models\User;
use App\Policies\DelegationPolicy;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DelegationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Delegation::class) ?? false;
    }

    /**
     * An approver can only delegate their own authority.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->user()->can('user.manage')) {
            $this->merge(['delegator_id' => $this->user()->id]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'delegator_id' => ['required', 'integer', Rule::exists('users', 'id'), function (string $attribute, mixed $value, Closure $fail): void {
                if (! User::find($value)?->hasAnyRole(DelegationPolicy::APPROVER_ROLES)) {
                    $fail('Pemberi delegasi harus Pejabat Persetujuan atau Manajemen.');
                }
            }],
            'delegate_id' => ['required', 'integer', 'different:delegator_id', Rule::exists('users', 'id')->where('is_active', true)],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on', 'before_or_equal:'.now()->addYear()->toDateString()],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delegate_id.different' => 'Penerima delegasi tidak boleh sama dengan pemberi delegasi.',
            'delegate_id.exists' => 'Penerima delegasi harus pengguna aktif.',
            'starts_on.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
            'ends_on.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'ends_on.before_or_equal' => 'Delegasi paling lama satu tahun.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'delegator_id' => 'Pemberi delegasi',
            'delegate_id' => 'Penerima delegasi',
            'starts_on' => 'Tanggal mulai',
            'ends_on' => 'Tanggal selesai',
            'reason' => 'Alasan',
        ];
    }
}
