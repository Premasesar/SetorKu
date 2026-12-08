@extends('layouts.ui-nasabah')

@section('title', 'Profil Saya')

@section('hero')
<x-page-hero
    title="Profil Saya"
    icon="bi-person-gear"
    :breadcrumbs="[['label' => 'Portal Nasabah', 'url' => route('nasabah.dashboard')], 'Profil Saya']"
>
    Informasi akun, data diri, dan titik lokasi rumah untuk {{ $customer->name }} ({{ $customer->code }}).

    <x-slot:actions>
        <a href="{{ route('nasabah.profil.ubah') }}" class="btn btn-light fw-semibold">
            <i class="bi bi-pencil-square me-1"></i> Ubah Profil
        </a>
        <a href="{{ route('nasabah.dashboard') }}" class="btn btn-outline-secondary">
            Kembali
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
@php
    $hasCoords = ($customer->latitude !== null && $customer->longitude !== null);
    $phoneDisplay = ($customer->phone !== null && trim((string) $customer->phone) !== '')
        ? $customer->phone
        : '-';
@endphp

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-person-badge me-2 text-success"></i>Informasi Akun
                </h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0 g-2">
                    <dt class="col-5 text-muted">Kode</dt>
                    <dd class="col-7 mb-1"><code>{{ $customer->code }}</code></dd>

                    <dt class="col-5 text-muted">Peran</dt>
                    <dd class="col-7 mb-1"><x-status-pill status="nasabah" label="Nasabah" /></dd>

                    <dt class="col-5 text-muted">Email</dt>
                    <dd class="col-7 mb-1 text-break">{{ auth()->user()->email }}</dd>

                    <dt class="col-5 text-muted">Saldo</dt>
                    <dd class="col-7 fw-bold text-success mb-0">Rp {{ number_format($customer->balance, 2, ',', '.') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-card-text me-2 text-success"></i>Data Diri
                </h2>
            </div>
            <div class="card-body">
                <dl class="row mb-3">
                    <dt class="col-sm-4 text-muted">Nama Lengkap</dt>
                    <dd class="col-sm-8">{{ $customer->name }}</dd>

                    <dt class="col-sm-4 text-muted">Alamat</dt>
                    <dd class="col-sm-8">{!! nl2br(e($customer->address)) !!}</dd>

                    <dt class="col-sm-4 text-muted">No. HP</dt>
                    <dd class="col-sm-8">{{ $phoneDisplay }}</dd>

                    <dt class="col-sm-4 text-muted">Koordinat</dt>
                    <dd class="col-sm-8 mb-0">
                        @if($hasCoords)
                            <code>{{ $customer->latitude }}, {{ $customer->longitude }}</code>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </dd>
                </dl>

                @if($hasCoords)
                    <x-map-picker
                        id="profile-readonly-map"
                        mode="view"
                        :lat-value="$customer->latitude"
                        :lng-value="$customer->longitude"
                        title="Titik Lokasi Rumah"
                        :hint="null"
                        height="300px"
                    />
                @else
                    <div class="alert alert-light border mb-0">
                        <i class="bi bi-geo-alt text-muted me-1"></i> Titik lokasi rumah belum ditentukan.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
