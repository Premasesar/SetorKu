<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi persetujuan penarikan saldo online (transfer manual berhasil) oleh Admin — PBI-20.
 */
class ApproveWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('transfer_reference'))) {
            $this->merge([
                'transfer_reference' => trim($this->input('transfer_reference')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'transfer_reference' => ['required', 'string', 'max:120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'transfer_reference' => __('validation.attributes.transfer_reference'),
        ];
    }
}
