@extends('layouts.ui-nasabah')

@section('title', __('app.withdrawals.online_page_title'))

@push('styles')
<style>
    .sk-method-option {
        cursor: pointer;
        border: 1px solid var(--bs-border-color);
        border-radius: 0.5rem;
        padding: 0.65rem 0.75rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transition: border-color 0.15s ease, background-color 0.15s ease;
        user-select: none;
    }

    .sk-method-option:hover {
        border-color: var(--sk-accent, #10b981);
    }

    .sk-method-option.is-selected {
        border-color: var(--sk-accent, #10b981);
        background-color: rgba(16, 185, 129, 0.12);
    }
</style>
@endpush

@section('hero')
    <x-page-hero
        :title="__('app.withdrawals.online_page_title')"
        icon="bi-cash-coin"
        :breadcrumbs="[
            ['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')],
            __('app.withdrawals.online_page_title'),
        ]"
    >
        {{ __('app.withdrawals.online_subtitle') }}

        <x-slot:actions>
            <a href="{{ route('nasabah.riwayat.index', ['type' => 'penarikan']) }}" class="btn btn-outline-success">
                <i class="bi bi-clock-history"></i> {{ __('app.portal.transactions_title') }}
            </a>
        </x-slot:actions>
    </x-page-hero>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <x-stat-card
            :label="__('app.dashboard.current_balance')"
            :value="format_rupiah($balance, 2)"
            icon="bi-wallet2"
            variant="emerald"
            :accent="true"
        />
    </div>
    <div class="col-md-6">
        <x-stat-card
            :label="__('app.withdrawals.online_page_title')"
            :value="format_rupiah($minOnlineAmount, 0)"
            :hint="__('app.withdrawals.min_amount_info', ['min' => format_rupiah($minOnlineAmount, 0)])"
            icon="bi-bank"
            variant="sky"
            :compact="true"
        />
    </div>
</div>

@if(! $customer->is_active)
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-octagon fs-5"></i>
        <div>{{ __('app.withdrawals.inactive_notice') }}</div>
    </div>
@elseif($balance < $minOnlineAmount)
    <div class="alert alert-warning d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-info-circle fs-5"></i>
        <div>
            {{ __('app.withdrawals.below_min_notice', [
                'shortfall' => format_rupiah($shortfall, 2),
                'min' => format_rupiah($minOnlineAmount, 0),
            ]) }}
        </div>
    </div>
@endif

@php
    $selectedMethod = in_array(old('method'), \App\Models\Withdrawal::ONLINE_METHODS, true)
        ? old('method')
        : \App\Models\Withdrawal::METHOD_BANK;
    $selectedProvider = (string) old('provider_name', '');
    $initialProviders = $providersByMethod[$selectedMethod] ?? [];
