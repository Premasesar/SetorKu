@extends('layouts.ui-staff')

@section('title', __('app.officers.create_title'))

@section('content')
<nav aria-label="breadcrumb" class="mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('admin.petugas.index') }}">{{ __('app.officers.title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('app.common.add') }}</li>
    </ol>
</nav>

<x-page-hero
    :title="__('app.officers.create_hero_title')"
    :subtitle="__('app.officers.create_subtitle')"
    icon="bi-person-plus"
    :breadcrumbs="[
        ['label' => __('app.portal_admin')],
        ['label' => __('app.officers.title'), 'url' => route('admin.petugas.index')],
        ['label' => __('app.common.add')],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('admin.petugas.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('app.common.back') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card sk-card shadow-sm">
    <div class="card-header py-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-person-plus text-success me-1"></i> {{ __('app.officers.create_form_title') }}</h5>
    </div>
    <div class="card-body p-3 p-md-4">
        <form method="POST" action="{{ route('admin.petugas.store') }}" novalidate>
            @csrf
            @include('officers._form')

            <div class="mt-4 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> {{ __('app.officers.submit_create') }}</button>
                <a href="{{ route('admin.petugas.index') }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
