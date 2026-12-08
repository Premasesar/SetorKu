<?php

namespace App\Http\Requests;

use App\Models\PickupRequest;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi input hasil penjemputan oleh Petugas — PBI-09.
 *
 * - 1 sampai 10 baris
 * - Jenis sampah tidak boleh duplikat dalam satu penjemputan
 * - Berat tiap baris > 0
 * - Petugas lain yang bukan pemilik tugas langsung ditolak 403
 */
class CompletePickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $pickup = $this->route('pickupRequest');

        return $user !== null
            && $user->isPetugas()
            && $pickup instanceof PickupRequest
            && (int) $pickup->officer_id === (int) $user->id;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.waste_type_id' => ['required', 'integer', 'distinct', 'exists:waste_types,id'],
            'items.*.weight' => ['required', 'numeric', 'gt:0', 'max:9999999.999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'items' => __('validation.attributes.pickup_items'),
            'items.*.waste_type_id' => __('validation.attributes.waste_type_id'),
            'items.*.weight' => __('validation.attributes.weight'),
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => __('validation.custom.pickup_items.required'),
            'items.min' => __('validation.custom.pickup_items.min'),
            'items.max' => __('validation.custom.pickup_items.max'),
            'items.*.waste_type_id.required' => __('validation.custom.pickup_items.waste_type_required'),
            'items.*.waste_type_id.distinct' => __('validation.custom.pickup_items.waste_type_distinct'),
            'items.*.waste_type_id.exists' => __('validation.custom.pickup_items.waste_type_exists'),
            'items.*.weight.required' => __('validation.custom.pickup_items.weight_required'),
            'items.*.weight.numeric' => __('validation.custom.pickup_items.weight_numeric'),
            'items.*.weight.gt' => __('validation.custom.pickup_items.weight_gt'),
        ];
    }
}
