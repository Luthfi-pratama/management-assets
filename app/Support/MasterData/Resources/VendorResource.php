<?php

namespace App\Support\MasterData\Resources;

use App\Models\Vendor;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;

/** @extends MasterResource<Vendor> */
class VendorResource extends MasterResource
{
    public function key(): string
    {
        return 'vendors';
    }

    public function label(): string
    {
        return 'Vendor';
    }

    public function singularLabel(): string
    {
        return 'Vendor / Penyedia';
    }

    public function model(): string
    {
        return Vendor::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama vendor', 'type' => 'text', 'required' => true],
            ['name' => 'contact_person', 'label' => 'Narahubung', 'type' => 'text'],
            ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
            ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea'],
            ['name' => 'services', 'label' => 'Layanan', 'type' => 'textarea', 'placeholder' => 'Servis, kalibrasi, suku cadang…'],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Vendor'],
            ['key' => 'contact', 'label' => 'Kontak'],
            ['key' => 'services', 'label' => 'Layanan'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'services' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung.'];
    }

    public function searchColumns(): array
    {
        return ['name', 'contact_person', 'services'];
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'contact' => collect([$record->contact_person, $record->phone])->filter()->implode(' · ') ?: null,
            'services' => $record->services,
        ];
    }
}
