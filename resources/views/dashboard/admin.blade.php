@extends('layouts.ui-staff')

@section('title', __('app.dashboard.admin_title'))

@section('hero')
    <x-page-hero
        :title="__('app.dashboard.admin_title')"
        icon="bi-speedometer2"
        :breadcrumbs="[['label' => __('app.portal_admin')], ['label' => __('app.nav.dashboard')]]"
    >
        {{ __('app.dashboard.welcome', ['name' => auth()->user()->name]) }}
        <span class="badge badge-admin ms-1">{{ __('app.roles.admin') }}</span>

        <x-slot:actions>
            <a href="{{ route('admin.laporan.index') }}" class="btn btn-outline-success">
                <i class="bi bi-journal-text"></i> {{ __('app.dashboard.open_monthly_report') }}
            </a>
        </x-slot:actions>
    </x-page-hero>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.active_customers')"
            :value="format_angka($stats['active_customers_count'], 0)"
            icon="bi-people"
            variant="violet"
            :accent="true"
        />
    </div>
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.total_customer_balance')"
            :value="format_rupiah($stats['total_customer_balance'], 2)"
            icon="bi-wallet2"
            variant="emerald"
            :accent="true"
            :compact="true"
        />
    </div>
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.deposits_this_month') . ' (' . $stats['month_deposits']['count'] . ' trx)'"
            :value="format_rupiah($stats['month_deposits']['total_value'], 2)"
            :hint="__('app.dashboard.total_weight') . ': ' . format_angka($stats['month_deposits']['total_weight'], 3) . ' kg'"
            icon="bi-arrow-down-circle"
            variant="sky"
            :compact="true"
        />
    </div>
    <div class="col-md-3">
        <x-stat-card
            :label="__('app.dashboard.withdrawals_this_month') . ' (' . $stats['month_withdrawals']['count'] . ' trx)'"
            :value="format_rupiah($stats['month_withdrawals']['total_amount'], 2)"
            :hint="($stats['pending_withdrawals']['count'] ?? 0) > 0 ? __('app.withdrawals.pending_hint', ['count' => $stats['pending_withdrawals']['count'], 'amount' => format_rupiah($stats['pending_withdrawals']['total_amount'], 2)]) : null"
            icon="bi-arrow-up-circle"
            variant="rose"
            :compact="true"
        />
    </div>
</div>

@if(($stats['pending_withdrawals']['count'] ?? 0) > 0)
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <i class="bi bi-hourglass-split me-1"></i>
            <strong>{{ __('app.dashboard.pending_withdrawals_label') }}:</strong>
            {{ __('app.withdrawals.admin_pending_banner', ['count' => $stats['pending_withdrawals']['count']]) }}
            ({{ format_rupiah($stats['pending_withdrawals']['total_amount'], 2) }})
        </div>
        <a href="{{ route('admin.penarikan.index', ['status' => \App\Models\Withdrawal::STATUS_MENUNGGU]) }}" class="btn btn-sm btn-warning fw-semibold">
            <i class="bi bi-arrow-right-circle me-1"></i>{{ __('app.dashboard.review_pending') }}
        </a>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-semibold"><i class="bi bi-truck text-success me-1"></i> {{ __('app.dashboard.pickup_summary') }}</div>
            <div class="card-body">
                <div class="row g-2 text-center">
                    @foreach(\App\Enums\PickupStatus::cases() as $case)
                        <div class="col-6">
                            <div class="sk-status-tile">
                                <div class="mb-1">
                                    <x-status-pill :status="$case" :label="$case->label()" />
                                </div>
                                <h4 class="fw-bold mb-0">{{ $stats['pickups_by_status'][$case->value] ?? 0 }}</h4>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    <i class="bi bi-calendar-event text-success me-1"></i> {{ __('app.dashboard.today_scheduled_pickups') }} ({{ $stats['today_scheduled_pickups']->count() }})
                </span>
                <a href="{{ route('admin.penjemputan.index', ['status' => 'terjadwal', 'date' => now()->toDateString()]) }}" class="btn btn-sm btn-link">{{ __('app.common.view_all') }}</a>
            </div>
            <div class="card-body">
                @if($stats['today_scheduled_pickups']->isEmpty())
                    <x-empty-state
                        icon="bi-calendar-check"
                        :message="__('app.dashboard.no_today_pickups')"
                        :compact="true"
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('app.pickups.col_code') }}</th>
                                    <th>{{ __('app.dashboard.col_customer') }}</th>
                                    <th>{{ __('app.pickups.col_officer') }}</th>
                                    <th class="text-end">{{ __('app.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stats['today_scheduled_pickups'] as $pickup)
                                    <tr>
                                        <td><code>{{ $pickup->code }}</code></td>
                                        <td>{{ $pickup->customer?->name }}</td>
                                        <td>{{ $pickup->officer?->name ?? '-' }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.penjemputan.show', $pickup) }}" class="btn btn-sm btn-outline-primary">{{ __('app.common.detail') }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
