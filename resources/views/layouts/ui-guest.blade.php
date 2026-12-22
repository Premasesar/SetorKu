<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials._theme_init')
    <title>@yield('title', 'SetorKu') — SetorKu</title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- SetorKu Theme -->
    <link href="{{ asset('css/setorku-theme.css') }}?v={{ filemtime(public_path('css/setorku-theme.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/theme-mode.css') }}?v={{ filemtime(public_path('css/theme-mode.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="sk-theme">
    @php
        $guestHeroPhoto = file_exists(public_path('images/bank-sampah.jpg'))
            ? asset('images/bank-sampah.jpg')
            : 'https://images.unsplash.com/photo-1595278069441-2cf29f8005a4?auto=format&fit=crop&w=1200&q=80';
    @endphp
    <div class="sk-guest" style="--sk-guest-photo: url('{{ $guestHeroPhoto }}');">
        {{-- Panel Kiri (Desktop) / Copyright Bawah (Mobile): Identitas & Informasi Layanan SetorKu --}}
        <aside class="sk-guest__aside">
            <div class="d-none d-lg-flex align-items-center gap-3">
                <span class="sk-logo" style="width:2.5rem;height:2.5rem;font-size:1.25rem;">
                    <i class="bi bi-recycle"></i>
                </span>
                <div>
                    <div class="fw-bold fs-5 text-white lh-1">SetorKu</div>
                    <small class="sk-sidebar__subtitle">{{ __('app.app_tagline') }}</small>
                </div>
            </div>

            <div class="d-none d-lg-block my-auto py-3">
                <span class="sk-hero-chip mb-3">
                    <i class="bi bi-shield-check"></i> {{ __('app.guest.badge') }}
                </span>
                <h1 class="sk-guest__headline">
                    @yield('aside_title', __('app.guest.aside_title'))
                </h1>
                <p class="sk-guest__lead mb-0">
                    @yield('aside_subtitle', __('app.guest.aside_subtitle'))
                </p>

                <ul class="sk-guest__points">
                    <li>
                        <i class="bi bi-calculator"></i>
                        <div>
                            <strong>{{ __('app.guest.point_1_title') }}</strong>
                            {{ __('app.guest.point_1_desc') }}
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-truck"></i>
                        <div>
                            <strong>{{ __('app.guest.point_2_title') }}</strong>
                            {{ __('app.guest.point_2_desc') }}
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-qr-code-scan"></i>
                        <div>
                            <strong>{{ __('app.guest.point_3_title') }}</strong>
                            {{ __('app.guest.point_3_desc') }}
                        </div>
                    </li>
                </ul>
            </div>

            <p class="sk-guest__copy">
                &copy; {{ date('Y') }} {{ __('app.guest.copyright') }}
            </p>
        </aside>

        {{-- Panel Kanan: Area Interaksi Form --}}
        <main class="sk-guest__panel">
            <div class="sk-guest__toolbar">
                @include('partials._navbar_controls', ['onDark' => false])
            </div>
            <div class="sk-guest__card @yield('card_class')">
                @yield('content')
            </div>
        </main>
    </div>

    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/theme-mode.js') }}?v={{ filemtime(public_path('js/theme-mode.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>