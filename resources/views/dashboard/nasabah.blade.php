@extends('layouts.ui-nasabah')

@section('title', __('app.dashboard.nasabah_title'))

@section('hero')
    <x-page-hero
        :title="__('app.dashboard.nasabah_title')"
        icon="bi-person-circle"
        :breadcrumbs="[['label' => __('app.portal_nasabah')], ['label' => __('app.nav.dashboard')]]"
    >
        {{ __('app.dashboard.welcome', ['name' => auth()->user()->name]) }}
        <span class="badge badge-nasabah ms-1">{{ __('app.roles.nasabah') }}</span>
        @if(isset($customer) && $customer)
            <code class="ms-1">{{ $customer->code }}</code>
        @endif

        @if(isset($customer) && $customer)
            <x-slot:actions>
                <a href="{{ route('nasabah.penarikan.create') }}" class="btn btn-success">
                    <i class="bi bi-cash-coin"></i> {{ __('app.dashboard.withdraw_balance') }}
                </a>
                <a href="{{ route('nasabah.kartu.show') }}" class="btn btn-outline-success">
                    <i class="bi bi-qr-code"></i> {{ __('app.nav.my_card') }}
                </a>
                <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-outline-success">
                    <i class="bi bi-clock-history"></i> {{ __('app.dashboard.full_history') }}
                </a>
                <a href="{{ route('nasabah.profil.edit') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-person-gear"></i> {{ __('app.dashboard.edit_profile') }}
                </a>
            </x-slot:actions>
        @endif
    </x-page-hero>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-stat-card
            :label="__('app.dashboard.current_balance')"
            :value="format_rupiah($customer?->balance ?? 0, 2)"
            icon="bi-wallet2"
            variant="emerald"
            :accent="true"
        />
    </div>
    <div class="col-md-4">
        <x-stat-card
            :label="__('app.dashboard.total_deposits')"
            :value="format_rupiah($totalDeposits ?? 0, 2)"
            icon="bi-arrow-down-circle"
            variant="sky"
            :compact="true"
        />
    </div>
    <div class="col-md-4">
        <x-stat-card
            :label="__('app.dashboard.total_withdrawals')"
            :value="format_rupiah($totalWithdrawals ?? 0, 2)"
            :hint="($pendingWithdrawalsCount ?? 0) > 0 ? __('app.withdrawals.pending_hint', ['count' => $pendingWithdrawalsCount, 'amount' => format_rupiah($pendingWithdrawalsAmount ?? 0, 2)]) : null"
            icon="bi-arrow-up-circle"
            variant="rose"
            :compact="true"
        />
    </div>
</div>

