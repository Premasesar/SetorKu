@extends('layouts.ui-staff')

@section('title', __('app.waste_types.show_title'))

@section('content')
<x-page-hero
    :title="$wasteType->name"
    :subtitle="__('app.waste_types.show_subtitle')"
    icon="bi-tags"
    :breadcrumbs="[
        ['label' => __('app.waste_types.title'), 'url' => route('admin.jenis-sampah.index')],
        ['label' => $wasteType->name],
    ]"
>
    <x-status-pill :status="$wasteType->is_active ? 'aktif' : 'nonaktif'" />

    <x-slot:actions>
        <a href="{{ route('admin.jenis-sampah.edit', $wasteType) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-pencil"></i> {{ __('app.common.edit') }}
        </a>
        <a href="{{ route('admin.jenis-sampah.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('app.common.back') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card shadow-sm">
    <div class="card-body">
        <h4 class="fw-bold mb-3">{{ $wasteType->name }}</h4>
        <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('app.waste_types.col_unit') }}</dt>
            <dd class="col-sm-8">{{ $wasteType->unit }}</dd>

            <dt class="col-sm-4">{{ __('app.waste_types.col_price') }}</dt>
            <dd class="col-sm-8 fw-semibold text-success">Rp {{ number_format($wasteType->price_per_unit, 2, ',', '.') }}</dd>

            <dt class="col-sm-4">{{ __('app.common.status') }}</dt>
            <dd class="col-sm-8 mb-0">
                <x-status-pill :status="$wasteType->is_active ? 'aktif' : 'nonaktif'" />
            </dd>
        </dl>
    </div>
</div>

<a href="{{ route('admin.jenis-sampah.index') }}" class="btn btn-link mt-3 px-0"><i class="bi bi-arrow-left"></i> {{ __('app.common.back_to_list') }}</a>
@endsection
