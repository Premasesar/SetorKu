@extends('layouts.ui-nasabah')

@section('title', __('app.pickups.nasabah_title'))

@section('hero')
<x-page-hero
    :title="__('app.pickups.nasabah_title')"
    icon="bi-truck"
    :breadcrumbs="[['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')], __('app.pickups.nasabah_title')]"
    :badge="__('app.pickups.badge_count', ['count' => $pickups->total()])"
>
    {{ __('app.pickups.nasabah_subtitle', ['name' => $customer->name, 'code' => $customer->code]) }}

    <x-slot:actions>
        <a href="{{ route('nasabah.penjemputan.create') }}" class="btn btn-success fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> {{ __('app.pickups.request_new') }}
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-list-check me-2 text-success"></i>{{ __('app.pickups.list_heading') }}
        </h2>
        <span class="text-muted small">{{ __('app.pickups.total_count', ['count' => format_angka($pickups->total(), 0)]) }}</span>
    </div>
    <div class="card-body">
        @if($pickups->isEmpty())
            <x-empty-state
                icon="bi-truck"
                :message="__('app.pickups.empty')"
            >
                <a href="{{ route('nasabah.penjemputan.create') }}" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> {{ __('app.pickups.request_new') }}
                </a>
            </x-empty-state>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.pickups.col_requested_date') }}</th>
                            <th>{{ __('app.pickups.col_scheduled_date') }}</th>
                            <th>{{ __('app.pickups.col_address') }}</th>
                            <th>{{ __('app.pickups.col_officer') }}</th>
                            <th>{{ __('app.common.status') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pickups as $pickup)
                            <tr>
                                <td><code>{{ $pickup->code }}</code></td>
                                <td>{{ format_tanggal($pickup->requested_date) }}</td>
                                <td>{{ format_tanggal($pickup->scheduled_date) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($pickup->address, 45) }}</td>
                                <td>{{ $pickup->officer?->name ?? '-' }}</td>
                                <td><x-status-pill :status="$pickup->status" :label="$pickup->statusLabel()" /></td>
                                <td class="text-end">
                                    <a href="{{ route('nasabah.penjemputan.show', $pickup) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i>{{ __('app.common.detail') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-2">
                @foreach($pickups as $pickup)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <code>{{ $pickup->code }}</code>
                            <x-status-pill :status="$pickup->status" :label="$pickup->statusLabel()" />
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_requested_date') }}</span>
                            <span class="sk-mobile-card__value">{{ format_tanggal($pickup->requested_date) }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_scheduled_date') }}</span>
                            <span class="sk-mobile-card__value">{{ format_tanggal($pickup->scheduled_date) }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_address') }}</span>
                            <span class="sk-mobile-card__value">{{ \Illuminate\Support\Str::limit($pickup->address, 45) }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.pickups.col_officer') }}</span>
                            <span class="sk-mobile-card__value">{{ $pickup->officer?->name ?? '-' }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route('nasabah.penjemputan.show', $pickup) }}" class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-eye me-1"></i>{{ __('app.common.detail') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($pickups->hasPages())
                <div class="mt-3 pt-2 border-top">
                    {{ $pickups->links() }}
                </div>
            @else
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                    <small class="text-muted">
                        {{ __('app.pagination.showing') }} {{ $pickups->firstItem() }}&ndash;{{ $pickups->lastItem() }} {{ __('app.pagination.of') }} {{ format_angka($pickups->total(), 0) }} {{ __('app.pagination.items.pickups') }}
                    </small>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
