@extends('layouts.ui-nasabah')

@section('title', __('app.portal.profile_title'))

@section('hero')
<x-page-hero
    :title="__('app.portal.profile_title')"
    icon="bi-person-gear"
    :breadcrumbs="[['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')], __('app.portal.profile_title')]"
>
    {{ __('app.portal.profile_subtitle', ['name' => $customer->name, 'code' => $customer->code]) }}

    <x-slot:actions>
        <a href="{{ route('nasabah.profil.ubah') }}" class="btn btn-success fw-semibold">
            <i class="bi bi-pencil-square me-1"></i> {{ __('app.portal.edit_profile') }}
        </a>
        <a href="{{ route('nasabah.dashboard') }}" class="btn btn-outline-secondary">
            {{ __('app.common.back') }}
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
@php
    $hasCoords = ($customer->latitude !== null && $customer->longitude !== null);
    $phoneDisplay = ($customer->phone !== null && trim((string) $customer->phone) !== '')
        ? $customer->phone
        : '-';
@endphp

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-person-badge me-2 text-success"></i>{{ __('app.portal.account_info') }}
                </h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0 g-2">
                    <dt class="col-5 text-muted">{{ __('app.customers.col_code') }}</dt>
                    <dd class="col-7 mb-1"><code>{{ $customer->code }}</code></dd>

                    <dt class="col-5 text-muted">{{ __('app.portal.role_label') }}</dt>
                    <dd class="col-7 mb-1"><x-status-pill status="nasabah" :label="__('app.roles.nasabah')" /></dd>

                    <dt class="col-5 text-muted">{{ __('app.customers.col_email') }}</dt>
                    <dd class="col-7 mb-1 text-break">{{ auth()->user()->email }}</dd>

                    <dt class="col-5 text-muted">{{ __('app.customers.col_balance') }}</dt>
                    <dd class="col-7 fw-bold text-success mb-0">Rp {{ number_format($customer->balance, 2, ',', '.') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-card-text me-2 text-success"></i>{{ __('app.portal.personal_data') }}
                </h2>
            </div>
            <div class="card-body">
                <dl class="row mb-3">
                    <dt class="col-sm-4 text-muted">{{ __('app.auth.full_name') }}</dt>
                    <dd class="col-sm-8">{{ $customer->name }}</dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.customers.field_address') }}</dt>
                    <dd class="col-sm-8">{!! nl2br(e($customer->address)) !!}</dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.customers.field_phone') }}</dt>
                    <dd class="col-sm-8">{{ $phoneDisplay }}</dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.customers.coordinates') }}</dt>
                    <dd class="col-sm-8 mb-0">
                        @if($hasCoords)
                            <code>{{ $customer->latitude }}, {{ $customer->longitude }}</code>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </dd>
                </dl>

                @if($hasCoords)
                    <x-map-picker
                        id="profile-readonly-map"
                        mode="view"
                        :lat-value="$customer->latitude"
                        :lng-value="$customer->longitude"
                        :title="__('app.portal.home_location')"
                        :hint="null"
                        height="300px"
                    />
                @else
                    <div class="alert alert-light border mb-0">
                        <i class="bi bi-geo-alt text-muted me-1"></i> {{ __('app.portal.home_location_unset') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
