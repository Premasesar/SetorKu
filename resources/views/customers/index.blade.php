@extends('layouts.ui-staff')

@section('title', __('app.customers.title'))

@section('content')
@php($routePrefix = auth()->user()->isAdmin() ? 'admin.nasabah' : 'petugas.nasabah')
@php($portalLabel = auth()->user()->isAdmin() ? __('app.portal_admin') : __('app.portal_petugas'))

<x-page-hero
    :title="__('app.customers.title')"
    :subtitle="__('app.customers.subtitle')"
    icon="bi-people"
    :breadcrumbs="[$portalLabel, __('app.customers.title')]"
>
    <x-slot:actions>
        <a href="{{ route($routePrefix . '.create') }}" class="btn btn-success">
            <i class="bi bi-person-plus"></i> {{ __('app.customers.add') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card shadow-sm">
    <div class="card-body">
        <x-table-toolbar
            :action="route($routePrefix . '.index')"
            search-name="q"
            :search-value="$search"
            :placeholder="__('app.customers.search_placeholder')"
            :submit-label="__('app.common.search')"
            :reset-url="$search !== '' ? route($routePrefix . '.index') : null"
            :reset-label="__('app.common.reset')"
            class="mb-3"
        />

        @if($customers->isEmpty())
            <div class="sk-empty">
                <div class="sk-empty__icon" aria-hidden="true">
                    <i class="bi bi-inbox"></i>
                </div>
                @if($search !== '')
                    <p class="sk-empty__text">{!! __('app.customers.empty_search', ['query' => '<strong>' . e($search) . '</strong>']) !!}</p>
                @else
                    <p class="sk-empty__text">{{ __('app.customers.empty') }}</p>
                @endif
            </div>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.customers.col_no') }}</th>
                            <th>{{ __('app.customers.col_code') }}</th>
                            <th>{{ __('app.customers.col_name') }}</th>
                            <th>{{ __('app.customers.col_email') }}</th>
                            <th>{{ __('app.customers.col_address') }}</th>
                            <th class="text-end">{{ __('app.customers.col_balance') }}</th>
                            <th>{{ __('app.common.status') }}</th>
                            <th class="text-end">{{ __('app.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customers as $customer)
                            <tr>
                                <td>{{ $customers->firstItem() + $loop->index }}</td>
                                <td><code>{{ $customer->code }}</code></td>
                                <td class="fw-semibold">{{ $customer->name }}</td>
                                <td>{{ $customer->user?->email ?? '-' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($customer->address, 40) }}</td>
                                <td class="text-end fw-semibold">{{ format_rupiah($customer->balance, 0) }}</td>
                                <td>
                                    <x-status-pill :status="$customer->is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route($routePrefix . '.show', $customer) }}" class="btn btn-sm btn-outline-primary" title="{{ __('app.common.detail') }}" aria-label="{{ __('app.common.detail') }}">
                                        <i class="bi bi-eye"></i> {{ __('app.common.detail') }}
                                    </a>
                                    @if(auth()->user()->isAdmin())
                                        <a href="{{ route('admin.nasabah.edit', $customer) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('app.common.edit') }}" aria-label="{{ __('app.common.edit') }}">
                                            <i class="bi bi-pencil"></i> {{ __('app.common.edit') }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-3">
                @foreach($customers as $customer)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                <span class="text-muted small me-1">#{{ $customers->firstItem() + $loop->index }}</span>
                                <code>{{ $customer->code }}</code>
                            </div>
                            <x-status-pill :status="$customer->is_active ? 'aktif' : 'nonaktif'" />
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.customers.col_name') }}</span>
                            <span class="sk-mobile-card__value fw-semibold">{{ $customer->name }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.customers.col_email') }}</span>
                            <span class="sk-mobile-card__value">{{ $customer->user?->email ?? '-' }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.customers.col_address') }}</span>
                            <span class="sk-mobile-card__value">{{ \Illuminate\Support\Str::limit($customer->address, 40) }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">{{ __('app.customers.col_balance') }}</span>
                            <span class="sk-mobile-card__value fw-semibold text-success">{{ format_rupiah($customer->balance, 0) }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route($routePrefix . '.show', $customer) }}" class="btn btn-sm btn-outline-primary flex-grow-1" title="{{ __('app.common.detail') }}">
                                <i class="bi bi-eye"></i> {{ __('app.common.detail') }}
                            </a>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.nasabah.edit', $customer) }}" class="btn btn-sm btn-outline-secondary flex-grow-1" title="{{ __('app.common.edit') }}">
                                    <i class="bi bi-pencil"></i> {{ __('app.common.edit') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">
                    {{ __('app.pagination.showing') }} {{ $customers->firstItem() }}–{{ $customers->lastItem() }} {{ __('app.pagination.of') }} {{ $customers->total() }} {{ __('app.pagination.items.customers') }}
                </small>
                {{ $customers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
