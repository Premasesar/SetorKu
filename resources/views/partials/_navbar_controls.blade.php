@php
    $onDark = $onDark ?? false;
@endphp
<div class="sk-utility-controls">
    @include('partials._locale_switcher', ['onDark' => $onDark])
    @include('partials._theme_toggle', ['onDark' => $onDark])
</div>
