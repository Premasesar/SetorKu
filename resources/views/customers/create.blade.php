@extends('layouts.ui-staff')

@section('title', __('app.customers.create_title'))

@section('content')
@php($routePrefix = auth()->user()->isAdmin() ? 'admin.nasabah' : 'petugas.nasabah')

<x-page-hero
    :title="__('app.customers.create_title')"
    :subtitle="__('app.customers.subtitle')"
    icon="bi-person-plus"
    :breadcrumbs="[
        ['label' => __('app.customers.title'), 'url' => route($routePrefix . '.index')],
        ['label' => __('app.customers.create_title')],
    ]"
>
    <x-slot:actions>
        <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('app.common.back') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route($routePrefix . '.store') }}" novalidate>
            @csrf
            @include('customers._form')

            <div class="mt-4 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> {{ __('app.common.save') }}</button>
                <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
