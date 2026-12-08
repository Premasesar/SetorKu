{{-- Form bersama tambah/ubah nasabah. Saldo sengaja tidak ada di form. --}}
@php($isEdit = isset($customer))

@if($errors->any())
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ __('app.customers.save_error') }}
    </div>
@endif

<div class="sk-form-section">
    <div class="sk-form-section__title">
        <i class="bi bi-person-vcard" aria-hidden="true"></i> {{ __('app.customers.section_data') }}
    </div>

    <div class="mb-3">
        <label for="name" class="form-label">{{ __('app.customers.field_name') }} <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" maxlength="255"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $customer->name ?? '') }}" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="address" class="form-label">{{ __('app.customers.field_address') }} <span class="text-danger">*</span></label>
        <textarea id="address" name="address" rows="3" maxlength="1000"
                  class="form-control @error('address') is-invalid @enderror" required>{{ old('address', $customer->address ?? '') }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="phone" class="form-label">{{ __('app.customers.field_phone') }} <small class="text-muted">{{ __('app.common.optional') }}</small></label>
        <input type="text" id="phone" name="phone" maxlength="30" placeholder="081234567890"
               class="form-control @error('phone') is-invalid @enderror"
               value="{{ old('phone', $customer->phone ?? '') }}">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">{{ __('app.map.title_optional') }}</label>
        <div class="form-text mt-0 mb-2">{{ __('app.map.hint_edit') }}</div>
        @include('partials._map_search', ['id' => 'customer-map-search'])
        <div id="customer-form-map" class="border" style="height: 280px; width: 100%; border-radius: var(--sk-radius-md, 0.5rem); z-index: 0;"></div>
    </div>

    <div class="row g-3 mb-0">
        <div class="col-md-6">
            <label for="latitude" class="form-label">Latitude <small class="text-muted">{{ __('app.common.optional') }}</small></label>
            <input type="text" id="latitude" name="latitude" inputmode="decimal" placeholder="-6.2000000"
                   class="form-control @error('latitude') is-invalid @enderror"
                   value="{{ old('latitude', $customer->latitude ?? '') }}">
            @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="longitude" class="form-label">Longitude <small class="text-muted">{{ __('app.common.optional') }}</small></label>
            <input type="text" id="longitude" name="longitude" inputmode="decimal" placeholder="106.8166667"
                   class="form-control @error('longitude') is-invalid @enderror"
                   value="{{ old('longitude', $customer->longitude ?? '') }}">
            @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

@once
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('js/map-search.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.SetorKuMapSearch && typeof window.SetorKuMapSearch.initInteractiveMap === 'function') {
        window.SetorKuMapSearch.initInteractiveMap({
            mapId: 'customer-form-map',
            searchInputId: 'customer-map-search',
            latInputId: 'latitude',
            lngInputId: 'longitude',
            defaultLat: -7.7970680,
            defaultLng: 110.3705290,
            defaultZoom: 13,
            selectedZoom: 16
        });
    }
});
</script>
@endpush
@endonce

<div class="sk-form-section">
    <div class="sk-form-section__title">
        <i class="bi bi-shield-lock" aria-hidden="true"></i> {{ __('app.customers.section_account') }}
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('app.customers.field_email') }} <span class="text-danger">*</span></label>
        <input type="email" id="email" name="email" maxlength="255"
               class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email', $customer->user->email ?? '') }}" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @unless($isEdit)
        <div class="row g-3 mb-0">
            <div class="col-md-6">
                <x-password-input
                    name="password"
                    id="password"
                    :label="__('app.customers.field_password')"
                    autocomplete="new-password"
                    :help-text="__('app.customers.password_help')"
                    minlength="8"
                    :required="true"
                    :required-indicator="true"
                />
            </div>
            <div class="col-md-6">
                <x-password-input
                    name="password_confirmation"
                    id="password_confirmation"
                    :label="__('app.customers.field_password_confirm')"
                    autocomplete="new-password"
                    minlength="8"
                    :required="true"
                    :required-indicator="true"
                />
            </div>
        </div>
    @endunless
</div>

<div class="alert alert-light border small mb-0">
    <i class="bi bi-info-circle"></i> {{ __('app.customers.balance_notice') }}
</div>
