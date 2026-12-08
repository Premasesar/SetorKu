<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi ubah profil mandiri oleh Nasabah — PBI-06.
 *
 * Hanya mengizinkan perubahan nama, alamat, nomor HP, dan koordinat milik sendiri.
 * Field saldo (balance), kode, role, is_active, dan user_id TIDAK ada di aturan
 * sehingga selalu diabaikan bila dikirim dari browser.
 */
class UpdateCustomerProfileRequest extends FormRequest
{
    protected $redirectRoute = 'nasabah.profil.ubah';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isNasabah() && $user->customer !== null;
    }

    public function rules(): array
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
        ];
    }

    public function messages(): array
    {
        return [];
    }
}
