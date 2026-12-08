@extends('layouts.ui-staff')

@section('title', __('app.officers.edit_title'))

@section('content')
<nav aria-label="breadcrumb" class="mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('admin.petugas.index') }}">{{ __('app.officers.title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('admin.petugas.show', $officer) }}">{{ $officer->name }}</a></li>
        <li class="breadcrumb-item active">{{ __('app.common.edit') }}</li>
    </ol>
</nav>

<x-page-hero
    :title="__('app.officers.edit_hero_title')"
    :subtitle="__('app.officers.edit_subtitle', ['name' => $officer->name, 'code' => $officer->officer_code])"
    icon="bi-pencil-square"
    :breadcrumbs="[
        ['label' => __('app.portal_admin')],
        ['label' => __('app.officers.title'), 'url' => route('admin.petugas.index')],
        ['label' => $officer->name, 'url' => route('admin.petugas.show', $officer)],
        ['label' => __('app.common.edit')],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('admin.petugas.show', $officer) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('app.officers.detail_btn') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card sk-card shadow-sm">
    <div class="card-header py-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square text-success me-1"></i> {{ __('app.officers.edit_form_title') }}</h5>
    </div>
    <div class="card-body p-3 p-md-4">
        <form method="POST" action="{{ route('admin.petugas.update', $officer) }}" novalidate>
            @csrf
            @method('PUT')
            @include('officers._form')

            <div class="mt-4 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> {{ __('app.common.save_changes') }}</button>
                <a href="{{ route('admin.petugas.show', $officer) }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
