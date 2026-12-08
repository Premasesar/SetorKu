@extends('layouts.ui-nasabah')

@section('title', 'Penjemputan Sampah')

@section('hero')
<x-page-hero
    title="Penjemputan Sampah"
    icon="bi-truck"
    :breadcrumbs="[['label' => 'Portal Nasabah', 'url' => route('nasabah.dashboard')], 'Penjemputan Sampah']"
    :badge="$pickups->total() . ' Pengajuan'"
>
    Daftar pengajuan penjemputan sampah untuk {{ $customer->name }} ({{ $customer->code }}).

    <x-slot:actions>
        <a href="{{ route('nasabah.penjemputan.create') }}" class="btn btn-light fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> Ajukan Penjemputan Baru
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-list-check me-2 text-success"></i>Daftar Pengajuan Penjemputan
        </h2>
        <span class="text-muted small">Total {{ number_format($pickups->total(), 0, ',', '.') }} pengajuan</span>
    </div>
    <div class="card-body">
        @if($pickups->isEmpty())
            <x-empty-state
                icon="bi-truck"
                message="Belum ada pengajuan penjemputan sampah."
            >
                <a href="{{ route('nasabah.penjemputan.create') }}" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Ajukan Penjemputan Baru
                </a>
            </x-empty-state>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Tgl Pengajuan</th>
                            <th>Jadwal Jemput</th>
                            <th>Alamat</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pickups as $pickup)
                            <tr>
                                <td><code>{{ $pickup->code }}</code></td>
                                <td>{{ $pickup->requested_date?->format('d-m-Y') }}</td>
                                <td>{{ $pickup->scheduled_date?->format('d-m-Y') ?? '-' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($pickup->address, 45) }}</td>
                                <td>{{ $pickup->officer?->name ?? '-' }}</td>
                                <td><x-status-pill :status="$pickup->status" :label="$pickup->statusLabel()" /></td>
                                <td class="text-end">
                                    <a href="{{ route('nasabah.penjemputan.show', $pickup) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i>Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-2">
                @foreach($pickups as $pickup)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <code>{{ $pickup->code }}</code>
                            <x-status-pill :status="$pickup->status" :label="$pickup->statusLabel()" />
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Tgl Pengajuan</span>
                            <span class="sk-mobile-card__value">{{ $pickup->requested_date?->format('d-m-Y') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Jadwal Jemput</span>
                            <span class="sk-mobile-card__value">{{ $pickup->scheduled_date?->format('d-m-Y') ?? '-' }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Alamat</span>
                            <span class="sk-mobile-card__value">{{ \Illuminate\Support\Str::limit($pickup->address, 45) }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Petugas</span>
                            <span class="sk-mobile-card__value">{{ $pickup->officer?->name ?? '-' }}</span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            <a href="{{ route('nasabah.penjemputan.show', $pickup) }}" class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-eye me-1"></i>Detail
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($pickups->hasPages())
                <div class="mt-3 pt-2 border-top">
                    {{ $pickups->links() }}
                </div>
            @else
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                    <small class="text-muted">
                        Menampilkan {{ $pickups->firstItem() }}&ndash;{{ $pickups->lastItem() }} dari {{ number_format($pickups->total(), 0, ',', '.') }} penjemputan
                    </small>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
