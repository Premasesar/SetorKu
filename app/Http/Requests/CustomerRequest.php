<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Basis validasi data nasabah: aturan bersama, label atribut, dan pesan
 * berbahasa Indonesia. Field 'balance' sengaja tidak ada di aturan sehingga
 * nilai saldo dari form selalu diabaikan.
 */
abstract class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Lapisan kedua setelah middleware role:admin
        return (bool) $this->user()?->isAdmin();
    }

    protected function profileRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('validation.attributes.name'),
            'address' => __('validation.attributes.address'),
            'phone' => __('validation.attributes.phone'),
            'latitude' => __('validation.attributes.latitude'),
            'longitude' => __('validation.attributes.longitude'),
            'email' => __('validation.attributes.email'),
            'password' => __('validation.attributes.password'),
        ];
    }

    public function messages(): array
    {
        return [];
    }
}
