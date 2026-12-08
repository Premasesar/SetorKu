@extends('layouts.ui-staff')

@section('title', __('app.waste_types.edit_title'))

@section('content')
<x-page-hero
    :title="__('app.waste_types.edit_title')"
    :subtitle="__('app.waste_types.edit_subtitle', ['name' => $wasteType->name])"
    icon="bi-pencil-square"
    :breadcrumbs="[
        ['label' => __('app.waste_types.title'), 'url' => route('admin.jenis-sampah.index')],
        ['label' => __('app.common.edit')],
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
        <form method="POST" action="{{ route('admin.jenis-sampah.update', $wasteType) }}" novalidate>
            @csrf
            @method('PUT')
            @include('waste-types._form')

            <div class="mt-4 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> {{ __('app.common.save_changes') }}</button>
                <a href="{{ route('admin.jenis-sampah.index') }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
