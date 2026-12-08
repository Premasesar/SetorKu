@extends('layouts.ui-staff')

@section('title', __('app.deposits.title'))

@section('content')
@php($isPetugas = auth()->user()->isPetugas())
@php($routePrefix = $isPetugas ? 'petugas.setoran' : 'admin.setoran')
@php($portalLabel = $isPetugas ? __('app.portal_petugas') : __('app.portal_admin'))

<x-page-hero
    :title="__('app.deposits.title')"
    :subtitle="__('app.deposits.subtitle')"
    icon="bi-arrow-down-circle"
    :breadcrumbs="[$portalLabel, __('app.deposits.title')]"
>
    @if($isPetugas)
        <x-slot:actions>
            <a href="{{ route('petugas.setoran.create') }}" class="btn btn-success">
                <i class="bi bi-plus-circle"></i> {{ __('app.deposits.record_new') }}
            </a>
        </x-slot:actions>
    @endif
</x-page-hero>

<div class="card shadow-sm">
    <div class="card-body">
        <x-table-toolbar
            :action="route($routePrefix . '.index')"
            search-name="q"
            :search-value="$search"
            :placeholder="__('app.deposits.search_placeholder')"
            :submit-label="__('app.common.search')"
            :reset-url="$search !== '' ? route($routePrefix . '.index') : null"
            :reset-label="__('app.common.reset')"
            class="mb-3"
        />

        @if($deposits->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                :message="__('app.deposits.empty')"
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.dashboard.col_time') }}</th>
                            <th>{{ __('app.dashboard.col_customer') }}</th>
                            <th>{{ __('app.pickups.col_waste_type') }}</th>
                            <th class="text-end">{{ __('app.pickups.col_weight') }}</th>
                            <th class="text-end">{{ __('app.pickups.col_snapshot_price') }}</th>
                            <th class="text-end">{{ __('app.pickups.col_total_value') }}</th>
                            <th>{{ __('app.pickups.col_officer') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($deposits as $deposit)
                            <tr>
                                <td>
                                    <code>{{ $deposit->code }}</code>
                                    @if($deposit->pickupRequest)
                                        <br><span class="badge bg-info text-dark">{{ __('app.deposits.from_pickup', ['code' => $deposit->pickupRequest->code]) }}</span>
                                    @endif
                                </td>
                                <td>{{ $deposit->created_at?->format('d-m-Y H:i') }}</td>
                                <td>
                                    {{ $deposit->customer?->name }}
                                    <br><small class="text-muted">{{ $deposit->customer?->code }}</small>
                                </td>
                                <td>{{ $deposit->wasteType?->name }}</td>
                                <td class="text-end">{{ number_format($deposit->weight, 3, ',', '.') }} {{ $deposit->wasteType?->unit }}</td>
                                <td class="text-end">Rp {{ number_format($deposit->price_per_unit, 2, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-success">Rp {{ number_format($deposit->total_value, 2, ',', '.') }}</td>
                                <td>{{ $deposit->officer?->name }}</td>
                                <td class="text-end">
                                    <a href="{{ route($routePrefix . '.show', $deposit) }}" class="btn btn-sm btn-outline-primary">
                                        {{ __('app.common.receipt') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-3">
                @foreach($deposits as $deposit)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                <code>{{ $deposit->code }}</code>
                                @if($deposit->pickupRequest)
                                    <span class="badge bg-info text-dark ms-1">{{ __('app.deposits.from_pickup', ['code' => $deposit->pickupRequest->code]) }}</span>
                                @endif
                            </div>
                            <span class="fw-semibold text-success">Rp {{ number_format($deposit->total_value, 2, ',', '.') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.dashboard.col_time') }}</span>
                            <span class="sk-mobile-card__value">{{ $deposit->created_at?->format('d-m-Y H:i') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.dashboard.col_customer') }}</span>
                            <span class="sk-mobile-card__value">
                                {{ $deposit->customer?->name }}
                                <small class="text-muted d-block">{{ $deposit->customer?->code }}</small>
                            </span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_waste_type') }}</span>
                            <span class="sk-mobile-card__value">{{ $deposit->wasteType?->name }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_weight') }}</span>
                            <span class="sk-mobile-card__value">{{ number_format($deposit->weight, 3, ',', '.') }} {{ $deposit->wasteType?->unit }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_snapshot_price') }}</span>
                            <span class="sk-mobile-card__value">Rp {{ number_format($deposit->price_per_unit, 2, ',', '.') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_officer') }}</span>
                            <span class="sk-mobile-card__value">{{ $deposit->officer?->name }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route($routePrefix . '.show', $deposit) }}" class="btn btn-sm btn-outline-primary w-100">
                                {{ __('app.common.receipt') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">
                    {{ __('app.pagination.showing') }} {{ $deposits->firstItem() }}–{{ $deposits->lastItem() }} {{ __('app.pagination.of') }} {{ $deposits->total() }} {{ __('app.pagination.items.deposits') }}
                </small>
                {{ $deposits->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
