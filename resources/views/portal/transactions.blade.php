@extends('layouts.ui-nasabah')

@section('title', 'Riwayat Transaksi')

@section('hero')
<x-page-hero
    title="Riwayat Setoran & Penarikan"
    icon="bi-clock-history"
    :breadcrumbs="[['label' => 'Portal Nasabah', 'url' => route('nasabah.dashboard')], 'Riwayat Transaksi']"
    :badge="'Saldo: Rp ' . number_format($customer->balance, 2, ',', '.')"
>
    Nasabah: {{ $customer->name }} ({{ $customer->code }}) &mdash; Saldo: Rp {{ number_format($customer->balance, 2, ',', '.') }}
</x-page-hero>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-list-ul me-2 text-success"></i>Daftar Riwayat Transaksi
        </h2>
        <form method="GET" action="{{ route('nasabah.riwayat.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="type" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()" aria-label="Filter jenis transaksi">
                <option value="all" @selected($type === 'all')>Semua Transaksi</option>
                <option value="setoran" @selected($type === 'setoran')>Setoran Saja</option>
                <option value="penarikan" @selected($type === 'penarikan')>Penarikan Saja</option>
            </select>
            @if($type !== 'all')
                <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>

    <div class="card-body">
        @if($transactions->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                message="Belum ada riwayat transaksi."
            />
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle sk-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Waktu</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $tx)
                            <tr>
                                <td><code>{{ $tx->code }}</code></td>
                                <td>{{ $tx->transacted_at?->format('d-m-Y H:i:s') }}</td>
                                <td>
                                    @if($tx->type === 'setoran')
                                        <x-status-pill status="setoran" label="Setoran" />
                                    @else
                                        <x-status-pill status="penarikan" label="Penarikan" />
                                    @endif
                                </td>
                                <td>
                                    @if($tx->type === 'setoran')
                                        {{ $tx->waste_type_name }} — {{ number_format($tx->weight, 3, ',', '.') }} {{ $tx->waste_unit }}
                                        @ Rp {{ number_format($tx->price_per_unit, 2, ',', '.') }}
                                        @if(!empty($tx->pickup_code))
                                            <br><span class="badge bg-info text-dark mt-1">Dari penjemputan {{ $tx->pickup_code }}</span>
                                        @endif
                                    @else
                                        Penarikan saldo tabungan
                                    @endif
                                </td>
                                <td>{{ $tx->officer_name }}</td>
                                <td class="text-end fw-semibold {{ $tx->type === 'setoran' ? 'text-success' : 'text-danger' }}">
                                    {{ $tx->type === 'setoran' ? '+' : '-' }} Rp {{ number_format($tx->amount, 2, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    @if($tx->type === 'setoran')
                                        <a href="{{ route('nasabah.riwayat.deposit', $tx->record_id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-receipt me-1"></i>Bukti
                                        </a>
                                    @else
                                        <a href="{{ route('nasabah.riwayat.withdrawal', $tx->record_id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-receipt me-1"></i>Bukti
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sk-mobile-list d-md-none mb-2">
                @foreach($transactions as $tx)
                    <div class="sk-mobile-card">
                        <div class="sk-mobile-card__head">
                            <div>
                                <code>{{ $tx->code }}</code>
                            </div>
                            @if($tx->type === 'setoran')
                                <x-status-pill status="setoran" label="Setoran" />
                            @else
                                <x-status-pill status="penarikan" label="Penarikan" />
                            @endif
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Waktu</span>
                            <span class="sk-mobile-card__value">{{ $tx->transacted_at?->format('d-m-Y H:i:s') }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Keterangan</span>
                            <span class="sk-mobile-card__value">
                                @if($tx->type === 'setoran')
                                    {{ $tx->waste_type_name }} — {{ number_format($tx->weight, 3, ',', '.') }} {{ $tx->waste_unit }}
                                    @ Rp {{ number_format($tx->price_per_unit, 2, ',', '.') }}
                                    @if(!empty($tx->pickup_code))
                                        <span class="badge bg-info text-dark d-inline-block mt-1">Dari penjemputan {{ $tx->pickup_code }}</span>
                                    @endif
                                @else
                                    Penarikan saldo tabungan
                                @endif
                            </span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Petugas</span>
                            <span class="sk-mobile-card__value">{{ $tx->officer_name }}</span>
                        </div>
                        <div class="sk-mobile-card__row">
                            <span class="sk-mobile-card__label">Nominal</span>
                            <span class="sk-mobile-card__value fw-semibold {{ $tx->type === 'setoran' ? 'text-success' : 'text-danger' }}">
                                {{ $tx->type === 'setoran' ? '+' : '-' }} Rp {{ number_format($tx->amount, 2, ',', '.') }}
                            </span>
                        </div>
                        <div class="sk-mobile-card__actions">
                            @if($tx->type === 'setoran')
                                <a href="{{ route('nasabah.riwayat.deposit', $tx->record_id) }}" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="bi bi-receipt me-1"></i>Bukti
                                </a>
                            @else
                                <a href="{{ route('nasabah.riwayat.withdrawal', $tx->record_id) }}" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="bi bi-receipt me-1"></i>Bukti
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if($transactions->hasPages())
                <div class="mt-3 pt-2 border-top">
                    {{ $transactions->links() }}
                </div>
            @else
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                    <small class="text-muted">
                        Menampilkan {{ $transactions->firstItem() }}&ndash;{{ $transactions->lastItem() }} dari {{ number_format($transactions->total(), 0, ',', '.') }} transaksi
                    </small>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
