@php
    $onDark = $onDark ?? false;
    $currentLocale = app()->getLocale();
    $switchClass = $onDark ? 'sk-lang-switch sk-lang-switch--on-dark' : 'sk-lang-switch';
@endphp
<div class="{{ $switchClass }}" role="group" aria-label="{{ __('app.lang.label') }}">
    <a href="{{ route('locale.switch', 'id') }}"
       class="sk-lang-switch__item {{ $currentLocale === 'id' ? 'active' : '' }}"
       hreflang="id"
       title="{{ __('app.lang.id') }}"
       aria-current="{{ $currentLocale === 'id' ? 'true' : 'false' }}">ID</a>
    <a href="{{ route('locale.switch', 'en') }}"
       class="sk-lang-switch__item {{ $currentLocale === 'en' ? 'active' : '' }}"
       hreflang="en"
       title="{{ __('app.lang.en') }}"
       aria-current="{{ $currentLocale === 'en' ? 'true' : 'false' }}">EN</a>
</div>
