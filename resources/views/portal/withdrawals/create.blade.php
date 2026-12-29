@extends('layouts.ui-nasabah')

@section('title', __('app.withdrawals.online_page_title'))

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

                <form method="POST" action="{{ route('nasabah.penarikan.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('app.withdrawals.method_label') }} <span class="text-danger">*</span></label>
                        @php
                            $selectedMethod = old('method', 'bank');
                        @endphp
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="border rounded p-2 d-flex align-items-center gap-2 cursor-pointer {{ $selectedMethod === 'bank' ? 'border-success bg-success bg-opacity-10' : '' }}">
                                    <input type="radio"
                                           name="method"
                                           value="bank"
                                           class="form-check-input mt-0"
                                           {{ $selectedMethod === 'bank' ? 'checked' : '' }}
                                           {{ $canWithdrawOnline ? '' : 'disabled' }}>
                                    <span class="small fw-semibold"><i class="bi bi-bank me-1"></i>{{ __('app.withdrawals.methods.bank') }}</span>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="border rounded p-2 d-flex align-items-center gap-2 cursor-pointer {{ $selectedMethod === 'e_wallet' ? 'border-success bg-success bg-opacity-10' : '' }}">
                                    <input type="radio"
                                           name="method"
                                           value="e_wallet"
                                           class="form-check-input mt-0"
                                           {{ $selectedMethod === 'e_wallet' ? 'checked' : '' }}
                                           {{ $canWithdrawOnline ? '' : 'disabled' }}>
                                    <span class="small fw-semibold"><i class="bi bi-phone me-1"></i>{{ __('app.withdrawals.methods.e_wallet') }}</span>
                                </label>
                            </div>
                        </div>
                        @error('method')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="provider_name" class="form-label fw-semibold">
                            {{ __('app.withdrawals.provider_name') }} <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="provider_name"
                               name="provider_name"
                               value="{{ old('provider_name') }}"
                               class="form-control @error('provider_name') is-invalid @enderror"
                               placeholder="{{ __('app.withdrawals.provider_placeholder') }}"
                               maxlength="100"
                               required
                               {{ $canWithdrawOnline ? '' : 'disabled' }}>
                        @error('provider_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="account_number" class="form-label fw-semibold">
                            {{ __('app.withdrawals.account_number') }} <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="account_number"
                               name="account_number"
                               value="{{ old('account_number') }}"
                               class="form-control @error('account_number') is-invalid @enderror"
                               placeholder="{{ __('app.withdrawals.account_placeholder') }}"
                               minlength="5"
                               maxlength="50"
                               required
                               {{ $canWithdrawOnline ? '' : 'disabled' }}>
                        @error('account_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="account_holder" class="form-label fw-semibold">
                            {{ __('app.withdrawals.account_holder') }} <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="account_holder"
                               name="account_holder"
                               value="{{ old('account_holder', $customer->name) }}"
                               class="form-control @error('account_holder') is-invalid @enderror"
                               placeholder="{{ __('app.withdrawals.account_holder_placeholder') }}"
                               maxlength="150"
                               required
                               {{ $canWithdrawOnline ? '' : 'disabled' }}>
                        @error('account_holder')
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
                               required
                               {{ $canWithdrawOnline ? '' : 'disabled' }}>
                        <div class="form-text">
                            {{ __('app.withdrawals.min_amount_info', ['min' => format_rupiah($minOnlineAmount, 0)]) }}
                        </div>
                        @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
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
