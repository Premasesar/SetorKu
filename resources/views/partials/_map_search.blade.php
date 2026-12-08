{{-- Kotak pencarian lokasi peta (Nominatim proxy /api/geocode) — dipakai ulang oleh map-picker dan halaman peta lain --}}
@php
    $searchId = $id ?? 'map-search-input';
@endphp
<div class="sk-map-search mb-2"
     data-map-search
     data-geocode-url="{{ route('api.geocode') }}"
     data-msg-loading="{{ __('app.map.search_loading') }}"
     data-msg-empty="{{ __('app.map.search_empty') }}"
     data-msg-too-short="{{ __('app.map.search_too_short') }}"
     data-msg-error="{{ __('app.map.search_error') }}"
     data-msg-rate-limited="{{ __('app.map.search_rate_limited') }}">
    <label for="{{ $searchId }}" class="visually-hidden">{{ __('app.map.search_label') }}</label>
    <div class="input-group input-group-sm">
        <span class="input-group-text" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
        <input type="search"
               id="{{ $searchId }}"
               class="form-control"
               placeholder="{{ __('app.map.search_placeholder') }}"
               autocomplete="off"
               maxlength="150"
               data-map-search-input
               aria-autocomplete="list"
               aria-controls="{{ $searchId }}-results"
               aria-expanded="false">
        <button type="button"
                class="btn btn-outline-success"
                data-map-search-btn
                aria-label="{{ __('app.map.search_btn') }}">
            <i class="bi bi-search" aria-hidden="true"></i>
            <span class="d-none d-sm-inline ms-1">{{ __('app.map.search_btn') }}</span>
        </button>
    </div>
    <div id="{{ $searchId }}-results"
         class="sk-map-search__dropdown d-none"
         role="listbox"
         data-map-search-results></div>
</div>
