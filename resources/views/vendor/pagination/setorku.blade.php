@php
    $firstRecord = $paginator->first();
    $resolvedItemLabel = $itemLabel ?? match (true) {
        $firstRecord instanceof \App\Models\Customer => __('app.pagination.items.customers'),
        $firstRecord instanceof \App\Models\WasteType => __('app.pagination.items.waste_types'),
        $firstRecord instanceof \App\Models\Deposit => __('app.pagination.items.deposits'),
        $firstRecord instanceof \App\Models\Withdrawal => __('app.pagination.items.withdrawals'),
        $firstRecord instanceof \App\Models\PickupRequest => __('app.pagination.items.pickups'),
        $firstRecord instanceof \App\Models\User => __('app.pagination.items.officers'),
        request()->routeIs('*.nasabah.*') => __('app.pagination.items.customers'),
        request()->routeIs('*.petugas.*') => __('app.pagination.items.officers'),
        request()->routeIs('*.jenis-sampah.*') => __('app.pagination.items.waste_types'),
        request()->routeIs('*.setoran.*') => __('app.pagination.items.deposits'),
        request()->routeIs('*.penarikan.*') => __('app.pagination.items.withdrawals'),
        request()->routeIs('*.penjemputan.*') => __('app.pagination.items.pickups'),
        request()->routeIs('*.riwayat.*') => __('app.pagination.items.transactions'),
        default => __('app.pagination.items.default'),
    };
@endphp

@if ($paginator->hasPages())
    <nav class="sk-pagination" role="navigation" aria-label="{{ __('app.pagination.label') }}">
        <p class="sk-pagination__info">
            {{ __('app.pagination.showing') }}
            <strong>{{ $paginator->firstItem() ?? 0 }}&ndash;{{ $paginator->lastItem() ?? 0 }}</strong>
            {{ __('app.pagination.of') }}
            <strong>{{ format_angka($paginator->total(), 0) }}</strong>
            {{ $resolvedItemLabel }}
        </p>

        <ul class="pagination mb-0">
            {{-- Tombol Halaman Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true" aria-label="{{ __('app.pagination.previous') }}">
                    <span class="page-link" aria-hidden="true">&lsaquo;</span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('app.pagination.previous') }}">&lsaquo;</a>
                </li>
            @endif

            {{-- Nomor Halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                        @else
                            <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol Halaman Berikutnya --}}
            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('app.pagination.next') }}">&rsaquo;</a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true" aria-label="{{ __('app.pagination.next') }}">
                    <span class="page-link" aria-hidden="true">&rsaquo;</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