@endphp

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card sk-card shadow-sm h-100">
            <div class="card-header fw-semibold py-3">
                <i class="bi bi-send-check text-success me-1"></i> {{ __('app.withdrawals.online_form_title') }}
            </div>
            <div class="card-body p-3 p-md-4">
                @if($errors->any())
                    <div class="alert alert-danger small">
                        <div class="fw-semibold mb-1">{{ __('app.withdrawals.save_error') }}</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('nasabah.penarikan.store') }}" id="onlineWithdrawalForm">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('app.withdrawals.method_label') }} <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="sk-method-option {{ $selectedMethod === \App\Models\Withdrawal::METHOD_BANK ? 'is-selected' : '' }}" data-method-card="{{ \App\Models\Withdrawal::METHOD_BANK }}">
                                    <input type="radio"
                                           name="method"
                                           value="{{ \App\Models\Withdrawal::METHOD_BANK }}"
                                           class="form-check-input mt-0"
                                           {{ $selectedMethod === \App\Models\Withdrawal::METHOD_BANK ? 'checked' : '' }}>
                                    <span class="small fw-semibold"><i class="bi bi-bank me-1"></i>{{ __('app.withdrawals.methods.bank') }}</span>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="sk-method-option {{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? 'is-selected' : '' }}" data-method-card="{{ \App\Models\Withdrawal::METHOD_EWALLET }}">
                                    <input type="radio"
                                           name="method"
                                           value="{{ \App\Models\Withdrawal::METHOD_EWALLET }}"
                                           class="form-check-input mt-0"
                                           {{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? 'checked' : '' }}>
                                    <span class="small fw-semibold"><i class="bi bi-phone me-1"></i>{{ __('app.withdrawals.methods.e_wallet') }}</span>
                                </label>
                            </div>
                        </div>
                        @error('method')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="provider_name" id="provider_name_label" class="form-label fw-semibold">
                            {{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? __('app.withdrawals.provider_name_ewallet') : __('app.withdrawals.provider_name_bank') }}
                            <span class="text-danger">*</span>
                        </label>
                        <select id="provider_name"
                                name="provider_name"
                                class="form-select @error('provider_name') is-invalid @enderror"
                                required>
                            <option value="">{{ __('app.withdrawals.provider_select_placeholder') }}</option>
                            @foreach($initialProviders as $providerOption)
                                <option value="{{ $providerOption }}" {{ $selectedProvider === $providerOption ? 'selected' : '' }}>
                                    {{ $providerOption }}
                                </option>
                            @endforeach
                        </select>
                        @error('provider_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="account_number" id="account_number_label" class="form-label fw-semibold">
                            {{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? __('app.withdrawals.account_number_ewallet') : __('app.withdrawals.account_number_bank') }}
                            <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="account_number"
                               name="account_number"
                               value="{{ old('account_number') }}"
                               class="form-control @error('account_number') is-invalid @enderror"
                               inputmode="numeric"
                               autocomplete="off"
                               placeholder="{{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? __('app.withdrawals.account_placeholder_ewallet') : __('app.withdrawals.account_placeholder_bank') }}"
                               minlength="{{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? 10 : 8 }}"
                               maxlength="{{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? 15 : 25 }}"
                               required>
                        <div class="form-text" id="account_number_hint">
                            {{ $selectedMethod === \App\Models\Withdrawal::METHOD_EWALLET ? __('app.withdrawals.account_hint_ewallet') : __('app.withdrawals.account_hint_bank') }}
                        </div>
                        @error('account_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="amount" class="form-label fw-semibold">
                            {{ __('app.withdrawals.field_amount') }} <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               id="amount"
                               name="amount"
                               value="{{ old('amount') }}"
                               class="form-control @error('amount') is-invalid @enderror"
                               placeholder="{{ __('app.withdrawals.amount_placeholder') }}"
                               min="{{ (int) $minOnlineAmount }}"
                               max="{{ $balance }}"
                               step="100"
                               required>
                        <div class="form-text">
                            {{ __('app.withdrawals.min_amount_info', ['min' => format_rupiah($minOnlineAmount, 0)]) }}
                        </div>
                        @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="bg-body-tertiary border rounded p-2 small mb-3">
                        <i class="bi bi-person-check text-success me-1"></i>
                        {{ __('app.withdrawals.auto_holder_note', ['name' => $customer->name]) }}
                    </div>

                    <button type="submit"
                            class="btn btn-success w-100 fw-semibold"
                            {{ $canWithdrawOnline ? '' : 'disabled' }}>
                        <i class="bi bi-check2-circle me-1"></i>{{ __('app.withdrawals.online_submit_btn') }}
                    </button>

                    @if($customer->is_active && $balance < $minOnlineAmount)
                        <div class="text-warning-emphasis small mt-2">
                            <i class="bi bi-exclamation-triangle me-1"></i>{{ __('app.withdrawals.below_min_notice', [
                                'shortfall' => format_rupiah($shortfall, 2),
                                'min' => format_rupiah($minOnlineAmount, 0),
                            ]) }}
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card sk-card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-3">
                <span class="fw-semibold"><i class="bi bi-list-check text-success me-1"></i> {{ __('app.withdrawals.online_history_title') }}</span>
                <small class="text-muted">{{ __('app.withdrawals.masked_note') }}</small>
            </div>
            <div class="card-body p-3 p-md-4">
                @if($onlineWithdrawals->isEmpty())
                    <x-empty-state
                        icon="bi-inbox"
                        :message="__('app.withdrawals.online_history_empty')"
                    />
                @else
                    <div class="d-flex flex-column gap-3">
                        @foreach($onlineWithdrawals as $item)
                            <div class="border rounded p-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <code>{{ $item->code }}</code>
                                        <span class="ms-2 small text-muted">{{ $item->created_at?->format('d-m-Y H:i') }}</span>
                                    </div>
                                    <x-status-pill :status="$item->status" />
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div>
                                        <div class="fw-semibold">
                                            {{ $item->methodLabel() }} — {{ $item->provider_name }}
                                        </div>
                                        <div class="small text-muted">
                                            {{ $item->maskedAccountNumber() }} • {{ $item->account_holder }}
                                        </div>
                                    </div>
                                    <div class="fw-bold text-danger fs-6">
                                        {{ format_rupiah($item->amount, 2) }}
                                    </div>
                                </div>

                                @if($item->processor)
                                    <div class="small text-muted mb-2">
                                        <strong>{{ __('app.withdrawals.processed_by') }}:</strong>
                                        {{ $item->processor->name }}
                                        <x-status-pill :status="$item->processor->role" class="ms-1" />
                                        @if($item->processed_at)
                                            • {{ $item->processed_at->format('d-m-Y H:i') }}
                                        @endif
                                    </div>
                                @endif

                                @if($item->isBerhasil() && $item->transfer_reference)
                                    <div class="small text-success mb-2">
                                        <i class="bi bi-check-circle me-1"></i>
                                        <strong>{{ __('app.withdrawals.transfer_reference') }}:</strong>
                                        <code>{{ $item->transfer_reference }}</code>
                                    </div>
                                @elseif($item->isDitolak() && $item->rejection_reason)
                                    <div class="small text-danger mb-2">
                                        <i class="bi bi-x-circle me-1"></i>
                                        <strong>{{ __('app.withdrawals.rejection_reason') }}:</strong>
                                        {{ $item->rejection_reason }}
                                    </div>
                                @endif

                                <div class="d-flex justify-content-end">
                                    <a href="{{ route('nasabah.riwayat.withdrawal', $item) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-receipt me-1"></i>{{ __('app.common.receipt') }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($onlineWithdrawals->hasPages())
                        <div class="mt-3 pt-2 border-top">
                            {{ $onlineWithdrawals->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('onlineWithdrawalForm');
    if (!form) {
        return;
    }

    var providersByMethod = @json($providersByMethod);
    var copyByMethod = {
        bank: {
            providerLabel: @json(__('app.withdrawals.provider_name_bank')),
            accountLabel: @json(__('app.withdrawals.account_number_bank')),
            placeholder: @json(__('app.withdrawals.account_placeholder_bank')),
            hint: @json(__('app.withdrawals.account_hint_bank')),
            minLength: 8,
            maxLength: 25
        },
        e_wallet: {
            providerLabel: @json(__('app.withdrawals.provider_name_ewallet')),
            accountLabel: @json(__('app.withdrawals.account_number_ewallet')),
            placeholder: @json(__('app.withdrawals.account_placeholder_ewallet')),
            hint: @json(__('app.withdrawals.account_hint_ewallet')),
            minLength: 10,
            maxLength: 15
        }
    };
    var selectPlaceholder = @json(__('app.withdrawals.provider_select_placeholder'));

    var methodInputs = form.querySelectorAll('input[name="method"]');
    var methodCards = form.querySelectorAll('[data-method-card]');
    var providerLabelEl = document.getElementById('provider_name_label');
    var providerSelect = document.getElementById('provider_name');
    var accountLabelEl = document.getElementById('account_number_label');
    var accountInput = document.getElementById('account_number');
    var accountHintEl = document.getElementById('account_number_hint');

    function setRequiredLabel(labelEl, text) {
        if (!labelEl) {
            return;
        }
        labelEl.textContent = text + ' ';
        var star = document.createElement('span');
        star.className = 'text-danger';
        star.textContent = '*';
        labelEl.appendChild(star);
    }

    function syncMethodUI(method) {
        var meta = copyByMethod[method] || copyByMethod.bank;
        var providers = providersByMethod[method] || [];
        var currentProvider = providerSelect ? providerSelect.value : '';

        methodCards.forEach(function (card) {
            card.classList.toggle('is-selected', card.getAttribute('data-method-card') === method);
        });

        setRequiredLabel(providerLabelEl, meta.providerLabel);
        setRequiredLabel(accountLabelEl, meta.accountLabel);

        if (accountInput) {
            accountInput.placeholder = meta.placeholder;
            accountInput.minLength = meta.minLength;
            accountInput.maxLength = meta.maxLength;
        }

        if (accountHintEl) {
            accountHintEl.textContent = meta.hint;
        }

        if (providerSelect) {
            providerSelect.innerHTML = '';
            var defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = selectPlaceholder;
            providerSelect.appendChild(defaultOpt);

            providers.forEach(function (name) {
                var opt = document.createElement('option');
                opt.value = name;
                opt.textContent = name;
                if (name === currentProvider) {
                    opt.selected = true;
                }
                providerSelect.appendChild(opt);
            });
        }
    }

    methodInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            if (input.checked) {
                syncMethodUI(input.value);
            }
        });
    });

    var checkedInput = form.querySelector('input[name="method"]:checked');
    if (checkedInput) {
        syncMethodUI(checkedInput.value);
    }
});
</script>
@endpush
