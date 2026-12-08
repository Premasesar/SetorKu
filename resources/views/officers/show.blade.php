@extends('layouts.ui-staff')

@section('title', __('app.officers.show_title'))

@section('content')
<nav aria-label="breadcrumb" class="mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('admin.petugas.index') }}">{{ __('app.officers.title') }}</a></li>
        <li class="breadcrumb-item active">{{ $officer->name }}</li>
    </ol>
</nav>

<x-page-hero
    :title="$officer->name"
    :subtitle="__('app.officers.show_subtitle', ['code' => $officer->officer_code])"
    icon="bi-person-badge"
    :breadcrumbs="[
        ['label' => __('app.portal_admin')],
        ['label' => __('app.officers.title'), 'url' => route('admin.petugas.index')],
        ['label' => $officer->name],
    ]"
>
    <x-slot:actions>
        @if($officer->is_active)
            <span class="badge bg-success fs-6 align-middle">{{ __('app.common.active') }}</span>
        @else
            <span class="badge bg-secondary fs-6 align-middle">{{ __('app.common.inactive') }}</span>
        @endif
        <a href="{{ route('admin.petugas.edit', $officer) }}" class="btn btn-outline-secondary">
            <i class="bi bi-pencil"></i> {{ __('app.common.edit_data') }}
        </a>
        @if($officer->is_active)
            <form method="POST" action="{{ route('admin.petugas.deactivate', $officer) }}"
                  onsubmit="return confirm('{{ addslashes(__('app.officers.confirm_deactivate')) }}');">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-danger"><i class="bi bi-person-x"></i> {{ __('app.common.deactivate') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.petugas.activate', $officer) }}"
                  onsubmit="return confirm('{{ addslashes(__('app.officers.confirm_activate')) }}');">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-success"><i class="bi bi-person-check"></i> {{ __('app.common.activate') }}</button>
            </form>
        @endif
    </x-slot:actions>
</x-page-hero>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card sk-card shadow-sm h-100">
            <div class="card-header fw-semibold py-3">
                <i class="bi bi-person-vcard text-success me-1"></i> {{ __('app.officers.account_info') }}
            </div>
            <div class="card-body p-3 p-md-4">
                <dl class="row mb-0 g-2">
                    <dt class="col-sm-4 text-muted">{{ __('app.customers.col_code') }}</dt>
                    <dd class="col-sm-8"><code>{{ $officer->officer_code }}</code></dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.customers.col_name') }}</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $officer->name }}</dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.customers.col_email') }}</dt>
                    <dd class="col-sm-8">{{ $officer->email }}</dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.customers.field_phone') }}</dt>
                    <dd class="col-sm-8">{{ $officer->phone ?: '-' }}</dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.portal.role_label') }}</dt>
                    <dd class="col-sm-8"><span class="badge badge-petugas">{{ __('app.roles.petugas') }}</span></dd>

                    <dt class="col-sm-4 text-muted">{{ __('app.customers.registered_at') }}</dt>
                    <dd class="col-sm-8 mb-0">{{ $officer->created_at?->format('d-m-Y H:i') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card sk-card shadow-sm h-100">
            <div class="card-header fw-semibold py-3">
                <i class="bi bi-key text-warning me-1"></i> {{ __('app.officers.reset_password_title') }}
            </div>
            <div class="card-body p-3 p-md-4">
                <form method="POST" action="{{ route('admin.petugas.reset-password', $officer) }}" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <x-password-input
                            name="password"
                            id="password"
                            :label="__('app.officers.new_password')"
                            autocomplete="new-password"
                            :help-text="__('app.customers.password_help')"
                            minlength="8"
                            :required="true"
                            :required-indicator="true"
                        />
                    </div>

                    <div class="mb-3">
                        <x-password-input
                            name="password_confirmation"
                            id="password_confirmation"
                            :label="__('app.officers.new_password_confirm')"
                            autocomplete="new-password"
                            minlength="8"
                            :required="true"
                            :required-indicator="true"
                        />
                    </div>

                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key-fill"></i> {{ __('app.officers.reset_password_btn') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<a href="{{ route('admin.petugas.index') }}" class="btn btn-link mt-3 px-0"><i class="bi bi-arrow-left"></i> {{ __('app.officers.back_to_list') }}</a>
@endsection
