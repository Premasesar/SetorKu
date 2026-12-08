<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penolakan pengajuan penjemputan oleh Admin — PBI-08.
 */
class RejectPickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'rejection_reason' => __('validation.attributes.rejection_reason'),
        ];
    }

    public function messages(): array
    {
        return [];
    }
}
