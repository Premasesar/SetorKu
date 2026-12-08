@extends('layouts.ui-staff')

@section('title', __('app.officer_pickups.route_page_title'))

@section('content')
<x-page-hero
    :title="__('app.officer_pickups.route_hero_title')"
    :subtitle="__('app.officer_pickups.route_hero_subtitle')"
    icon="bi-signpost-split"
    :breadcrumbs="[
        ['label' => __('app.nav.officer_pickups'), 'url' => route('petugas.penjemputan.index')],
        ['label' => __('app.officer_pickups.route_crumb')],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('petugas.penjemputan.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('app.officer_pickups.back_to_pickup_tasks') }}
        </a>
    </x-slot:actions>
</x-page-hero>

@include('pickups.petugas._route_map', ['todayRoute' => $todayRoute])

@if($todayRoute['pickups']->isNotEmpty())
<div class="card shadow-sm">
    <div class="card-header fw-semibold">
        <i class="bi bi-list-ol"></i> {{ __('app.officer_pickups.stops_list_title', ['date' => $todayRoute['date']]) }}
    </div>
    <div class="card-body p-0">
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0 sk-table">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">{{ __('app.officer_pickups.col_sequence') }}</th>
                        <th>{{ __('app.pickups.col_code') }}</th>
                        <th>{{ __('app.dashboard.col_customer') }}</th>
                        <th>{{ __('app.pickups.col_address') }}</th>
                        <th class="text-end pe-3">{{ __('app.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($todayRoute['pickups'] as $pickup)
                        <tr>
                            <td class="ps-3">
                                @if($pickup->route_sequence !== null)
                                    <span class="badge bg-success">#{{ $pickup->route_sequence }}</span>
                                @else
                                    <span class="badge bg-secondary">{{ __('app.officer_pickups.unsequenced') }}</span>
                                @endif
                            </td>
                            <td><code>{{ $pickup->code }}</code></td>
                            <td>{{ $pickup->customer?->name }}</td>
                            <td>{{ $pickup->address }}</td>
                            <td class="text-end pe-3">
                                <a href="{{ route('petugas.penjemputan.show', $pickup) }}" class="btn btn-sm btn-success">
                                    {!! __('app.officer_pickups.detail_record') !!}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="sk-mobile-list d-md-none p-3">
            @foreach($todayRoute['pickups'] as $pickup)
                <div class="sk-mobile-card">
                    <div class="sk-mobile-card__head">
                        <div>
                            @if($pickup->route_sequence !== null)
                                <span class="badge bg-success me-1">#{{ $pickup->route_sequence }}</span>
                            @else
                                <span class="badge bg-secondary me-1">{{ __('app.officer_pickups.unsequenced') }}</span>
                            @endif
                            <code>{{ $pickup->code }}</code>
                        </div>
                    </div>
                    <div class="sk-mobile-card__row">
                        <span class="sk-mobile-card__label">{{ __('app.dashboard.col_customer') }}</span>
                        <span class="sk-mobile-card__value">{{ $pickup->customer?->name }}</span>
                    </div>
                    <div class="sk-mobile-card__row">
                        <span class="sk-mobile-card__label">{{ __('app.pickups.col_address') }}</span>
                        <span class="sk-mobile-card__value">{{ $pickup->address }}</span>
                    </div>
                    <div class="sk-mobile-card__actions">
                        <a href="{{ route('petugas.penjemputan.show', $pickup) }}" class="btn btn-sm btn-success w-100">
                            {!! __('app.officer_pickups.detail_record') !!}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif
@endsection
