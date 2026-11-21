<?php

namespace App\Http\Requests\MasterData;

use App\Support\MasterData\MasterDataRegistry;
use App\Support\MasterData\MasterResource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates create/update of any master data type using that type's own rules.
 */
class MasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('master.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->resource()->rules($this->record());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->resource()->messages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->resource()->attributes();
    }

    public function resource(): MasterResource
    {
        return MasterDataRegistry::find((string) $this->route('resource'));
    }

    public function record(): ?Model
    {
        $id = $this->route('id');

        return $id === null ? null : $this->resource()->model()::query()->findOrFail($id);
    }
}
