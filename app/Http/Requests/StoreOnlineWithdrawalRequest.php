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
        ]);
    }

    public function rules(): array
    {
        $minOnline = $this->minOnlineAmount();
        $method = is_string($this->input('method')) ? $this->input('method') : '';
        $providersByMethod = config('setorku.withdrawal.providers', []);
        $allowedProviders = is_array($providersByMethod[$method] ?? null)
            ? array_values($providersByMethod[$method])
            : [];

        $accountRules = ['required', 'string', 'regex:/^[0-9]+$/'];
        if ($method === Withdrawal::METHOD_EWALLET) {
            $accountRules[] = 'starts_with:08';
            $accountRules[] = 'min:10';
            $accountRules[] = 'max:15';
        } else {
            $accountRules[] = 'min:8';
            $accountRules[] = 'max:25';
        }

        return [
            'method' => ['required', Rule::in(Withdrawal::ONLINE_METHODS)],
            'provider_name' => array_filter([
                'required',
                'string',
                $allowedProviders !== [] ? Rule::in($allowedProviders) : null,
            ]),
            'account_number' => $accountRules,
            'amount' => ['required', 'numeric', 'min:' . $minOnline],
        ];
    }

    public function attributes(): array
    {
        $method = is_string($this->input('method')) ? $this->input('method') : '';

        return [
            'method' => __('validation.attributes.withdrawal_method'),
            'provider_name' => __('validation.attributes.provider_name'),
            'account_number' => $method === Withdrawal::METHOD_EWALLET
                ? __('validation.attributes.account_number_ewallet')
                : __('validation.attributes.account_number_bank'),
            'amount' => __('validation.attributes.withdrawal_amount'),
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => __('app.withdrawals.err_min_online', [
                'min' => format_rupiah($this->minOnlineAmount(), 0),
            ]),
            'provider_name.in' => __('app.withdrawals.err_invalid_provider'),
            'account_number.regex' => __('app.withdrawals.err_account_digits_only'),
            'account_number.starts_with' => __('app.withdrawals.err_ewallet_prefix'),
        ];
    }

    private function minOnlineAmount(): int
    {
        return max(1, (int) config('setorku.withdrawal.min_online_amount', 10000));
    }
}
