@extends('layouts.ui-staff')

@section('title', __('app.waste_types.title'))

@section('content')
@php($isAdmin = auth()->user()->isAdmin())
@php($indexRoute = $isAdmin ? 'admin.jenis-sampah.index' : 'petugas.jenis-sampah.index')
@php($portalLabel = $isAdmin ? __('app.portal_admin') : __('app.portal_petugas'))

<x-page-hero
    :title="__('app.waste_types.title')"
    :subtitle="__('app.waste_types.subtitle')"
    icon="bi-tags"
    :breadcrumbs="[$portalLabel, __('app.waste_types.title')]"
>
    @if($isAdmin)
        <x-slot:actions>
            <a href="{{ route('admin.jenis-sampah.create') }}" class="btn btn-success">
                <i class="bi bi-plus-lg"></i> {{ __('app.waste_types.add') }}
            </a>
        </x-slot:actions>
    @endif
</x-page-hero>

<div class="card shadow-sm">
    <div class="card-body">
        <x-table-toolbar
            :action="route($indexRoute)"
            search-name="q"
            :search-value="$search"
            :placeholder="__('app.waste_types.search_placeholder')"
            :submit-label="__('app.common.search')"
            :reset-url="$search !== '' ? route($indexRoute) : null"
            :reset-label="__('app.common.reset')"
            class="mb-3"
        />

        @if($wasteTypes->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                :message="__('app.waste_types.empty')"
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.customers.col_no') }}</th>
                            <th>{{ __('app.waste_types.col_name') }}</th>
                            <th>{{ __('app.waste_types.col_unit') }}</th>
                            <th class="text-end">{{ __('app.waste_types.col_price') }}</th>
                            <th>{{ __('app.common.status') }}</th>
                            @if($isAdmin)
                                <th class="text-end">{{ __('app.common.actions') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($wasteTypes as $wasteType)
                            <tr>
                                <td>{{ $wasteTypes->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $wasteType->name }}</td>
                                <td>{{ $wasteType->unit }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($wasteType->price_per_unit, 2, ',', '.') }}</td>
                                <td>
                                    <x-status-pill :status="$wasteType->is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                @if($isAdmin)
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.jenis-sampah.edit', $wasteType) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('app.common.edit') }}">
                                            <i class="bi bi-pencil"></i> {{ __('app.common.edit') }}
                                        </a>
                                        @if($wasteType->is_active)
                                            <form method="POST" action="{{ route('admin.jenis-sampah.deactivate', $wasteType) }}" class="d-inline"
                                                  onsubmit="return confirm('{{ __('app.waste_types.confirm_deactivate') }}');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('app.common.deactivate') }}</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.jenis-sampah.activate', $wasteType) }}" class="d-inline"
                                                  onsubmit="return confirm('{{ __('app.waste_types.confirm_activate') }}');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-success">{{ __('app.common.activate') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-3">
                @foreach($wasteTypes as $wasteType)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                <span class="text-muted small me-1">#{{ $wasteTypes->firstItem() + $loop->index }}</span>
                                <span class="fw-semibold">{{ $wasteType->name }}</span>
                            </div>
                            <x-status-pill :status="$wasteType->is_active ? 'aktif' : 'nonaktif'" />
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.waste_types.col_unit') }}</span>
                            <span class="sk-mobile-card__value">{{ $wasteType->unit }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.waste_types.col_price') }}</span>
                            <span class="sk-mobile-card__value fw-semibold text-success">Rp {{ number_format($wasteType->price_per_unit, 2, ',', '.') }}</span>
                        </div>
                        @if($isAdmin)
                            <div class="sk-mobile-card__actions">
                                <a href="{{ route('admin.jenis-sampah.edit', $wasteType) }}" class="btn btn-sm btn-outline-secondary flex-grow-1" title="{{ __('app.common.edit') }}">
                                    <i class="bi bi-pencil"></i> {{ __('app.common.edit') }}
                                </a>
                                @if($wasteType->is_active)
                                    <form method="POST" action="{{ route('admin.jenis-sampah.deactivate', $wasteType) }}" class="flex-grow-1"
                                          onsubmit="return confirm('{{ __('app.waste_types.confirm_deactivate') }}');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">{{ __('app.common.deactivate') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.jenis-sampah.activate', $wasteType) }}" class="flex-grow-1"
                                          onsubmit="return confirm('{{ __('app.waste_types.confirm_activate') }}');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success w-100">{{ __('app.common.activate') }}</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">
                    {{ __('app.pagination.showing') }} {{ $wasteTypes->firstItem() }}–{{ $wasteTypes->lastItem() }} {{ __('app.pagination.of') }} {{ $wasteTypes->total() }} {{ __('app.pagination.items.waste_types') }}
                </small>
                {{ $wasteTypes->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
