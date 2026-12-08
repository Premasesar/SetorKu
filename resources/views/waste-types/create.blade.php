@extends('layouts.ui-staff')

@section('title', __('app.waste_types.create_title'))

@section('content')
<x-page-hero
    :title="__('app.waste_types.create_title')"
    :subtitle="__('app.waste_types.create_subtitle')"
    icon="bi-plus-lg"
    :breadcrumbs="[
        ['label' => __('app.waste_types.title'), 'url' => route('admin.jenis-sampah.index')],
        ['label' => __('app.waste_types.create_crumb')],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('admin.jenis-sampah.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('app.common.back') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.jenis-sampah.store') }}" novalidate>
            @csrf
            @include('waste-types._form')

            <div class="mt-4 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> {{ __('app.common.save') }}</button>
                <a href="{{ route('admin.jenis-sampah.index') }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
