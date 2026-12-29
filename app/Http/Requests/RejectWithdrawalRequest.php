<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penolakan penarikan saldo online oleh Admin atau Petugas aktif — PBI-20.
 */
class RejectWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $current = $user?->fresh() ?? $user;

        return $current !== null
            && ($current->isAdmin() || $current->isPetugas())
            && $user->isActiveAccount()
            && $current->isActiveAccount();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('rejection_reason'))) {
            $this->merge([
                'rejection_reason' => trim($this->input('rejection_reason')),
            ]);
        }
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
}
