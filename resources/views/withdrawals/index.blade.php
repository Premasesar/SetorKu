@extends('layouts.ui-staff')

@section('title', __('app.withdrawals.title'))

@section('content')
@php
    $isPetugas = auth()->user()->isPetugas();
    $routePrefix = $isPetugas ? 'petugas.penarikan' : 'admin.penarikan';
    $portalLabel = $isPetugas ? __('app.portal_petugas') : __('app.portal_admin');
@endphp

<x-page-hero
    :title="__('app.withdrawals.hero_title')"
    :subtitle="__('app.withdrawals.subtitle')"
    icon="bi-arrow-up-circle"
    :breadcrumbs="[$portalLabel, __('app.withdrawals.title')]"
>
    @if($isPetugas)
        <x-slot:actions>
            <a href="{{ route('petugas.penarikan.create') }}" class="btn btn-success">
                <i class="bi bi-plus-circle"></i> {{ __('app.withdrawals.record_new') }}
            </a>
        </x-slot:actions>
    @endif
</x-page-hero>

<div class="card sk-card shadow-sm">
    <div class="card-body p-3 p-md-4">
        @if(($pendingOnlineCount ?? 0) > 0)
            <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <i class="bi bi-hourglass-split me-1"></i>
                    {{ __('app.withdrawals.admin_pending_banner', ['count' => $pendingOnlineCount]) }}
                </div>
                <a href="{{ route($routePrefix . '.index', ['status' => \App\Models\Withdrawal::STATUS_MENUNGGU]) }}" class="btn btn-sm btn-warning">
                    {{ __('app.withdrawals.statuses.menunggu') }} ({{ $pendingOnlineCount }})
                </a>
            </div>
        @endif

        <x-table-toolbar
            :action="route($routePrefix . '.index')"
            search-name="q"
            :search-value="$search"
            :placeholder="__('app.withdrawals.search_placeholder')"
            :submit-label="__('app.common.search')"
            :reset-url="($search !== '' || ($status ?? '') !== '') ? route($routePrefix . '.index') : null"
            :reset-label="__('app.common.reset')"
            class="mb-3"
        >
            <select name="status" class="form-select" aria-label="{{ __('app.withdrawals.status_label') }}">
                <option value="">{{ __('app.withdrawals.filter_all_status') }}</option>
                @foreach(\App\Models\Withdrawal::STATUSES as $st)
                    <option value="{{ $st }}" {{ ($status ?? '') === $st ? 'selected' : '' }}>
                        {{ __('app.withdrawals.statuses.' . $st) }}
                    </option>
                @endforeach
            </select>
        </x-table-toolbar>

        @if($withdrawals->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                :message="__('app.withdrawals.empty')"
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table sk-table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.dashboard.col_time') }}</th>
                            <th>{{ __('app.dashboard.col_customer') }}</th>
                            <th>{{ __('app.withdrawals.col_method') }}</th>
                            <th>{{ __('app.withdrawals.col_destination') }}</th>
                            <th>{{ __('app.withdrawals.col_status') }}</th>
                            <th class="text-end">{{ __('app.withdrawals.col_amount') }}</th>
                            <th>{{ __('app.pickups.col_officer') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($withdrawals as $withdrawal)
                            <tr>
                                <td><code>{{ $withdrawal->code }}</code></td>
                                <td>{{ $withdrawal->created_at?->format('d-m-Y H:i') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $withdrawal->customer?->name }}</span>
                                    <br><small class="text-muted">{{ $withdrawal->customer?->code }}</small>
                                </td>
                                <td>{{ $withdrawal->methodLabel() }}</td>
                                <td>
                                    @if($withdrawal->isOnline())
                                        <span class="fw-semibold">{{ $withdrawal->provider_name }}</span>
                                        <br><small class="text-muted"><code>{{ $withdrawal->maskedAccountNumber() }}</code></small>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td><x-status-pill :status="$withdrawal->status" /></td>
                                <td class="text-end fw-semibold text-danger">Rp {{ number_format($withdrawal->amount, 2, ',', '.') }}</td>
                                <td>
                                    @php
                                        $handler = $withdrawal->officer ?? $withdrawal->processor;
                                    @endphp
                                    @if($handler)
                                        {{ $handler->name }}
                                        <x-status-pill :status="$handler->role" class="ms-1" />
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route($routePrefix . '.show', $withdrawal) }}" class="btn btn-sm btn-outline-primary">
                                        {{ $withdrawal->isOnline() && $withdrawal->isMenunggu() ? __('app.withdrawals.process_btn') : __('app.common.receipt') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card View (<768px) --}}
            <div class="d-md-none d-flex flex-column gap-3">
                @foreach($withdrawals as $withdrawal)
                    <div class="card border shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <code>{{ $withdrawal->code }}</code>
                                    <span class="ms-1"><x-status-pill :status="$withdrawal->status" /></span>
                                    <div class="fw-bold mt-1">{{ $withdrawal->customer?->name }}</div>
                                    <small class="text-muted">{{ $withdrawal->customer?->code }}</small>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block">{{ $withdrawal->created_at?->format('d-m-Y H:i') }}</small>
                                    <span class="fw-bold text-danger">Rp {{ number_format($withdrawal->amount, 2, ',', '.') }}</span>
                                </div>
                            </div>
                            <div class="small text-muted mb-2">
                                <div><strong>{{ __('app.withdrawals.col_method') }}:</strong> {{ $withdrawal->methodLabel() }}</div>
                                @if($withdrawal->isOnline())
                                    <div><strong>{{ __('app.withdrawals.col_destination') }}:</strong> {{ $withdrawal->provider_name }} (<code>{{ $withdrawal->maskedAccountNumber() }}</code>)</div>
                                @endif
                                @php
                                    $handler = $withdrawal->officer ?? $withdrawal->processor;
                                @endphp
                                <div>
                                    <strong>{{ __('app.pickups.col_officer') }}:</strong>
                                    @if($handler)
                                        {{ $handler->name }}
                                        <x-status-pill :status="$handler->role" class="ms-1" />
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex justify-content-end">
                                <a href="{{ route($routePrefix . '.show', $withdrawal) }}" class="btn btn-sm btn-outline-primary">
                                    {{ $withdrawal->isOnline() && $withdrawal->isMenunggu() ? __('app.withdrawals.process_btn') : __('app.common.receipt') }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                <small class="text-muted">
                    {{ __('app.pagination.showing') }} {{ $withdrawals->firstItem() }}–{{ $withdrawals->lastItem() }} {{ __('app.pagination.of') }} {{ $withdrawals->total() }} {{ __('app.pagination.items.withdrawals') }}
                </small>
                {{ $withdrawals->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
