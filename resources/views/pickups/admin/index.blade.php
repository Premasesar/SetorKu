@extends('layouts.ui-staff')

@section('title', __('app.admin_pickups.title'))

@section('content')
<x-page-hero
    :title="__('app.admin_pickups.title')"
    :subtitle="__('app.admin_pickups.subtitle')"
    icon="bi-truck"
    :breadcrumbs="[__('app.portal_admin'), __('app.admin_pickups.title')]"
>
    <x-slot:actions>
        <a href="{{ route('admin.rute.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-signpost-split"></i> {{ __('app.admin_pickups.route_optimization') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card sk-card shadow-sm">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('admin.penjemputan.index') }}" class="row g-2 mb-3 align-items-center">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ $search }}" class="form-control"
                       placeholder="{{ __('app.admin_pickups.search_placeholder') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">{{ __('app.admin_pickups.all_statuses') }}</option>
                    @foreach(\App\Enums\PickupStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="date" value="{{ $date }}" class="form-control" title="{{ __('app.admin_pickups.filter_date_title') }}">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-success"><i class="bi bi-funnel"></i> {{ __('app.common.filter') }}</button>
                @if($status !== '' || $date !== '' || $search !== '')
                    <a href="{{ route('admin.penjemputan.index') }}" class="btn btn-outline-secondary">{{ __('app.common.reset') }}</a>
                @endif
            </div>
        </form>

        @if($pickups->isEmpty())
            <x-empty-state
                icon="bi-truck"
                :message="__('app.admin_pickups.empty')"
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table sk-table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.dashboard.col_customer') }}</th>
                            <th>{{ __('app.pickups.col_requested_date') }}</th>
                            <th>{{ __('app.admin_pickups.col_scheduled_date') }}</th>
                            <th>{{ __('app.pickups.col_officer') }}</th>
                            <th>{{ __('app.common.status') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pickups as $pickup)
                            <tr>
                                <td><code>{{ $pickup->code }}</code></td>
                                <td>
                                    <span class="fw-semibold">{{ $pickup->customer?->name }}</span>
                                    <br><small class="text-muted">{{ $pickup->customer?->code }}</small>
                                </td>
                                <td>{{ $pickup->requested_date?->format('d-m-Y') }}</td>
                                <td>{{ $pickup->scheduled_date?->format('d-m-Y') ?? '-' }}</td>
                                <td>{{ $pickup->officer?->name ?? '-' }}</td>
                                <td><span class="badge {{ $pickup->statusBadgeClass() }}">{{ $pickup->statusLabel() }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.penjemputan.show', $pickup) }}" class="btn btn-sm btn-outline-primary">
                                        {!! __('app.admin_pickups.detail_manage') !!}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card View (<768px) --}}
            <div class="sk-mobile-list d-md-none mb-3">
                @foreach($pickups as $pickup)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                <code>{{ $pickup->code }}</code>
                                <div class="fw-bold mt-1">{{ $pickup->customer?->name }}</div>
                                <small class="text-muted">{{ $pickup->customer?->code }}</small>
                            </div>
                            <span class="badge {{ $pickup->statusBadgeClass() }}">{{ $pickup->statusLabel() }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_requested_date') }}</span>
                            <span class="sk-mobile-card__value">{{ $pickup->requested_date?->format('d-m-Y') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.admin_pickups.col_scheduled_date') }}</span>
                            <span class="sk-mobile-card__value">{{ $pickup->scheduled_date?->format('d-m-Y') ?? '-' }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_officer') }}</span>
                            <span class="sk-mobile-card__value">{{ $pickup->officer?->name ?? '-' }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route('admin.penjemputan.show', $pickup) }}" class="btn btn-sm btn-outline-primary w-100">
                                {!! __('app.admin_pickups.detail_manage') !!}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                <small class="text-muted">
                    {{ __('app.pagination.showing') }} {{ $pickups->firstItem() }}–{{ $pickups->lastItem() }} {{ __('app.pagination.of') }} {{ $pickups->total() }} {{ __('app.pagination.items.pickups') }}
                </small>
                {{ $pickups->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
