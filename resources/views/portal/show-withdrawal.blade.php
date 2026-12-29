@extends('layouts.ui-nasabah')

@section('title', __('app.portal.my_withdrawal_receipt'))

@push('styles')
<style>
    @media print {
        .sk-nasabah-header,
        .sk-footer {
            display: none !important;
        }
    }
</style>
@endpush

@section('hero')
<div class="d-print-none">
    <x-page-hero
        :title="__('app.withdrawals.receipt_title')"
        icon="bi-receipt"
        :breadcrumbs="[
            ['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')],
            ['label' => __('app.portal.transactions_title'), 'url' => route('nasabah.riwayat.index')],
            __('app.deposits.receipt_crumb', ['code' => $withdrawal->code]),
        ]"
    >
        {{ __('app.withdrawals.receipt_subtitle', ['code' => $withdrawal->code, 'name' => $withdrawal->customer?->name ?? '-']) }}

        <x-slot:actions>
            <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>{{ __('app.portal.transactions_title') }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-light btn-sm fw-semibold">
                <i class="bi bi-printer me-1"></i>{{ __('app.deposits.print_receipt') }}
            </button>
        </x-slot:actions>
    </x-page-hero>
</div>
@endsection

@section('content')
<div class="card sk-card shadow-sm mx-auto" style="max-width: 680px;">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold"><i class="bi bi-receipt me-1"></i> {{ __('app.withdrawals.receipt_header') }}</span>
        <code class="text-white fw-bold">{{ $withdrawal->code }}</code>
    </div>
    <div class="card-body p-4">
        <dl class="row mb-0 g-2">
            <dt class="col-sm-5 text-muted">{{ __('app.deposits.tx_code') }}</dt>
            <dd class="col-sm-7"><code class="fw-bold">{{ $withdrawal->code }}</code></dd>

            <dt class="col-sm-5 text-muted">{{ __('app.deposits.tx_time') }}</dt>
            <dd class="col-sm-7">{{ $withdrawal->created_at?->format('d-m-Y H:i:s') }}</dd>

            <dt class="col-sm-5 text-muted">{{ __('app.dashboard.col_customer') }}</dt>
            <dd class="col-sm-7 fw-semibold">{{ $withdrawal->customer?->name }} (<code>{{ $withdrawal->customer?->code }}</code>)</dd>

            <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.method_label') }}</dt>
            <dd class="col-sm-7 fw-semibold">{{ $withdrawal->methodLabel() }}</dd>

            <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.status_label') }}</dt>
            <dd class="col-sm-7"><x-status-pill :status="$withdrawal->status" /></dd>

            @if($withdrawal->isTunai())
                <dt class="col-sm-5 text-muted">{{ __('app.deposits.officer_recorder') }}</dt>
                <dd class="col-sm-7">
                    {{ $withdrawal->officer?->name ?? '-' }}
                    @if($withdrawal->officer?->role)
                        <x-status-pill :status="$withdrawal->officer->role" class="ms-1" />
                    @endif
                </dd>

                @if($withdrawal->processed_at)
                    <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.processed_at') }}</dt>
                    <dd class="col-sm-7">{{ $withdrawal->processed_at->format('d-m-Y H:i:s') }}</dd>
                @endif
            @else
                <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.provider_name') }}</dt>
                <dd class="col-sm-7 fw-semibold">{{ $withdrawal->provider_name }}</dd>

                <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.account_number') }}</dt>
                <dd class="col-sm-7"><code>{{ $withdrawal->maskedAccountNumber() }}</code></dd>

                <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.account_holder') }}</dt>
                <dd class="col-sm-7">{{ $withdrawal->account_holder }}</dd>

                @if($withdrawal->processor)
                    <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.processed_by') }}</dt>
                    <dd class="col-sm-7">
                        {{ $withdrawal->processor->name }}
                        <x-status-pill :status="$withdrawal->processor->role" class="ms-1" />
                    </dd>
                @endif

                @if($withdrawal->processed_at)
                    <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.processed_at') }}</dt>
                    <dd class="col-sm-7">{{ $withdrawal->processed_at->format('d-m-Y H:i:s') }}</dd>
                @endif

                @if($withdrawal->isBerhasil() && $withdrawal->transfer_reference)
                    <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.transfer_reference') }}</dt>
                    <dd class="col-sm-7"><code class="fw-semibold text-success">{{ $withdrawal->transfer_reference }}</code></dd>
                @endif

                @if($withdrawal->isDitolak() && $withdrawal->rejection_reason)
                    <dt class="col-sm-5 text-danger fw-semibold">{{ __('app.withdrawals.rejection_reason') }}</dt>
                    <dd class="col-sm-7 text-danger">{{ $withdrawal->rejection_reason }}</dd>
                @endif
            @endif

            <div class="col-12"><hr class="my-2"></div>

            <dt class="col-sm-5 fs-5 fw-bold">{{ __('app.withdrawals.col_amount') }}</dt>
            <dd class="col-sm-7 fs-5 fw-bold text-danger mb-0">Rp {{ number_format($withdrawal->amount, 2, ',', '.') }}</dd>
        </dl>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between gap-2 d-print-none py-3">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>{{ __('app.portal.transactions_title') }}
            </a>
            <a href="{{ route('nasabah.penarikan.create') }}" class="btn btn-outline-success">
                <i class="bi bi-cash-coin me-1"></i>{{ __('app.nav.withdraw_balance') }}
            </a>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-outline-primary">
            <i class="bi bi-printer me-1"></i>{{ __('app.deposits.print_receipt') }}
        </button>
    </div>
</div>
@endsection