<div class="card sk-card-accent--amber shadow-sm mb-4">
    <div class="card-header fw-semibold d-flex align-items-center gap-2">
        <i class="bi bi-recycle"></i> {{ __('app.dashboard.my_contribution') }}
    </div>
    <div class="card-body">
        <div class="row g-3 text-center text-md-start">
            <div class="col-md-6">
                <div class="text-muted small">{{ __('app.dashboard.total_waste_deposited') }}</div>
                <h4 class="fw-bold mb-0">{{ format_angka($totalWeightKg ?? 0, 3) }} kg</h4>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">{{ __('app.dashboard.deposit_count') }}</div>
                <h4 class="fw-bold mb-0">{{ $depositsCount ?? 0 }} {{ __('app.dashboard.deposits_unit') }}</h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-truck text-success me-1"></i> {{ __('app.dashboard.latest_active_pickup') }}</span>
        @if(isset($customer) && $customer)
            <a href="{{ route('nasabah.penjemputan.create') }}" class="btn btn-sm btn-success">
                <i class="bi bi-plus-circle"></i> {{ __('app.dashboard.request_pickup') }}
            </a>
        @endif
    </div>
    <div class="card-body">
        @if(!empty($activePickup))
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <code>{{ $activePickup->code }}</code>
                    <x-status-pill :status="$activePickup->status" :label="$activePickup->statusLabel()" class="ms-1" />
                    <div class="small text-muted mt-1">
                        {{ __('app.dashboard.requested_short') }}: {{ $activePickup->requested_date?->format('d-m-Y') }}
                        @if($activePickup->scheduled_date)
                            | {{ __('app.dashboard.scheduled_short') }}: <strong>{{ $activePickup->scheduled_date->format('d-m-Y') }}</strong>
                        @endif
                        @if($activePickup->officer)
                            | {{ __('app.dashboard.officer_short') }}: {{ $activePickup->officer->name }}
                        @endif
                    </div>
                </div>
                <a href="{{ route('nasabah.penjemputan.show', $activePickup) }}" class="btn btn-sm btn-outline-primary">
                    {{ __('app.dashboard.view_detail') }}
                </a>
            </div>
        @else
            <p class="text-muted mb-0">{{ __('app.dashboard.no_active_pickup') }}</p>
        @endif
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-clock-history text-success me-1"></i> {{ __('app.dashboard.recent_transactions') }}</span>
        @if(isset($customer) && $customer)
            <a href="{{ route('nasabah.riwayat.index') }}" class="btn btn-sm btn-link">{{ __('app.common.view_all') }}</a>
        @endif
    </div>
    <div class="card-body">
        @if(empty($recentTransactions) || $recentTransactions->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                :message="__('app.dashboard.no_transactions')"
            />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('app.pickups.col_code') }}</th>
                            <th>{{ __('app.dashboard.col_time') }}</th>
                            <th>{{ __('app.dashboard.col_type') }}</th>
                            <th>{{ __('app.dashboard.col_description') }}</th>
                            <th class="text-end">{{ __('app.dashboard.col_amount') }}</th>
                            <th class="text-end">{{ __('app.common.receipt') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentTransactions as $tx)
                            <tr>
                                <td><code>{{ $tx->code }}</code></td>
                                <td>{{ $tx->transacted_at?->format('d-m-Y H:i') }}</td>
                                <td>
                                    @if($tx->type === 'setoran')
                                        <x-status-pill status="setoran" :label="__('app.status.setoran')" />
                                    @else
                                        <x-status-pill status="penarikan" :label="__('app.status.penarikan')" />
                                    @endif
                                </td>
                                <td>
                                    @if($tx->type === 'setoran')
                                        {{ $tx->waste_type_name }} ({{ format_angka($tx->weight, 3) }} {{ $tx->waste_unit }})
                                    @else
                                        @php
                                            $wMethod = $tx->withdrawal_method ?? 'tunai';
                                            $wStatus = $tx->withdrawal_status ?? 'berhasil';
                                        @endphp
                                        <div>
                                            {{ __('app.withdrawals.methods.' . $wMethod) }}
                                            @if($wMethod !== 'tunai' && !empty($tx->provider_name))
                                                — {{ $tx->provider_name }}
                                                @if(!empty($tx->masked_account_number))
                                                    <span class="text-muted">({{ $tx->masked_account_number }})</span>
                                                @endif
                                            @endif
                                            <x-status-pill :status="$wStatus" class="ms-1" />
                                        </div>
                                        @if($wStatus === 'ditolak' && !empty($tx->rejection_reason))
                                            <div class="small text-danger mt-1">
                                                <i class="bi bi-x-circle me-1"></i>{{ $tx->rejection_reason }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end fw-semibold {{ $tx->type === 'setoran' ? 'text-success' : 'text-danger' }}">
                                    {{ $tx->type === 'setoran' ? '+' : '-' }} {{ format_rupiah($tx->amount, 2) }}
                                </td>
                                <td class="text-end">
                                    @if($tx->type === 'setoran')
                                        <a href="{{ route('nasabah.riwayat.deposit', $tx->record_id) }}" class="btn btn-sm btn-outline-primary">{{ __('app.common.receipt') }}</a>
                                    @else
                                        <a href="{{ route('nasabah.riwayat.withdrawal', $tx->record_id) }}" class="btn btn-sm btn-outline-primary">{{ __('app.common.receipt') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="card shadow-sm mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-newspaper text-success me-1"></i> {{ __('app.news.latest_title') }}</span>
        <a href="{{ route('nasabah.berita.index') }}" class="btn btn-sm btn-link">{{ __('app.news.view_all') }}</a>
    </div>
    <div class="card-body">
        @if(empty($latestNews) || $latestNews->isEmpty())
            <x-empty-state
                icon="bi-newspaper"
                :compact="true"
                :message="__('app.news.empty')"
            />
        @else
            <div class="row g-3">
                @foreach($latestNews as $newsItem)
                    @php
                        $publishedWib = $newsItem->published_at?->copy()->timezone('Asia/Jakarta');
                    @endphp
                    <div class="col-md-4">
                        <article class="sk-news-mini h-100 d-flex flex-column">
                            <div class="sk-news-card__meta mb-2">
                                <span class="sk-news-card__source">
                                    <i class="bi bi-broadcast me-1" aria-hidden="true"></i>{{ $newsItem->source_name }}
                                </span>
                                <time
                                    class="sk-news-card__date"
                                    datetime="{{ $publishedWib?->toIso8601String() }}"
                                >
                                    {{ $publishedWib ? $publishedWib->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                </time>
                            </div>

                            <h3 class="h6 fw-bold mb-2">
                                <a
                                    href="{{ $newsItem->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="sk-news-card__link"
                                >
                                    {{ $newsItem->title }}
                                </a>
                            </h3>

                            @if($newsItem->summary)
                                <p class="sk-news-mini__summary text-muted small mb-0 mt-auto">
                                    {{ $newsItem->summary }}
                                </p>
                            @endif
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
