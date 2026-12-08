{{--
    Komponen peta titik lokasi (Leaflet 1.9.4 + OpenStreetMap) — PBI-16 / PBI-17 / PBI-18.

    Mendukung dua mode:
    - mode="edit" (default): peta pemilih titik dengan pengaman keadaan TERKUNCI / AKTIF,
      tombol "Ubah Titik", "Gunakan Lokasi Saya", "Kembalikan Titik Semula", "Hapus Titik",
      serta input latitude/longitude readonly (7 digit desimal).
    - mode="view": peta baca-saja (zoom & geser peta aktif, pin tidak bisa digeser, klik
      peta diabaikan, tanpa input dan tanpa tombol aksi).

    Aset Leaflet dan public/js/map-picker.js dimuat sekali per halaman lewat @once.
    Dipasang di /daftar/lengkapi, /nasabah/profil (mode baca), dan /nasabah/profil/ubah.
--}}
@props([
    'id' => 'map-picker',
    'mode' => 'edit',
    'latName' => 'latitude',
    'lngName' => 'longitude',
    'latValue' => null,
    'lngValue' => null,
    'title' => null,
    'hint' => '__DEFAULT__',
    'defaultLat' => -7.7970680,
    'defaultLng' => 110.3705290,
    'defaultZoom' => 13,
    'selectedZoom' => 17,
    'height' => '320px',
    'readonlyInputs' => true,
])

@php
    $isViewMode = ($mode === 'view');
    $latId = $latName;
    $lngId = $lngName;
    $latError = !$isViewMode && $errors->has($latName);
    $lngError = !$isViewMode && $errors->has($lngName);
    $hasInitialCoords = ($latValue !== null && trim((string) $latValue) !== '' && $lngValue !== null && trim((string) $lngValue) !== '');
    $resolvedTitle = $title === null ? __('app.map.title_optional') : $title;
    $resolvedHint = $hint === '__DEFAULT__' ? __('app.map.hint_edit') : $hint;
@endphp

@once
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<style data-setorku-map-picker-style>
    .map-picker-canvas {
        width: 100%;
        border-radius: 0.375rem;
        z-index: 0;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .map-picker-canvas.map-picker-canvas--active {
        border: 2px solid #198754 !important;
        box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.2);
    }
</style>
@endonce

@if($isViewMode)
<div id="{{ $id }}"
     data-map-picker
     data-map-picker-mode="view"
     data-init-lat="{{ $latValue }}"
     data-init-lng="{{ $lngValue }}"
     data-selected-zoom="{{ $selectedZoom }}"
     data-msg-leaflet-missing="{{ __('app.map.leaflet_missing') }}">
    @if($resolvedTitle)
        <div class="form-label fw-semibold mb-1">{{ $resolvedTitle }}</div>
    @endif
    @if($resolvedHint)
        <div class="form-text mt-0 mb-2">{{ $resolvedHint }}</div>
    @endif

    <div id="{{ $id }}-canvas"
         class="map-picker-canvas border"
         style="height: {{ $height }};"
         data-map-picker-canvas
         role="region"
         aria-label="{{ $resolvedTitle ?: __('app.map.title_optional') }}"></div>

    <div class="small mt-2 text-muted" data-map-picker-status role="status" aria-live="polite"></div>
