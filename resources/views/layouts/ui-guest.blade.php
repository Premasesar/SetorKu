<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SetorKu') — SetorKu</title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- SetorKu Theme (Ecological Modernism) -->
    <link href="{{ asset('css/setorku-theme.css') }}" rel="stylesheet">
    <style>
        /* Panel Kiri: Gradasi hijau gelap yang meredup halus tanpa pantulan putih mencolok */
        .sk-guest__aside {
            position: relative;
            background-image: 
                linear-gradient(
                    90deg, 
                    rgba(5, 30, 18, 0.94) 0%, 
                    rgba(8, 44, 27, 0.84) 65%, 
                    rgba(18, 68, 43, 0.72) 90%,
                    rgba(42, 98, 68, 0.55) 100%
                ),
                url("{{ asset('images/bank-sampah.jpg') }}"),
                url("https://images.unsplash.com/photo-1595278069441-2cf29f8005a4?auto=format&fit=crop&w=1200&q=80") !important;
            background-size: cover !important;
            background-position: center center !important;
            background-repeat: no-repeat !important;
        }

        /* Transisi perbatasan menggunakan warna hijau sage redup (bukan putih terang) */
        .sk-guest__aside::after {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 32px;
            background: linear-gradient(90deg, rgba(212, 228, 218, 0) 0%, rgba(212, 228, 218, 0.65) 100%);
            pointer-events: none;
        }

        /* Panel Kanan: Warna putih dipudarkan menjadi hijau sage pastel yang teduh di mata */
        .sk-guest__panel {
            background: linear-gradient(90deg, #d4e4da 0%, #e1ede5 30%, #eaf2ed 100%) !important;
        }

        /* Wrapper Kartu Form */
        .sk-guest__card {
            position: relative;
            z-index: 1;
        }

        /* Aura cahaya hijau di belakang kotak form */
        .sk-guest__card::before {
            content: "";
            position: absolute;
            inset: -28px;
            background: radial-gradient(
                circle,
                rgba(20, 118, 72, 0.30) 0%,
                rgba(15, 98, 58, 0.15) 55%,
                rgba(225, 237, 229, 0) 78%
            );
            border-radius: 32px;
            filter: blur(20px);
            z-index: -1;
            pointer-events: none;
        }

        /* Kotak Form: Putih gading/sage lembut dengan pendaran cahaya hijau */
        .sk-guest__card .card {
            background-color: rgba(233, 240, 234, 0.86) !important;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(25, 135, 84, 0.24) !important;
            box-shadow: 
                0 0 40px 8px rgba(20, 118, 72, 0.22),
                0 12px 28px -6px rgba(6, 44, 27, 0.15) !important;
        }
    </style>
    @stack('styles')
</head>
<body class="sk-theme">
    <div class="sk-guest">
        {{-- Panel Kiri: Identitas & Informasi Layanan SetorKu --}}
        <aside class="sk-guest__aside">
            <div class="d-flex align-items-center gap-3">
                <span class="sk-logo" style="width:2.5rem;height:2.5rem;font-size:1.25rem;">
                    <i class="bi bi-recycle"></i>
                </span>
                <div>
                    <div class="fw-bold fs-5 text-white lh-1">SetorKu</div>
                    <small class="sk-sidebar__subtitle">Sistem Informasi Bank Sampah</small>
                </div>
            </div>

            <div class="my-auto py-3">
                <span class="sk-hero-chip mb-3">
                    <i class="bi bi-shield-check"></i> Transparan &bull; Terukur &bull; Akuntabel
                </span>
                <h1 class="sk-guest__headline">
                    @yield('aside_title', 'Kelola Setoran Sampah & Tabungan Nasabah dalam Satu Portal.')
                </h1>
                <p class="sk-guest__lead mb-0">
                    @yield('aside_subtitle', 'Pencatatan setoran terpilah dengan snapshot harga resmi, penarikan saldo terverifikasi, dan penjemputan terjadwal untuk nasabah, petugas, serta pengelola bank sampah.')
                </p>

                <ul class="sk-guest__points">
                    <li>
                        <i class="bi bi-calculator"></i>
                        <div>
                            <strong>Timbangan & Harga Snapshot Akurat</strong>
                            Nilai setoran dihitung otomatis dan tersimpan permanen pada buku saldo nasabah.
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-truck"></i>
                        <div>
                            <strong>Penjemputan Terjadwal & Rute Teroptimasi</strong>
                            Pengajuan penjemputan nasabah dijadwalkan dengan rute petugas yang terukur.
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-qr-code-scan"></i>
                        <div>
                            <strong>Kartu QR & Bukti Transaksi Resmi</strong>
                            Identifikasi cepat nasabah serta riwayat bukti setoran dan penarikan yang rapi.
                        </div>
                    </li>
                </ul>
            </div>

            <p class="sk-guest__copy">
                &copy; {{ date('Y') }} SetorKu — Capstone Project
            </p>
        </aside>

        {{-- Panel Kanan: Area Interaksi Form --}}
        <main class="sk-guest__panel">
            <div class="sk-guest__card @yield('card_class')">
                @yield('content')
            </div>
        </main>
    </div>

    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>