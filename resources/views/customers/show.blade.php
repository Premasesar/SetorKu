@extends('layouts.ui-staff')

@section('title', __('app.customers.show_title'))

@section('content')
@php($routePrefix = auth()->user()->isAdmin() ? 'admin.nasabah' : 'petugas.nasabah')

<x-page-hero
    :title="$customer->name"
    icon="bi-person-vcard"
    :breadcrumbs="[
        ['label' => __('app.customers.title'), 'url' => route($routePrefix . '.index')],
        ['label' => $customer->name],
    ]"
>
    <code>{{ $customer->code }}</code>
    <x-status-pill :status="$customer->is_active ? 'aktif' : 'nonaktif'" class="ms-1" />

    <x-slot:actions>
        <a href="{{ route($routePrefix . '.card', $customer) }}" class="btn btn-outline-success">
            <i class="bi bi-qr-code"></i> {{ __('app.customers.print_card') }}
        </a>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.nasabah.edit', $customer) }}" class="btn btn-outline-secondary">
                <i class="bi bi-pencil"></i> {{ __('app.common.edit') }}
            </a>
            @if($customer->is_active)
                <form method="POST" action="{{ route('admin.nasabah.deactivate', $customer) }}"
                      onsubmit="return confirm('{{ __('app.customers.confirm_deactivate') }}');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-danger"><i class="bi bi-person-x"></i> {{ __('app.common.deactivate') }}</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.nasabah.activate', $customer) }}"
                      onsubmit="return confirm('{{ __('app.customers.confirm_activate') }}');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success"><i class="bi bi-person-check"></i> {{ __('app.common.activate') }}</button>
                </form>
            @endif
        @endif
    </x-slot:actions>
</x-page-hero>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-person-lines-fill"></i> {{ __('app.customers.section_data') }}
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">{{ __('app.customers.customer_code') }}</dt>
                    <dd class="col-sm-8"><code>{{ $customer->code }}</code></dd>

                    <dt class="col-sm-4">{{ __('app.customers.field_name') }}</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $customer->name }}</dd>

                    <dt class="col-sm-4">{{ __('app.customers.email_account') }}</dt>
                    <dd class="col-sm-8">{{ $customer->user?->email ?? '-' }}</dd>

                    <dt class="col-sm-4">{{ __('app.customers.field_phone') }}</dt>
                    <dd class="col-sm-8">{{ $customer->phone ?: '-' }}</dd>

                    <dt class="col-sm-4">{{ __('app.customers.field_address') }}</dt>
                    <dd class="col-sm-8">{!! nl2br(e($customer->address)) !!}</dd>

                    <dt class="col-sm-4">{{ __('app.customers.coordinates') }}</dt>
                    <dd class="col-sm-8">
                        @if($customer->latitude !== null && $customer->longitude !== null)
                            {{ $customer->latitude }}, {{ $customer->longitude }}
                        @else
                            <span class="text-muted">{{ __('app.customers.not_filled') }}</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4">{{ __('app.customers.registered_at') }}</dt>
                    <dd class="col-sm-8 mb-0">{{ format_waktu($customer->created_at) }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center d-flex flex-column justify-content-center py-4">
                <i class="bi bi-wallet2 fs-1 text-success"></i>
                <h6 class="mt-2 text-muted">{{ __('app.customers.col_balance') }}</h6>
                <h3 class="fw-bold text-success mb-0">{{ format_rupiah($customer->balance, 0) }}</h3>
            </div>
        </div>
    </div>
</div>

<a href="{{ route($routePrefix . '.index') }}" class="btn btn-link mt-3 px-0"><i class="bi bi-arrow-left"></i> {{ __('app.common.back_to_list') }}</a>
@endsection
