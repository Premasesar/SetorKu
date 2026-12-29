@extends('layouts.ui-nasabah')

@section('title', __('app.portal.transactions_title'))

@section('hero')
<x-page-hero
    :title="__('app.portal.transactions_hero_title')"
    icon="bi-clock-history"
    :breadcrumbs="[['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')], __('app.portal.transactions_title')]"
    :badge="__('app.portal.transactions_badge', ['balance' => 'Rp ' . number_format($customer->balance, 2, ',', '.')])"
>
    {{ __('app.portal.transactions_subtitle', [
        'name' => $customer->name,
        'code' => $customer->code,
        'balance' => 'Rp ' . number_format($customer->balance, 2, ',', '.'),
    ]) }}
</x-page-hero>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-list-ul me-2 text-success"></i>{{ __('app.portal.transactions_list_heading') }}
        </h2>
        <form method="GET" action="{{ route('nasabah.riwayat.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="type" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()" aria-label="{{ __('app.portal.filter_type_aria') }}">
                <option value="all" @selected($type === 'all')>{{ __('app.portal.filter_all') }}</option>
                <option value="setoran" @selected($type === 'setoran')>{{ __('app.portal.filter_deposits') }}</option>
                <option value="penarikan" @selected($type === 'penarikan')>{{ __('app.portal.filter_withdrawals') }}</option>
            </select>
            @if($type !== 'all')
                <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('app.common.reset') }}</a>
            @endif
        </form>
    </div>

    <div class="card-body">
        @if($transactions->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                :message="__('app.portal.transactions_empty')"
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.dashboard.col_time') }}</th>
                            <th>{{ __('app.dashboard.col_type') }}</th>
                            <th>{{ __('app.dashboard.col_description') }}</th>
                            <th>{{ __('app.pickups.col_officer') }}</th>
                            <th class="text-end">{{ __('app.dashboard.col_amount') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $tx)
                            <tr>
                                <td><code>{{ $tx->code }}</code></td>
                                <td>{{ $tx->transacted_at?->format('d-m-Y H:i:s') }}</td>
                                <td>
                                    @if($tx->type === 'setoran')
                                        <x-status-pill status="setoran" :label="__('app.status.setoran')" />
                                    @else
                                        <x-status-pill status="penarikan" :label="__('app.status.penarikan')" />
                                    @endif
                                </td>
                                <td>
                                    @if($tx->type === 'setoran')
                                        {{ $tx->waste_type_name }} — {{ number_format($tx->weight, 3, ',', '.') }} {{ $tx->waste_unit }}
                                        @ Rp {{ number_format($tx->price_per_unit, 2, ',', '.') }}
                                        @if(!empty($tx->pickup_code))
                                            <br><span class="badge bg-info text-dark mt-1">{{ __('app.deposits.from_pickup', ['code' => $tx->pickup_code]) }}</span>
                                        @endif
                                    @else
                                        @php
                                            $wMethod = $tx->withdrawal_method ?? 'tunai';
                                            $wStatus = $tx->withdrawal_status ?? 'berhasil';
                                        @endphp
                                        <div>
                                            {{ __('app.withdrawals.methods.' . $wMethod) }}
                                            @if($wMethod !== 'tunai' && !empty($tx->provider_name))
                                                — {{ $tx->provider_name }}
                                                @if(!empty($tx->masked_account_number))
                                                    <span class="text-muted">({{ $tx->masked_account_number }})</span>
                                                @endif
                                            @endif
                                            <x-status-pill :status="$wStatus" class="ms-1" />
                                        </div>
                                        @if($wStatus === 'berhasil' && !empty($tx->transfer_reference))
                                            <small class="text-success d-block mt-1">
                                                <i class="bi bi-check-circle me-1"></i>{{ __('app.withdrawals.transfer_reference') }}: <code>{{ $tx->transfer_reference }}</code>
                                            </small>
                                        @elseif($wStatus === 'ditolak' && !empty($tx->rejection_reason))
                                            <small class="text-danger d-block mt-1">
                                                <i class="bi bi-x-circle me-1"></i>{{ __('app.withdrawals.rejection_reason') }}: {{ $tx->rejection_reason }}
                                            </small>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($tx->officer_name))
                                        {{ $tx->officer_name }}
                                    @elseif(!empty($tx->processor_name))
                                        {{ $tx->processor_name }}
                                        @if(!empty($tx->processor_role))
                                            <x-status-pill :status="$tx->processor_role" class="ms-1" />
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-end fw-semibold {{ $tx->type === 'setoran' ? 'text-success' : 'text-danger' }}">
                                    {{ $tx->type === 'setoran' ? '+' : '-' }} Rp {{ number_format($tx->amount, 2, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    @if($tx->type === 'setoran')
                                        <a href="{{ route('nasabah.riwayat.deposit', $tx->record_id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-receipt me-1"></i>{{ __('app.common.receipt') }}
                                        </a>
                                    @else
                                        <a href="{{ route('nasabah.riwayat.withdrawal', $tx->record_id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-receipt me-1"></i>{{ __('app.common.receipt') }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-2">
                @foreach($transactions as $tx)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                <code>{{ $tx->code }}</code>
                            </div>
                            @if($tx->type === 'setoran')
                                <x-status-pill status="setoran" :label="__('app.status.setoran')" />
                            @else
                                <x-status-pill status="penarikan" :label="__('app.status.penarikan')" />
                            @endif
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.dashboard.col_time') }}</span>
                            <span class="sk-mobile-card__value">{{ $tx->transacted_at?->format('d-m-Y H:i:s') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.dashboard.col_description') }}</span>
                            <span class="sk-mobile-card__value">
                                @if($tx->type === 'setoran')
                                    {{ $tx->waste_type_name }} — {{ number_format($tx->weight, 3, ',', '.') }} {{ $tx->waste_unit }}
                                    @ Rp {{ number_format($tx->price_per_unit, 2, ',', '.') }}
                                    @if(!empty($tx->pickup_code))
                                        <span class="badge bg-info text-dark d-inline-block mt-1">{{ __('app.deposits.from_pickup', ['code' => $tx->pickup_code]) }}</span>
                                    @endif
                                @else
                                    @php
                                        $wMethod = $tx->withdrawal_method ?? 'tunai';
                                        $wStatus = $tx->withdrawal_status ?? 'berhasil';
                                    @endphp
                                    <div>
                                        {{ __('app.withdrawals.methods.' . $wMethod) }}
                                        @if($wMethod !== 'tunai' && !empty($tx->provider_name))
                                            — {{ $tx->provider_name }}
                                            @if(!empty($tx->masked_account_number))
                                                <span class="text-muted">({{ $tx->masked_account_number }})</span>
                                            @endif
                                        @endif
                                    </div>
                                    <div class="mt-1">
                                        <x-status-pill :status="$wStatus" />
                                    </div>
                                    @if($wStatus === 'berhasil' && !empty($tx->transfer_reference))
                                        <small class="text-success d-block mt-1">
                                            {{ __('app.withdrawals.transfer_reference') }}: <code>{{ $tx->transfer_reference }}</code>
                                        </small>
                                    @elseif($wStatus === 'ditolak' && !empty($tx->rejection_reason))
                                        <small class="text-danger d-block mt-1">
                                            {{ __('app.withdrawals.rejection_reason') }}: {{ $tx->rejection_reason }}
                                        </small>
                                    @endif
                                @endif
                            </span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_officer') }}</span>
                            <span class="sk-mobile-card__value">
                                @if(!empty($tx->officer_name))
                                    {{ $tx->officer_name }}
                                @elseif(!empty($tx->processor_name))
                                    {{ $tx->processor_name }}
                                    @if(!empty($tx->processor_role))
                                        <x-status-pill :status="$tx->processor_role" class="ms-1" />
                                    @endif
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.dashboard.col_amount') }}</span>
                            <span class="sk-mobile-card__value fw-semibold {{ $tx->type === 'setoran' ? 'text-success' : 'text-danger' }}">
                                {{ $tx->type === 'setoran' ? '+' : '-' }} Rp {{ number_format($tx->amount, 2, ',', '.') }}
                            </span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            @if($tx->type === 'setoran')
                                <a href="{{ route('nasabah.riwayat.deposit', $tx->record_id) }}" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="bi bi-receipt me-1"></i>{{ __('app.common.receipt') }}
                                </a>
                            @else
                                <a href="{{ route('nasabah.riwayat.withdrawal', $tx->record_id) }}" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="bi bi-receipt me-1"></i>{{ __('app.common.receipt') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if($transactions->hasPages())
                <div class="mt-3 pt-2 border-top">
                    {{ $transactions->links() }}
                </div>
            @else
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                    <small class="text-muted">
                        {{ __('app.pagination.showing') }} {{ $transactions->firstItem() }}&ndash;{{ $transactions->lastItem() }} {{ __('app.pagination.of') }} {{ number_format($transactions->total(), 0, ',', '.') }} {{ __('app.pagination.items.transactions') }}
                    </small>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
