@extends('layouts.ui-staff')

@section('title', __('app.dashboard.petugas_title'))

@section('content')
<x-page-hero
    :title="__('app.dashboard.petugas_title')"
    icon="bi-clipboard-check"
    :breadcrumbs="[__('app.portal_petugas'), __('app.nav.dashboard')]"
>
    {{ __('app.dashboard.welcome', ['name' => auth()->user()->name]) }}
    <span class="badge badge-petugas ms-1">{{ __('app.roles.petugas') }}</span>

    <x-slot:actions>
        <a href="{{ route('petugas.setoran.create') }}" class="btn btn-success">
            <i class="bi bi-plus-circle"></i> {{ __('app.dashboard.record_deposit') }}
        </a>
        <a href="{{ route('petugas.penarikan.create') }}" class="btn btn-warning">
            <i class="bi bi-arrow-up-circle"></i> {{ __('app.dashboard.record_withdrawal') }}
        </a>
        <a href="{{ route('petugas.penarikan.index', ['status' => \App\Models\Withdrawal::STATUS_MENUNGGU]) }}" class="btn btn-outline-primary">
            <i class="bi bi-hourglass-split"></i> {{ __('app.dashboard.pending_withdrawals_menu') }} ({{ $stats['pending_online_withdrawals_count'] ?? 0 }})
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.today_tasks')"
            :value="$stats['today_pickups']->count()"
            variant="sky"
            icon="bi-truck"
        />
    </div>
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.deposits_recorded_today')"
            :value="$stats['today_deposits_count']"
            :hint="__('app.dashboard.value_prefix') . ': ' . format_rupiah($stats['today_deposits_value'], 2)"
            variant="emerald"
            icon="bi-arrow-down-circle"
        />
    </div>
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.withdrawals_recorded_today')"
            :value="$stats['today_withdrawals_count']"
            :hint="__('app.dashboard.amount_prefix') . ': ' . format_rupiah($stats['today_withdrawals_amount'], 2)"
            variant="rose"
            icon="bi-arrow-up-circle"
        />
    </div>
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.pending_withdrawals_label')"
            :value="$stats['pending_online_withdrawals_count'] ?? 0"
            :hint="__('app.dashboard.amount_prefix') . ': ' . format_rupiah($stats['pending_online_withdrawals_amount'] ?? 0, 2)"
            variant="amber"
            icon="bi-hourglass-split"
        />
    </div>
</div>

@if(($stats['pending_online_withdrawals_count'] ?? 0) > 0)
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <i class="bi bi-hourglass-split me-1"></i>
            <strong>{{ __('app.dashboard.pending_withdrawals_label') }}:</strong>
            {{ __('app.withdrawals.admin_pending_banner', ['count' => $stats['pending_online_withdrawals_count']]) }}
            ({{ format_rupiah($stats['pending_online_withdrawals_amount'] ?? 0, 2) }})
        </div>
        <a href="{{ route('petugas.penarikan.index', ['status' => \App\Models\Withdrawal::STATUS_MENUNGGU]) }}" class="btn btn-sm btn-warning fw-semibold">
            <i class="bi bi-arrow-right-circle me-1"></i>{{ __('app.dashboard.review_pending') }}
        </a>
    </div>
@endif

<div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold"><i class="bi bi-truck"></i> {{ __('app.dashboard.today_tasks_list') }}</span>
        <a href="{{ route('petugas.penjemputan.index') }}" class="btn btn-sm btn-link">{{ __('app.dashboard.all_scheduled_tasks') }}</a>
    </div>
    <div class="card-body">
        @if($stats['today_pickups']->isEmpty())
            <x-empty-state
                icon="bi-truck"
                :message="__('app.dashboard.no_today_tasks')"
                compact
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0 sk-table">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.dashboard.col_customer') }}</th>
                            <th>{{ __('app.pickups.col_address') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['today_pickups'] as $pickup)
                            <tr>
                                <td><code>{{ $pickup->code }}</code></td>
                                <td>{{ $pickup->customer?->name }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($pickup->address, 55) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('petugas.penjemputan.show', $pickup) }}" class="btn btn-sm btn-success">
                                        {!! __('app.dashboard.detail_and_record') !!}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none">
                @foreach($stats['today_pickups'] as $pickup)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <code>{{ $pickup->code }}</code>
                            @if($pickup->route_sequence !== null)
                                <span class="badge bg-success">#{{ $pickup->route_sequence }}</span>
                            @endif
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.dashboard.col_customer') }}</span>
                            <span class="sk-mobile-card__value">{{ $pickup->customer?->name }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_address') }}</span>
                            <span class="sk-mobile-card__value">{{ \Illuminate\Support\Str::limit($pickup->address, 55) }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route('petugas.penjemputan.show', $pickup) }}" class="btn btn-sm btn-success w-100">
                                {!! __('app.dashboard.detail_and_record') !!}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