</div>
@else
<div class="mb-3"
     id="{{ $id }}"
     data-map-picker
     data-map-picker-mode="edit"
     data-lat-input="{{ $latId }}"
     data-lng-input="{{ $lngId }}"
     data-default-lat="{{ $defaultLat }}"
     data-default-lng="{{ $defaultLng }}"
     data-default-zoom="{{ $defaultZoom }}"
     data-selected-zoom="{{ $selectedZoom }}"
     data-msg-active-mode="{{ __('app.map.active_mode') }}"
     data-msg-updated="{{ __('app.map.updated') }}"
     data-msg-restored="{{ __('app.map.restored') }}"
     data-msg-restored-empty="{{ __('app.map.restored_empty') }}"
     data-msg-locating="{{ __('app.map.locating') }}"
     data-msg-unsupported="{{ __('app.map.unsupported') }}"
     data-msg-denied="{{ __('app.map.denied') }}"
     data-msg-unavailable="{{ __('app.map.unavailable') }}"
     data-msg-timeout="{{ __('app.map.timeout') }}"
     data-msg-insecure="{{ __('app.map.insecure') }}"
     data-msg-cleared="{{ __('app.map.cleared') }}"
     data-msg-leaflet-missing="{{ __('app.map.leaflet_missing') }}"
     data-msg-search-selected="{{ __('app.map.search_selected', ['name' => ':name']) }}">

    <label class="form-label fw-semibold mb-1" for="{{ $id }}-canvas">{{ $resolvedTitle }}</label>
    @if($resolvedHint)
        <div class="form-text mt-0 mb-2">{{ $resolvedHint }}</div>
    @endif

    @include('partials._map_search', ['id' => $id . '-search'])

    <div id="{{ $id }}-canvas"
         class="map-picker-canvas border {{ $hasInitialCoords ? '' : 'map-picker-canvas--active' }}"
         style="height: {{ $height }};"
         data-map-picker-canvas
         role="application"
         aria-label="{{ $resolvedTitle }}"></div>

    <div class="small mt-2 text-muted {{ $hasInitialCoords ? '' : 'd-none' }}"
         data-map-picker-lock-hint>
        <i class="bi bi-lock-fill" aria-hidden="true"></i> {{ __('app.map.lock_hint') }}
    </div>

    <div class="d-flex flex-wrap gap-2 mt-2">
        <button type="button"
                class="btn btn-outline-primary btn-sm {{ $hasInitialCoords ? '' : 'd-none' }}"
                data-map-picker-unlock
                @if(!$hasInitialCoords) hidden @endif>
            <i class="bi bi-unlock" aria-hidden="true"></i> {{ __('app.map.unlock_btn') }}
        </button>
        <button type="button" class="btn btn-outline-success btn-sm" data-map-picker-locate>
            <i class="bi bi-crosshair" aria-hidden="true"></i> {{ __('app.map.locate_btn') }}
        </button>
        <button type="button"
                class="btn btn-outline-warning btn-sm d-none"
                data-map-picker-reset
                hidden>
            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {{ __('app.map.reset_btn') }}
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-map-picker-clear>
            <i class="bi bi-x-circle" aria-hidden="true"></i> {{ __('app.map.clear_btn') }}
        </button>
    </div>

    <div class="small mt-2 {{ $hasInitialCoords ? 'text-muted' : 'text-success fw-semibold' }}"
         data-map-picker-status
         role="status"
         aria-live="polite">{{ $hasInitialCoords ? '' : __('app.map.active_mode') }}</div>

    <div class="row g-3 mt-1">
        <div class="col-md-6">
            <label for="{{ $latId }}" class="form-label">Latitude <small class="text-muted">{{ __('app.common.optional') }}</small></label>
            <input type="text"
                   id="{{ $latId }}"
                   name="{{ $latName }}"
                   inputmode="decimal"
                   @if($readonlyInputs) readonly @endif
                   placeholder="{{ $readonlyInputs ? __('app.map.coord_placeholder') : '-6.2000000' }}"
                   class="form-control @if($readonlyInputs) bg-body-tertiary @endif @if($latError) is-invalid @endif"
                   value="{{ $latValue }}">
            @error($latName)
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-6">
            <label for="{{ $lngId }}" class="form-label">Longitude <small class="text-muted">{{ __('app.common.optional') }}</small></label>
            <input type="text"
                   id="{{ $lngId }}"
                   name="{{ $lngName }}"
                   inputmode="decimal"
                   @if($readonlyInputs) readonly @endif
                   placeholder="{{ $readonlyInputs ? __('app.map.coord_placeholder') : '106.8166667' }}"
                   class="form-control @if($readonlyInputs) bg-body-tertiary @endif @if($lngError) is-invalid @endif"
                   value="{{ $lngValue }}">
            @error($lngName)
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
@endif

@once
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('js/map-search.js') }}" data-setorku-map-search-script defer></script>
<script src="{{ asset('js/map-picker.js') }}" data-setorku-map-picker-script defer></script>
@endonce
