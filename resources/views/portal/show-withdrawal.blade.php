@extends('layouts.ui-nasabah')

@section('title', 'Bukti Penarikan Saya')

@push('styles')
<style>
    @media print {
        .sk-nasabah-header,
        .sk-footer {
            display: none !important;
        }
    }
</style>
@endpush

@section('hero')
<div class="d-print-none">
    <x-page-hero
        title="Bukti Penarikan Saldo"
        icon="bi-receipt"
        :breadcrumbs="[
            ['label' => 'Portal Nasabah', 'url' => route('nasabah.dashboard')],
            ['label' => 'Riwayat Transaksi', 'url' => route('nasabah.riwayat.index')],
            'Bukti ' . $withdrawal->code,
        ]"
    >
        Rincian transaksi penarikan saldo {{ $withdrawal->code }} &mdash; {{ $withdrawal->customer?->name ?? '-' }}

        <x-slot:actions>
            <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Riwayat Transaksi
            </a>
            <button type="button" onclick="window.print()" class="btn btn-light btn-sm fw-semibold">
                <i class="bi bi-printer me-1"></i>Cetak Bukti
            </button>
        </x-slot:actions>
    </x-page-hero>
</div>
@endsection

@section('content')
<div class="card sk-card shadow-sm mx-auto" style="max-width: 680px;">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold"><i class="bi bi-receipt me-1"></i> Bukti Penarikan Saldo — SetorKu</span>
        <code class="text-white fw-bold">{{ $withdrawal->code }}</code>
    </div>
    <div class="card-body p-4">
        <dl class="row mb-0 g-2">
            <dt class="col-sm-5 text-muted">Kode Transaksi</dt>
            <dd class="col-sm-7"><code class="fw-bold">{{ $withdrawal->code }}</code></dd>

            <dt class="col-sm-5 text-muted">Waktu Transaksi</dt>
            <dd class="col-sm-7">{{ $withdrawal->created_at?->format('d-m-Y H:i:s') }}</dd>

            <dt class="col-sm-5 text-muted">Nasabah</dt>
            <dd class="col-sm-7 fw-semibold">{{ $withdrawal->customer?->name }} (<code>{{ $withdrawal->customer?->code }}</code>)</dd>

            <dt class="col-sm-5 text-muted">Petugas Pencatat</dt>
            <dd class="col-sm-7">{{ $withdrawal->officer?->name }}</dd>

            <div class="col-12"><hr class="my-2"></div>

            <dt class="col-sm-5 fs-5 fw-bold">Nominal Penarikan</dt>
            <dd class="col-sm-7 fs-5 fw-bold text-danger mb-0">Rp {{ number_format($withdrawal->amount, 2, ',', '.') }}</dd>
        </dl>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between gap-2 d-print-none py-3">
        <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Riwayat Transaksi
        </a>
        <button type="button" onclick="window.print()" class="btn btn-outline-primary">
            <i class="bi bi-printer me-1"></i>Cetak Bukti
        </button>
    </div>
</div>
@endsection
