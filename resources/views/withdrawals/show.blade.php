@extends('layouts.ui-staff')

@section('title', __('app.withdrawals.receipt_title'))

@section('content')
@php
    $isPetugas = auth()->user()->isPetugas();
    $routePrefix = $isPetugas ? 'petugas.penarikan' : 'admin.penarikan';
@endphp

<nav aria-label="breadcrumb" class="d-print-none mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.index') }}">{{ __('app.withdrawals.title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('app.deposits.receipt_crumb', ['code' => $withdrawal->code]) }}</li>
    </ol>
</nav>

<div class="d-print-none">
    <x-page-hero
        :title="__('app.withdrawals.receipt_title')"
        :subtitle="__('app.withdrawals.receipt_subtitle', ['code' => $withdrawal->code, 'name' => $withdrawal->customer?->name ?? '-'])"
        icon="bi-receipt"
    >
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> {{ __('app.withdrawals.title') }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer"></i> {{ __('app.deposits.print_receipt') }}
            </button>
        </x-slot:actions>
    </x-page-hero>
</div>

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
                <dd class="col-sm-7">
                    <code>{{ $withdrawal->isMenunggu() ? $withdrawal->account_number : $withdrawal->maskedAccountNumber() }}</code>
                </dd>

                <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.account_holder') }}</dt>
                <dd class="col-sm-7">{{ $withdrawal->account_holder }}</dd>

                <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.requested_by') }}</dt>
                <dd class="col-sm-7">{{ $withdrawal->requester?->name ?? $withdrawal->customer?->name ?? '-' }}</dd>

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
            <dd class="col-sm-7 fs-5 fw-bold text-danger">Rp {{ number_format($withdrawal->amount, 2, ',', '.') }}</dd>

            <dt class="col-sm-5 text-muted">{{ __('app.withdrawals.final_balance') }}</dt>
            <dd class="col-sm-7 fw-semibold text-success mb-0">Rp {{ number_format($withdrawal->customer?->balance ?? 0, 2, ',', '.') }}</dd>
        </dl>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between gap-2 d-print-none py-3">
        <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> {{ __('app.withdrawals.title') }}
        </a>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer"></i> {{ __('app.deposits.print_receipt') }}
            </button>
            @if($isPetugas)
                <a href="{{ route('petugas.penarikan.create') }}" class="btn btn-success">
                    <i class="bi bi-plus-circle"></i> {{ __('app.withdrawals.record_new') }}
                </a>
            @endif
        </div>
    </div>
</div>

@if($withdrawal->isOnline() && $withdrawal->isMenunggu())
    <div class="card sk-card shadow-sm mx-auto mt-4 d-print-none" style="max-width: 680px;">
        <div class="card-header fw-semibold py-3">
            <i class="bi bi-shield-check text-success me-1"></i> {{ __('app.withdrawals.admin_process_title') }}
        </div>
        <div class="card-body p-4">
            @if(! ($withdrawal->customer?->is_active ?? false))
                <div class="alert alert-info small mb-3">
                    <i class="bi bi-info-circle me-1"></i>{{ __('app.withdrawals.inactive_customer_processing_note') }}
                </div>
            @endif

            <div class="alert alert-warning small mb-3">
                <i class="bi bi-person-badge me-1"></i>{{ __('app.withdrawals.admin_match_holder_warning', ['name' => $withdrawal->account_holder ?? $withdrawal->customer?->name ?? '-']) }}
            </div>

            @if($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h6 class="fw-bold text-success mb-2">
                            <i class="bi bi-check-circle me-1"></i>{{ __('app.withdrawals.approve_title') }}
                        </h6>
                        <form method="POST"
                              action="{{ route($routePrefix . '.approve', $withdrawal) }}"
                              onsubmit="return confirm('{{ __('app.withdrawals.approve_confirm', ['amount' => format_rupiah($withdrawal->amount, 2)]) }}')">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="transfer_reference" class="form-label small fw-semibold">
                                    {{ __('app.withdrawals.transfer_reference') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       id="transfer_reference"
                                       name="transfer_reference"
                                       value="{{ old('transfer_reference') }}"
                                       class="form-control @error('transfer_reference') is-invalid @enderror"
                                       placeholder="{{ __('app.withdrawals.transfer_reference_placeholder') }}"
                                       maxlength="120"
                                       required>
                                @error('transfer_reference')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-success w-100 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i>{{ __('app.withdrawals.approve_btn') }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h6 class="fw-bold text-danger mb-2">
                            <i class="bi bi-x-circle me-1"></i>{{ __('app.withdrawals.reject_title') }}
                        </h6>
                        <form method="POST"
                              action="{{ route($routePrefix . '.reject', $withdrawal) }}"
                              onsubmit="return confirm('{{ __('app.withdrawals.reject_confirm', ['amount' => format_rupiah($withdrawal->amount, 2)]) }}')">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="rejection_reason" class="form-label small fw-semibold">
                                    {{ __('app.withdrawals.rejection_reason') }} <span class="text-danger">*</span>
                                </label>
                                <textarea id="rejection_reason"
                                          name="rejection_reason"
                                          rows="3"
                                          class="form-control @error('rejection_reason') is-invalid @enderror"
                                          placeholder="{{ __('app.withdrawals.rejection_reason_placeholder') }}"
                                          maxlength="1000"
                                          required>{{ old('rejection_reason') }}</textarea>
                                @error('rejection_reason')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-outline-danger w-100 fw-semibold">
                                <i class="bi bi-x-octagon me-1"></i>{{ __('app.withdrawals.reject_btn') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
