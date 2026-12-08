@php
    $onDark = $onDark ?? false;
    $toggleClass = $onDark ? 'sk-theme-toggle sk-theme-toggle--on-dark' : 'sk-theme-toggle';
@endphp
<button type="button"
        class="{{ $toggleClass }}"
        data-theme-toggle
        data-label-light="{{ __('app.theme.switch_to_light') }}"
        data-label-dark="{{ __('app.theme.switch_to_dark') }}"
        aria-label="{{ __('app.theme.toggle') }}"
        title="{{ __('app.theme.toggle') }}">
    <i class="bi bi-moon-stars-fill" data-theme-icon aria-hidden="true"></i>
</button>
