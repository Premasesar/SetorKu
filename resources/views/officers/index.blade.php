@extends('layouts.ui-staff')

@section('title', __('app.officers.title'))

@section('content')
<x-page-hero
    :title="__('app.officers.title')"
    :subtitle="__('app.officers.subtitle')"
    icon="bi-person-badge"
    :breadcrumbs="[__('app.portal_admin'), __('app.officers.title')]"
>
    <x-slot:actions>
        <a href="{{ route('admin.petugas.create') }}" class="btn btn-success">
            <i class="bi bi-person-plus"></i> {{ __('app.officers.add') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card sk-card shadow-sm">
    <div class="card-body p-3 p-md-4">
        <x-table-toolbar
            :action="route('admin.petugas.index')"
            search-name="q"
            :search-value="$search"
            :placeholder="__('app.officers.search_placeholder')"
            :submit-label="__('app.common.search')"
            :reset-url="$search !== '' ? route('admin.petugas.index') : null"
            :reset-label="__('app.common.reset')"
            class="mb-3"
        />

        @if($officers->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                :message="$search !== '' ? __('app.officers.empty_search') : __('app.officers.empty')"
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table sk-table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.customers.col_code') }}</th>
                            <th>{{ __('app.customers.col_name') }}</th>
                            <th>{{ __('app.customers.col_email') }}</th>
                            <th>{{ __('app.customers.field_phone') }}</th>
                            <th>{{ __('app.common.status') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($officers as $officer)
                            <tr>
                                <td><code>{{ $officer->officer_code }}</code></td>
                                <td class="fw-semibold">{{ $officer->name }}</td>
                                <td>{{ $officer->email }}</td>
                                <td>{{ $officer->phone ?: '-' }}</td>
                                <td>
                                    @if($officer->is_active)
                                        <span class="badge bg-success">{{ __('app.common.active') }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ __('app.common.inactive') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.petugas.show', $officer) }}" class="btn btn-sm btn-outline-primary">{{ __('app.common.detail') }}</a>
                                    <a href="{{ route('admin.petugas.edit', $officer) }}" class="btn btn-sm btn-outline-secondary">{{ __('app.common.edit') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card View (<768px) --}}
            <div class="sk-mobile-list d-md-none mb-3">
                @foreach($officers as $officer)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                <code>{{ $officer->officer_code }}</code>
                                <div class="fw-bold mt-1">{{ $officer->name }}</div>
                            </div>
                            @if($officer->is_active)
                                <span class="badge bg-success">{{ __('app.common.active') }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('app.common.inactive') }}</span>
                            @endif
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.customers.col_email') }}</span>
                            <span class="sk-mobile-card__value">{{ $officer->email }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.customers.field_phone') }}</span>
                            <span class="sk-mobile-card__value">{{ $officer->phone ?: '-' }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route('admin.petugas.show', $officer) }}" class="btn btn-sm btn-outline-primary flex-fill">{{ __('app.common.detail') }}</a>
                            <a href="{{ route('admin.petugas.edit', $officer) }}" class="btn btn-sm btn-outline-secondary flex-fill">{{ __('app.common.edit') }}</a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                <small class="text-muted">
                    {{ __('app.pagination.showing') }} {{ $officers->firstItem() }}–{{ $officers->lastItem() }} {{ __('app.pagination.of') }} {{ $officers->total() }} {{ __('app.pagination.items.officers') }}
                </small>
                {{ $officers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
