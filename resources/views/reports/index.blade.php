@extends('layouts.ui-staff')

@section('title', __('app.reports.title'))

@section('content')
@php
    $months = trans('app.months');
    $periodText = ($months[$month] ?? $month) . ' ' . $year;
@endphp

<x-page-hero
    :title="__('app.reports.title')"
    :subtitle="__('app.reports.subtitle', ['period' => $periodText])"
    icon="bi-journal-text"
    :breadcrumbs="[__('app.portal_admin'), __('app.reports.title')]"
>
    <x-slot:actions>
        <a href="{{ route('admin.dampak.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-bar-chart-line"></i> {{ __('app.reports.impact_btn') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card sk-card shadow-sm mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="month" class="form-label fw-semibold mb-1">{{ __('app.reports.field_month') }}</label>
                <select id="month" name="month" class="form-select">
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}" @selected($month === (int) $mNum)>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="year" class="form-label fw-semibold mb-1">{{ __('app.reports.field_year') }}</label>
                <input type="number" id="year" name="year" min="2020" max="2100" value="{{ $year }}" class="form-control">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> {{ __('app.reports.show_btn') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- (1) Rekap Setoran per Jenis Sampah --}}
<div class="card sk-card shadow-sm mb-4">
    <div class="card-header fw-semibold py-3">
        <i class="bi bi-arrow-down-circle text-success me-1"></i> {{ __('app.reports.section_deposits', ['period' => $periodText]) }}
    </div>
    <div class="card-body p-3 p-md-4">
        <div class="table-responsive d-none d-md-block">
            <table class="table sk-table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('app.pickups.col_waste_type') }}</th>
                        <th>{{ __('app.waste_types.col_unit') }}</th>
                        <th class="text-end">{{ __('app.reports.col_tx_count') }}</th>
                        <th class="text-end">{{ __('app.reports.col_total_weight') }}</th>
                        <th class="text-end">{{ __('app.reports.col_total_value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['deposits_by_waste_type'] as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row->name }}</td>
                            <td>{{ $row->unit }}</td>
                            <td class="text-end">{{ number_format($row->transactions_count, 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($row->total_weight, 3, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($row->total_value, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">{{ __('app.reports.no_waste_types') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2">{{ __('app.common.total') }}</td>
                        <td class="text-end">{{ number_format($report['deposit_totals']['transactions_count'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($report['deposit_totals']['total_weight'], 3, ',', '.') }}</td>
                        <td class="text-end text-success">Rp {{ number_format($report['deposit_totals']['total_value'], 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Mobile Card View (<768px) --}}
        <div class="sk-mobile-list d-md-none">
            @forelse($report['deposits_by_waste_type'] as $row)
                <div class="sk-mobile-card">
                    <div class="sk-mobile-card__head">
                        <span class="fw-bold">{{ $row->name }}</span>
                        <span class="badge bg-body-tertiary text-body border">{{ $row->unit }}</span>
                    </div>
                    <div class="sk-mobile-card__row">
                        <span class="sk-mobile-card__label">{{ __('app.reports.col_tx_count') }}</span>
                        <span class="sk-mobile-card__value">{{ number_format($row->transactions_count, 0, ',', '.') }}</span>
                    </div>
                    <div class="sk-mobile-card__row">
                        <span class="sk-mobile-card__label">{{ __('app.reports.col_total_weight') }}</span>
                        <span class="sk-mobile-card__value">{{ number_format($row->total_weight, 3, ',', '.') }}</span>
                    </div>
                    <div class="sk-mobile-card__row">
                        <span class="sk-mobile-card__label">{{ __('app.reports.col_total_value') }}</span>
                        <span class="sk-mobile-card__value fw-semibold text-success">Rp {{ number_format($row->total_value, 2, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-3">{{ __('app.reports.no_waste_types') }}</div>
            @endforelse

            <div class="sk-mobile-card bg-body-tertiary">
                <div class="sk-mobile-card__head">
                    <span class="fw-bold">{{ __('app.common.total') }}</span>
                    <span class="fw-bold text-success">Rp {{ number_format($report['deposit_totals']['total_value'], 2, ',', '.') }}</span>
                </div>
                <div class="sk-mobile-card__row">
                    <span class="sk-mobile-card__label">{{ __('app.reports.total_tx') }}</span>
                    <span class="sk-mobile-card__value fw-semibold">{{ number_format($report['deposit_totals']['transactions_count'], 0, ',', '.') }}</span>
                </div>
                <div class="sk-mobile-card__row">
                    <span class="sk-mobile-card__label">{{ __('app.reports.col_total_weight') }}</span>
                    <span class="sk-mobile-card__value fw-semibold">{{ number_format($report['deposit_totals']['total_weight'], 3, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- (2) Rekap Penarikan --}}
    <div class="col-lg-6">
        <div class="card sk-card shadow-sm h-100">
            <div class="card-header fw-semibold py-3">
                <i class="bi bi-arrow-up-circle text-danger me-1"></i> {{ __('app.reports.section_withdrawals', ['period' => $periodText]) }}
            </div>
            <div class="card-body p-3 p-md-4">
                <table class="table sk-table table-bordered align-middle mb-0">
                    <tbody>
                        <tr>
                            <th>{{ __('app.reports.withdrawal_tx_count') }}</th>
                            <td class="text-end fw-semibold">{{ number_format($report['withdrawal_summary']['transactions_count'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('app.reports.withdrawal_total_amount') }}</th>
                            <td class="text-end fw-bold text-danger">Rp {{ number_format($report['withdrawal_summary']['total_amount'], 2, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('app.reports.withdrawal_pending_count') }}</th>
                            <td class="text-end fw-semibold text-warning-emphasis">{{ number_format($report['withdrawal_summary']['pending_count'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('app.reports.withdrawal_pending_amount') }}</th>
                            <td class="text-end fw-semibold text-warning-emphasis">Rp {{ number_format($report['withdrawal_summary']['pending_amount'] ?? 0, 2, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
                <small class="text-muted d-block mt-2">{{ __('app.reports.withdrawal_note_processed_at') }}</small>
            </div>
        </div>
    </div>

    {{-- (3) Rekap Penjemputan per Status --}}
    <div class="col-lg-6">
        <div class="card sk-card shadow-sm h-100">
            <div class="card-header fw-semibold py-3">
                <i class="bi bi-truck text-success me-1"></i> {{ __('app.reports.section_pickups', ['period' => $periodText]) }}
            </div>
            <div class="card-body p-3 p-md-4">
                <table class="table sk-table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.common.status') }}</th>
                            <th class="text-end">{{ __('app.reports.col_count') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['pickups_by_status'] as $item)
                            <tr>
                                <td><span class="badge {{ $item->badge_class }}">{{ $item->label }}</span></td>
                                <td class="text-end">{{ number_format($item->count, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td>{{ __('app.reports.total_requests') }}</td>
                            <td class="text-end">{{ number_format($report['pickup_total'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
