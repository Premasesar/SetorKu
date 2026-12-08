@extends('layouts.ui-staff')

@section('title', __('app.officer_pickups.index_title'))

@section('content')
<x-page-hero
    :title="__('app.officer_pickups.index_hero_title')"
    :subtitle="__('app.officer_pickups.index_subtitle')"
    icon="bi-truck"
    :breadcrumbs="[__('app.portal_petugas'), __('app.nav.officer_pickups')]"
>
    <x-slot:actions>
        <a href="{{ route('petugas.rute.show') }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-map"></i> {{ __('app.officer_pickups.my_route_map_btn') }}
        </a>
    </x-slot:actions>
</x-page-hero>

@include('pickups.petugas._route_map', ['todayRoute' => $todayRoute])

<div class="card shadow-sm">
    <div class="card-body">
        @if($pickups->isEmpty())
            <x-empty-state
                icon="bi-check2-circle"
                :message="__('app.officer_pickups.empty')"
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.officer_pickups.col_sequence') }}</th>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.admin_pickups.col_scheduled_date') }}</th>
                            <th>{{ __('app.dashboard.col_customer') }}</th>
                            <th>{{ __('app.pickups.col_address') }}</th>
                            <th>{{ __('app.officer_pickups.col_notes') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pickups as $pickup)
                            <tr>
                                <td>
                                    @if($pickup->route_sequence !== null)
                                        <span class="badge bg-success">#{{ $pickup->route_sequence }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td><code>{{ $pickup->code }}</code></td>
                                <td class="fw-semibold">{{ $pickup->scheduled_date?->format('d-m-Y') }}</td>
                                <td>
                                    {{ $pickup->customer?->name }}
                                    <br><small class="text-muted">{{ $pickup->customer?->code }}</small>
                                </td>
                                <td>{{ \Illuminate\Support\Str::limit($pickup->address, 50) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($pickup->notes ?? '-', 35) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('petugas.penjemputan.show', $pickup) }}" class="btn btn-sm btn-success">
                                        {!! __('app.officer_pickups.detail_record') !!}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-3">
                @foreach($pickups as $pickup)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                @if($pickup->route_sequence !== null)
                                    <span class="badge bg-success me-1">#{{ $pickup->route_sequence }}</span>
                                @else
                                    <span class="text-muted me-1">-</span>
                                @endif
                                <code>{{ $pickup->code }}</code>
                            </div>
                            <span class="fw-semibold small">{{ $pickup->scheduled_date?->format('d-m-Y') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.dashboard.col_customer') }}</span>
                            <span class="sk-mobile-card__value">
                                {{ $pickup->customer?->name }}
                                <small class="text-muted d-block">{{ $pickup->customer?->code }}</small>
                            </span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_address') }}</span>
                            <span class="sk-mobile-card__value">{{ \Illuminate\Support\Str::limit($pickup->address, 50) }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.officer_pickups.col_notes') }}</span>
                            <span class="sk-mobile-card__value">{{ \Illuminate\Support\Str::limit($pickup->notes ?? '-', 35) }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route('petugas.penjemputan.show', $pickup) }}" class="btn btn-sm btn-success w-100">
                                {!! __('app.officer_pickups.detail_record') !!}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">
                    {{ __('app.pagination.showing') }} {{ $pickups->firstItem() }}–{{ $pickups->lastItem() }} {{ __('app.pagination.of') }} {{ $pickups->total() }} {{ __('app.pagination.items.tasks') }}
                </small>
                {{ $pickups->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
