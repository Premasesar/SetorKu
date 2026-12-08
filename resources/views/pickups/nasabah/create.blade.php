@extends('layouts.ui-nasabah')

@section('title', __('app.pickups.create_title'))

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<style>
    #pickup-map { height: 340px; width: 100%; border-radius: var(--sk-radius-md, 0.5rem); z-index: 0; }
</style>
@endpush

@section('hero')
<x-page-hero
    :title="__('app.pickups.create_title')"
    icon="bi-truck"
    :breadcrumbs="[
        ['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')],
        ['label' => __('app.pickups.nasabah_breadcrumb'), 'url' => route('nasabah.penjemputan.index')],
        __('app.pickups.create_crumb'),
    ]"
>
    {{ __('app.pickups.create_subtitle') }}

    <x-slot:actions>
        <a href="{{ route('nasabah.penjemputan.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>{{ __('app.common.back') }}
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header py-3">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-clipboard-plus me-2 text-success"></i>{{ __('app.pickups.create_form_title') }}
        </h2>
    </div>
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ __('app.pickups.create_error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('nasabah.penjemputan.store') }}" novalidate>
            @csrf

            <div class="row g-3 mb-3">
                <div class="col-md-5">
                    <label for="requested_date" class="form-label fw-semibold">{{ __('app.pickups.field_requested_date') }} <span class="text-danger">*</span></label>
                    <input type="date" id="requested_date" name="requested_date"
                           min="{{ now()->toDateString() }}"
                           class="form-control @error('requested_date') is-invalid @enderror"
                           value="{{ old('requested_date', now()->toDateString()) }}" required>
                    @error('requested_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="address" class="form-label fw-semibold">{{ __('app.pickups.field_address') }} <span class="text-danger">*</span></label>
                <textarea id="address" name="address" rows="3" maxlength="1000"
                          class="form-control @error('address') is-invalid @enderror" required>{{ old('address', $customer->address) }}</textarea>
                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">{{ __('app.pickups.field_map_label') }} <span class="text-danger">*</span></label>
                <div class="form-text mt-0 mb-2">{{ __('app.pickups.field_map_hint') }}</div>
                @include('partials._map_search', ['id' => 'pickup-map-search'])
                <div id="pickup-map" class="border"></div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="latitude" class="form-label fw-semibold">Latitude <span class="text-danger">*</span></label>
                    <input type="text" id="latitude" name="latitude" inputmode="decimal"
                           placeholder="-7.7970680"
                           class="form-control @error('latitude') is-invalid @enderror"
                           value="{{ old('latitude', $customer->latitude) }}" required>
                    @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="longitude" class="form-label fw-semibold">Longitude <span class="text-danger">*</span></label>
                    <input type="text" id="longitude" name="longitude" inputmode="decimal"
                           placeholder="110.3705290"
                           class="form-control @error('longitude') is-invalid @enderror"
                           value="{{ old('longitude', $customer->longitude) }}" required>
                    @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="notes" class="form-label fw-semibold">{{ __('app.pickups.field_notes') }} <small class="text-muted fw-normal">{{ __('app.common.optional') }}</small></label>
                <textarea id="notes" name="notes" rows="2" maxlength="1000"
                          placeholder="{{ __('app.pickups.notes_placeholder') }}"
                          class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mt-4 pt-2 border-top d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-send me-1"></i>{{ __('app.pickups.submit_btn') }}</button>
                <a href="{{ route('nasabah.penjemputan.index') }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('js/map-search.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.SetorKuMapSearch && typeof window.SetorKuMapSearch.initInteractiveMap === 'function') {
        window.SetorKuMapSearch.initInteractiveMap({
            mapId: 'pickup-map',
            searchInputId: 'pickup-map-search',
            latInputId: 'latitude',
            lngInputId: 'longitude',
            defaultLat: -7.7970680,
            defaultLng: 110.3705290,
            defaultZoom: 13,
            selectedZoom: 16,
            minLat: -11,
            maxLat: 6,
            minLng: 95,
            maxLng: 141
        });
    }
});
</script>
@endpush
