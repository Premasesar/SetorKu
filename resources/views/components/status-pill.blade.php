@props([
    'status' => null,
    'label' => null,
    'type' => null, // pickup | account | transaction | auto
])

@php
    $rawValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $normalized = mb_strtolower(trim($rawValue));

    if ($status instanceof \App\Enums\PickupStatus) {
        $resolvedLabel = $label ?? $status->label();
    } else {
        $resolvedLabel = $label ?? match ($normalized) {
            'menunggu' => __('app.pickup_status.menunggu'),
            'terjadwal' => __('app.pickup_status.terjadwal'),
            'selesai' => __('app.pickup_status.selesai'),
            'berhasil' => __('app.status.berhasil'),
            'ditolak' => __('app.pickup_status.ditolak'),
            'aktif', 'active', '1', 'true' => __('app.status.aktif'),
            'nonaktif', 'inactive', '0', 'false' => __('app.status.nonaktif'),
            'setoran', 'deposit' => __('app.status.setoran'),
            'penarikan', 'withdrawal' => __('app.status.penarikan'),
            'admin' => __('app.roles.admin'),
            'petugas' => __('app.roles.petugas'),
            'nasabah' => __('app.roles.nasabah'),
            default => $rawValue !== '' ? $rawValue : '-',
        };
    }

    $pillClass = match ($normalized) {
        'menunggu' => 'sk-pill--warning',
        'terjadwal' => 'sk-pill--info',
        'selesai', 'berhasil', 'aktif', 'active', '1', 'true' => 'sk-pill--success',
        'ditolak' => 'sk-pill--danger',
        'nonaktif', 'inactive', '0', 'false' => 'sk-pill--neutral',
        'setoran', 'deposit' => 'sk-pill--deposit',
        'penarikan', 'withdrawal' => 'sk-pill--withdrawal',
        'admin', 'petugas', 'nasabah' => 'sk-pill--role',
        default => 'sk-pill--neutral',
    };
@endphp

<span {{ $attributes->class(['sk-pill', $pillClass]) }}>{{ $resolvedLabel }}</span>
