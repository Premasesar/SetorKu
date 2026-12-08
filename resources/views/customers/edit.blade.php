@extends('layouts.ui-staff')

@section('title', __('app.customers.edit_title'))

@section('content')
<x-page-hero
    :title="__('app.customers.edit_title')"
    :subtitle="$customer->name . ' (' . $customer->code . ')'"
    icon="bi-pencil-square"
    :breadcrumbs="[
        ['label' => __('app.customers.title'), 'url' => route('admin.nasabah.index')],
        ['label' => $customer->name, 'url' => route('admin.nasabah.show', $customer)],
        ['label' => __('app.common.edit')],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('admin.nasabah.show', $customer) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('app.common.back') }}
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.nasabah.update', $customer) }}" novalidate>
            @csrf
            @method('PUT')
            @include('customers._form')

            <div class="mt-4 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> {{ __('app.common.save_changes') }}</button>
                <a href="{{ route('admin.nasabah.show', $customer) }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
