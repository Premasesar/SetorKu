@extends('layouts.ui-nasabah')

@section('title', 'Detail Penjemputan ' . $pickupRequest->code)

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<style>
    #detail-map { height: 280px; width: 100%; border-radius: var(--sk-radius-md, 0.5rem); z-index: 0; }
</style>
@endpush

@section('hero')
<x-page-hero
    :title="'Penjemputan ' . $pickupRequest->code"
    icon="bi-truck"
    :breadcrumbs="[
        ['label' => 'Portal Nasabah', 'url' => route('nasabah.dashboard')],
        ['label' => 'Penjemputan Saya', 'url' => route('nasabah.penjemputan.index')],
        $pickupRequest->code,
    ]"
>
    <x-slot:meta>
        <x-status-pill :status="$pickupRequest->status" :label="$pickupRequest->statusLabel()" />
    </x-slot:meta>

    Rincian status pengajuan, jadwal petugas, lokasi penjemputan, dan hasil setoran.

    <x-slot:actions>
        <a href="{{ route('nasabah.penjemputan.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke daftar penjemputan
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
@if($pickupRequest->status === \App\Models\PickupRequest::STATUS_DITOLAK && $pickupRequest->rejection_reason)
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-octagon-fill me-1"></i>
        <strong>Alasan Penolakan:</strong> {{ $pickupRequest->rejection_reason }}
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-info-circle me-2 text-success"></i>Informasi Penjemputan
                </h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0 g-2">
                    <dt class="col-sm-5 text-muted">Kode Pengajuan</dt>
                    <dd class="col-sm-7 mb-1"><code>{{ $pickupRequest->code }}</code></dd>

                    <dt class="col-sm-5 text-muted">Status</dt>
                    <dd class="col-sm-7 mb-1"><x-status-pill :status="$pickupRequest->status" :label="$pickupRequest->statusLabel()" /></dd>

                    <dt class="col-sm-5 text-muted">Tanggal Diajukan</dt>
                    <dd class="col-sm-7 mb-1">{{ $pickupRequest->requested_date?->format('d-m-Y') }}</dd>

                    <dt class="col-sm-5 text-muted">Jadwal Penjemputan</dt>
                    <dd class="col-sm-7 mb-1">{{ $pickupRequest->scheduled_date?->format('d-m-Y') ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Petugas Penjemput</dt>
                    <dd class="col-sm-7 mb-1">{{ $pickupRequest->officer?->name ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Waktu Selesai</dt>
                    <dd class="col-sm-7 mb-1">{{ $pickupRequest->completed_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Alamat</dt>
                    <dd class="col-sm-7 mb-1">{!! nl2br(e($pickupRequest->address)) !!}</dd>

                    <dt class="col-sm-5 text-muted">Koordinat</dt>
                    <dd class="col-sm-7 mb-1"><code>{{ $pickupRequest->latitude }}, {{ $pickupRequest->longitude }}</code></dd>

                    <dt class="col-sm-5 text-muted">Catatan Sampah</dt>
                    <dd class="col-sm-7 mb-0">{{ $pickupRequest->notes ?: '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-geo-alt me-2 text-success"></i>Lokasi Penjemputan
                </h2>
                <small class="text-muted"><code>{{ $pickupRequest->latitude }}, {{ $pickupRequest->longitude }}</code></small>
            </div>
            <div class="card-body">
                <div id="detail-map" class="border"></div>
            </div>
        </div>
    </div>
</div>

@if($pickupRequest->deposits->isNotEmpty())
    <div class="card shadow-sm mt-3">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">
                <i class="bi bi-receipt me-2 text-success"></i>Daftar Bukti Setoran Hasil Penjemputan
            </h2>
        </div>
        <div class="card-body">
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Setoran</th>
                            <th>Jenis Sampah</th>
                            <th class="text-end">Berat</th>
                            <th class="text-end">Harga Snapshot</th>
                            <th class="text-end">Total Nilai</th>
                            <th class="text-end">Bukti</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pickupRequest->deposits as $deposit)
                            <tr>
                                <td><code>{{ $deposit->code }}</code></td>
                                <td>{{ $deposit->wasteType?->name }}</td>
                                <td class="text-end">{{ number_format($deposit->weight, 3, ',', '.') }} {{ $deposit->wasteType?->unit }}</td>
                                <td class="text-end">Rp {{ number_format($deposit->price_per_unit, 2, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-success">Rp {{ number_format($deposit->total_value, 2, ',', '.') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('nasabah.riwayat.deposit', $deposit) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-receipt me-1"></i>Bukti
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none">
                @foreach($pickupRequest->deposits as $deposit)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <code>{{ $deposit->code }}</code>
                            <span class="fw-semibold text-success">Rp {{ number_format($deposit->total_value, 2, ',', '.') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Jenis Sampah</span>
                            <span class="sk-mobile-card__value">{{ $deposit->wasteType?->name }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Berat</span>
                            <span class="sk-mobile-card__value">{{ number_format($deposit->weight, 3, ',', '.') }} {{ $deposit->wasteType?->unit }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Harga Snapshot</span>
                            <span class="sk-mobile-card__value">Rp {{ number_format($deposit->price_per_unit, 2, ',', '.') }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route('nasabah.riwayat.deposit', $deposit) }}" class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-receipt me-1"></i>Bukti
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

<div class="mt-3">
    <a href="{{ route('nasabah.penjemputan.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke daftar penjemputan
    </a>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const lat = {{ (float) $pickupRequest->latitude }};
    const lng = {{ (float) $pickupRequest->longitude }};
    const map = L.map('detail-map').setView([lat, lng], 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    L.marker([lat, lng]).addTo(map);
});
</script>
@endpush
