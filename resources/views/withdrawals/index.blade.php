@extends('layouts.ui-staff')

@section('title', __('app.withdrawals.title'))

@section('content')
@php($isPetugas = auth()->user()->isPetugas())
@php($routePrefix = $isPetugas ? 'petugas.penarikan' : 'admin.penarikan')
@php($portalLabel = $isPetugas ? __('app.portal_petugas') : __('app.portal_admin'))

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
        <x-table-toolbar
            :action="route($routePrefix . '.index')"
            search-name="q"
            :search-value="$search"
            :placeholder="__('app.withdrawals.search_placeholder')"
            :submit-label="__('app.common.search')"
            :reset-url="$search !== '' ? route($routePrefix . '.index') : null"
            :reset-label="__('app.common.reset')"
            class="mb-3"
        />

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
                                <td class="text-end fw-semibold text-danger">Rp {{ number_format($withdrawal->amount, 2, ',', '.') }}</td>
                                <td>{{ $withdrawal->officer?->name }}</td>
                                <td class="text-end">
                                    <a href="{{ route($routePrefix . '.show', $withdrawal) }}" class="btn btn-sm btn-outline-primary">
                                        {{ __('app.common.receipt') }}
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
                                    <div class="fw-bold mt-1">{{ $withdrawal->customer?->name }}</div>
                                    <small class="text-muted">{{ $withdrawal->customer?->code }}</small>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block">{{ $withdrawal->created_at?->format('d-m-Y H:i') }}</small>
                                    <span class="fw-bold text-danger">Rp {{ number_format($withdrawal->amount, 2, ',', '.') }}</span>
                                </div>
                            </div>
                            <div class="small text-muted mb-2">
                                <div><strong>{{ __('app.pickups.col_officer') }}:</strong> {{ $withdrawal->officer?->name }}</div>
                            </div>
                            <div class="d-flex justify-content-end">
                                <a href="{{ route($routePrefix . '.show', $withdrawal) }}" class="btn btn-sm btn-outline-primary">
                                    {{ __('app.common.receipt') }}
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
