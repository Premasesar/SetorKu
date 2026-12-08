<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penjadwalan dan ubah jadwal penjemputan oleh Admin — PBI-08.
 */
class SchedulePickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'officer_id' => ['required', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'scheduled_date' => __('validation.attributes.scheduled_pickup_date'),
            'officer_id' => __('validation.attributes.pickup_officer'),
        ];
    }

    public function messages(): array
    {
        return [
            'after_or_equal' => __('validation.custom.scheduled_date.after_or_equal'),
        ];
    }
}
