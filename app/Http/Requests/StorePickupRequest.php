<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pengajuan penjemputan oleh Nasabah — PBI-07.
 *
 * Koordinat wajib diisi dan berada dalam rentang geografis Indonesia (lat -11..6, lng 95..141).
 * Tanggal pengajuan tidak boleh lampau. Status TIDAK dibaca dari browser.
 */
class StorePickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isNasabah() && $user->customer !== null;
    }

    public function rules(): array
    {
        return [
            'requested_date' => ['required', 'date', 'after_or_equal:today'],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-11,6'],
            'longitude' => ['required', 'numeric', 'between:95,141'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'requested_date' => __('validation.attributes.requested_date'),
            'address' => __('validation.attributes.pickup_address'),
            'latitude' => __('validation.attributes.latitude'),
            'longitude' => __('validation.attributes.longitude'),
            'notes' => __('validation.attributes.pickup_notes'),
        ];
    }

    public function messages(): array
    {
        return [
            'after_or_equal' => __('validation.custom.requested_date.after_or_equal'),
            'numeric' => __('validation.custom.coordinate.numeric'),
            'latitude.between' => __('validation.custom.pickup_latitude.between'),
            'longitude.between' => __('validation.custom.pickup_longitude.between'),
        ];
    }
}
