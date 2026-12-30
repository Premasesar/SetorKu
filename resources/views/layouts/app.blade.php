<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials._theme_init')
    <title>@yield('title', 'SetorKu') — SetorKu</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/theme-mode.css') }}?v={{ filemtime(public_path('css/theme-mode.css')) }}" rel="stylesheet">
    <style>
        body { background-color: var(--sk-bg); color: var(--sk-text); }
        .sidebar {
            min-height: 100vh;
            background-color: var(--sk-primary);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 0.75rem 1rem;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255,255,255,0.15);
            border-radius: 0.375rem;
        }
        .sidebar .brand-text {
            color: #fff;
            font-weight: 700;
            font-size: 1.25rem;
        }
        .content-wrapper {
            min-height: 100vh;
        }
        .badge-admin { background-color: #0d6efd; }
        .badge-petugas { background-color: #ffc107; color: #000; }
        .badge-nasabah { background-color: #198754; }
    </style>
    @stack('styles')
</head>
<body>
    <div class="d-flex">
        {{-- Sidebar --}}
        <nav class="sidebar d-none d-md-flex flex-column p-3" style="width: 250px;">
            <div class="mb-4 d-flex align-items-start justify-content-between gap-2">
                <div>
                    <span class="brand-text"><i class="bi bi-recycle"></i> SetorKu</span>
                    <br>
                    <small class="text-white-50">{{ __('app.bank_sampah') }}</small>
                </div>
                @include('partials._navbar_controls', ['onDark' => true])
            </div>

            <ul class="nav flex-column">
                @auth
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route(auth()->user()->role . '.dashboard') }}">
                            <i class="bi bi-house-door"></i> {{ __('app.nav.dashboard') }}
                        </a>
                    </li>

                    @if(auth()->user()->isAdmin())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.nasabah.*') ? 'active' : '' }}" href="{{ route('admin.nasabah.index') }}">
                                <i class="bi bi-people"></i> {{ __('app.nav.customers') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.petugas.*') ? 'active' : '' }}" href="{{ route('admin.petugas.index') }}">
                                <i class="bi bi-person-badge"></i> {{ __('app.nav.officers') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.jenis-sampah.*') ? 'active' : '' }}" href="{{ route('admin.jenis-sampah.index') }}">
                                <i class="bi bi-tags"></i> {!! __('app.nav.waste_types') !!}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.setoran.*') ? 'active' : '' }}" href="{{ route('admin.setoran.index') }}">
                                <i class="bi bi-arrow-down-circle"></i> {{ __('app.nav.deposits_history') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.penarikan.*') ? 'active' : '' }}" href="{{ route('admin.penarikan.index') }}">
                                <i class="bi bi-arrow-up-circle"></i> {{ __('app.nav.withdrawals_history') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.penjemputan.*') ? 'active' : '' }}" href="{{ route('admin.penjemputan.index') }}">
                                <i class="bi bi-truck"></i> {{ __('app.nav.pickups') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.rute.*') ? 'active' : '' }}" href="{{ route('admin.rute.index') }}">
                                <i class="bi bi-signpost-split"></i> {{ __('app.nav.routes') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}" href="{{ route('admin.laporan.index') }}">
                                <i class="bi bi-journal-text"></i> {{ __('app.nav.monthly_reports') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.dampak.*') ? 'active' : '' }}" href="{{ route('admin.dampak.index') }}">
                                <i class="bi bi-bar-chart-line"></i> {{ __('app.nav.impact') }}
                            </a>
                        </li>
                    @endif

                    @if(auth()->user()->isPetugas())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('petugas.penjemputan.*') ? 'active' : '' }}" href="{{ route('petugas.penjemputan.index') }}">
                                <i class="bi bi-truck"></i> {{ __('app.nav.officer_pickups') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('petugas.nasabah.*') ? 'active' : '' }}" href="{{ route('petugas.nasabah.index') }}">
                                <i class="bi bi-people"></i> {{ __('app.nav.customers') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('petugas.jenis-sampah.*') ? 'active' : '' }}" href="{{ route('petugas.jenis-sampah.index') }}">
                                <i class="bi bi-tags"></i> {!! __('app.nav.waste_types') !!}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('petugas.setoran.*') ? 'active' : '' }}" href="{{ route('petugas.setoran.index') }}">
                                <i class="bi bi-arrow-down-circle"></i> {{ __('app.nav.deposits') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('petugas.penarikan.*') && request()->query('status') !== \App\Models\Withdrawal::STATUS_MENUNGGU ? 'active' : '' }}" href="{{ route('petugas.penarikan.index') }}">
                                <i class="bi bi-arrow-up-circle"></i> {{ __('app.nav.withdrawals') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('petugas.penarikan.index') && request()->query('status') === \App\Models\Withdrawal::STATUS_MENUNGGU ? 'active' : '' }}" href="{{ route('petugas.penarikan.index', ['status' => \App\Models\Withdrawal::STATUS_MENUNGGU]) }}">
                                <i class="bi bi-hourglass-split"></i> {{ __('app.nav.pending_withdrawals') }}
                            </a>
                        </li>
                    @endif

                    @if(auth()->user()->isNasabah())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('nasabah.penjemputan.*') ? 'active' : '' }}" href="{{ route('nasabah.penjemputan.index') }}">
                                <i class="bi bi-truck"></i> {{ __('app.nav.pickups') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('nasabah.riwayat.*') ? 'active' : '' }}" href="{{ route('nasabah.riwayat.index') }}">
                                <i class="bi bi-clock-history"></i> {{ __('app.nav.transactions') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('nasabah.penarikan.*') ? 'active' : '' }}" href="{{ route('nasabah.penarikan.create') }}">
                                <i class="bi bi-cash-coin"></i> {{ __('app.nav.withdraw_balance') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('nasabah.berita.*') ? 'active' : '' }}" href="{{ route('nasabah.berita.index') }}">
                                <i class="bi bi-newspaper"></i> {{ __('app.nav.news') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('nasabah.kartu.*') ? 'active' : '' }}" href="{{ route('nasabah.kartu.show') }}">
                                <i class="bi bi-qr-code"></i> {{ __('app.nav.my_card') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('nasabah.profil.*') ? 'active' : '' }}" href="{{ route('nasabah.profil.edit') }}">
                                <i class="bi bi-person-gear"></i> {{ __('app.nav.my_profile') }}
                            </a>
                        </li>
                    @endif
                @endauth
            </ul>

            {{-- Logout --}}
            @auth
            <div class="mt-auto">
                <hr class="text-white-50">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link border-0 bg-transparent w-100 text-start">
                        <i class="bi bi-box-arrow-left"></i> {{ __('app.nav.logout') }}
                    </button>
                </form>
            </div>
            @endauth
        </nav>

        {{-- Main Content --}}
        <div class="content-wrapper flex-grow-1">
            {{-- Top Navbar (mobile) --}}
            <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm d-md-none">
                <div class="container-fluid">
                    <a class="navbar-brand text-success fw-bold" href="#">
                        <i class="bi bi-recycle"></i> SetorKu
                    </a>
                    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>
            </nav>

            {{-- Mobile Offcanvas Sidebar --}}
            <div class="offcanvas offcanvas-end bg-success text-white" id="mobileSidebar">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title"><i class="bi bi-recycle"></i> SetorKu</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="nav flex-column">
                        @auth
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route(auth()->user()->role . '.dashboard') }}">
                                <i class="bi bi-house-door"></i> {{ __('app.nav.dashboard') }}
                            </a>
                        </li>
                        @if(auth()->user()->isAdmin())
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.nasabah.index') }}">
                                <i class="bi bi-people"></i> {{ __('app.nav.customers') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.petugas.index') }}">
                                <i class="bi bi-person-badge"></i> {{ __('app.nav.officers') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.jenis-sampah.index') }}">
                                <i class="bi bi-tags"></i> {!! __('app.nav.waste_types') !!}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.setoran.index') }}">
                                <i class="bi bi-arrow-down-circle"></i> {{ __('app.nav.deposits_history') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.penarikan.index') }}">
                                <i class="bi bi-arrow-up-circle"></i> {{ __('app.nav.withdrawals_history') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.penjemputan.index') }}">
                                <i class="bi bi-truck"></i> {{ __('app.nav.pickups') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.rute.index') }}">
                                <i class="bi bi-signpost-split"></i> {{ __('app.nav.routes') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.laporan.index') }}">
                                <i class="bi bi-journal-text"></i> {{ __('app.nav.monthly_reports') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('admin.dampak.index') }}">
                                <i class="bi bi-bar-chart-line"></i> {{ __('app.nav.impact') }}
                            </a>
                        </li>
                        @endif
                        @if(auth()->user()->isPetugas())
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('petugas.penjemputan.index') }}">
                                <i class="bi bi-truck"></i> {{ __('app.nav.officer_pickups') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('petugas.nasabah.index') }}">
                                <i class="bi bi-people"></i> {{ __('app.nav.customers') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('petugas.jenis-sampah.index') }}">
                                <i class="bi bi-tags"></i> {!! __('app.nav.waste_types') !!}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('petugas.setoran.index') }}">
                                <i class="bi bi-arrow-down-circle"></i> {{ __('app.nav.deposits') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('petugas.penarikan.index') }}">
                                <i class="bi bi-arrow-up-circle"></i> {{ __('app.nav.withdrawals') }}
                            </a>
                        </li>
                        @endif
                        @if(auth()->user()->isNasabah())
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('nasabah.penjemputan.index') }}">
                                <i class="bi bi-truck"></i> {{ __('app.nav.pickups') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('nasabah.riwayat.index') }}">
                                <i class="bi bi-clock-history"></i> {{ __('app.nav.transactions') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="{{ route('nasabah.kartu.show') }}">
                                <i class="bi bi-qr-code"></i> {{ __('app.nav.my_card') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white {{ request()->routeIs('nasabah.profil.*') ? 'active' : '' }}" href="{{ route('nasabah.profil.edit') }}">
                                <i class="bi bi-person-gear"></i> {{ __('app.nav.my_profile') }}
                            </a>
                        </li>
                        @endif
                        @endauth
                    </ul>
                    @auth
                    <hr class="text-white-50">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link border-0 bg-transparent text-white">
                            <i class="bi bi-box-arrow-left"></i> {{ __('app.nav.logout') }}
                        </button>
                    </form>
                    @endauth
                </div>
            </div>

            {{-- Page Content --}}
            <div class="p-4">
                {{-- Flash Messages --}}
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/theme-mode.js') }}?v={{ filemtime(public_path('js/theme-mode.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
