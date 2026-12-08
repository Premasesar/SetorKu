@extends('layouts.ui-staff')

@section('title', __('app.withdrawals.receipt_title'))

@section('content')
@php($isPetugas = auth()->user()->isPetugas())
@php($routePrefix = $isPetugas ? 'petugas.penarikan' : 'admin.penarikan')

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

            <dt class="col-sm-5 text-muted">{{ __('app.deposits.officer_recorder') }}</dt>
            <dd class="col-sm-7">{{ $withdrawal->officer?->name }}</dd>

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
@endsection
