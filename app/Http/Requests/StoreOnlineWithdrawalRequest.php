<?php

namespace App\Http\Requests;

use App\Models\Withdrawal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pengajuan penarikan saldo online (bank / e-wallet) oleh Nasabah — PBI-20.
 */
class StoreOnlineWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isNasabah() && $user->customer !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'method' => is_string($this->input('method')) ? trim($this->input('method')) : $this->input('method'),
            'provider_name' => is_string($this->input('provider_name')) ? trim($this->input('provider_name')) : $this->input('provider_name'),
            'account_number' => is_string($this->input('account_number')) ? trim($this->input('account_number')) : $this->input('account_number'),
            'account_holder' => is_string($this->input('account_holder')) ? trim($this->input('account_holder')) : $this->input('account_holder'),
        ]);
    }

    public function rules(): array
    {
        $minOnline = $this->minOnlineAmount();

        return [
            'method' => ['required', Rule::in(Withdrawal::ONLINE_METHODS)],
            'provider_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'min:5', 'max:50', 'regex:/^[0-9+\-\s]+$/'],
            'account_holder' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:' . $minOnline],
        ];
    }

    public function attributes(): array
    {
        return [
            'method' => __('validation.attributes.withdrawal_method'),
            'provider_name' => __('validation.attributes.provider_name'),
            'account_number' => __('validation.attributes.account_number'),
            'account_holder' => __('validation.attributes.account_holder'),
            'amount' => __('validation.attributes.withdrawal_amount'),
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => __('app.withdrawals.err_min_online', [
                'min' => format_rupiah($this->minOnlineAmount(), 0),
            ]),
            'account_number.regex' => __('validation.custom.account_number.regex'),
        ];
    }

    private function minOnlineAmount(): int
    {
        return max(1, (int) config('setorku.withdrawal.min_online_amount', 10000));
    }
}
