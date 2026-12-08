@extends('layouts.ui-nasabah')

@section('title', __('app.portal.edit_profile_title'))

@section('hero')
<x-page-hero
    :title="__('app.portal.edit_profile_title')"
    icon="bi-pencil-square"
    :breadcrumbs="[
        ['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')],
        ['label' => __('app.portal.profile_title'), 'url' => route('nasabah.profil.edit')],
        __('app.portal.edit_profile'),
    ]"
>
    {{ __('app.portal.edit_profile_subtitle') }}

    <x-slot:actions>
        <a href="{{ route('nasabah.profil.edit') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>{{ __('app.portal.back_to_profile') }}
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-lock me-2 text-success"></i>{{ __('app.portal.account_info_readonly') }}
                </h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0 g-2">
                    <dt class="col-5 text-muted">{{ __('app.customers.col_code') }}</dt>
                    <dd class="col-7 mb-1"><code>{{ $customer->code }}</code></dd>

                    <dt class="col-5 text-muted">{{ __('app.portal.role_label') }}</dt>
                    <dd class="col-7 mb-1"><x-status-pill status="nasabah" :label="__('app.roles.nasabah')" /></dd>

                    <dt class="col-5 text-muted">{{ __('app.customers.col_email') }}</dt>
                    <dd class="col-7 mb-1 text-break">{{ auth()->user()->email }}</dd>

                    <dt class="col-5 text-muted">{{ __('app.customers.col_balance') }}</dt>
                    <dd class="col-7 fw-bold text-success mb-0">Rp {{ number_format($customer->balance, 2, ',', '.') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-pencil-square me-2 text-success"></i>{{ __('app.portal.edit_personal_form') }}
                </h2>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ __('app.portal.profile_save_error') }}
                        </div>
                        <ul class="mb-0 ps-3 small">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="profile-edit-form" method="POST" action="{{ route('nasabah.profil.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">{{ __('app.auth.full_name') }} <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" maxlength="255"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $customer->name) }}" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label fw-semibold">{{ __('app.customers.field_phone') }} <small class="text-muted fw-normal">{{ __('app.common.optional') }}</small></label>
                        <input type="text" id="phone" name="phone" maxlength="30" placeholder="081234567890"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $customer->phone) }}">
                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label fw-semibold">{{ __('app.customers.field_address') }} <span class="text-danger">*</span></label>
                        <textarea id="address" name="address" rows="3" maxlength="1000"
                                  class="form-control @error('address') is-invalid @enderror" required>{{ old('address', $customer->address) }}</textarea>
                        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <x-map-picker
                        id="profile-location-map"
                        :lat-value="old('latitude', $customer->latitude)"
                        :lng-value="old('longitude', $customer->longitude)"
                    />

                    <div class="mt-4 pt-2 border-top d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-success" id="profile-submit-btn" data-submit-once>
                            <i class="bi bi-save me-1"></i>{{ __('app.common.save_changes') }}
                        </button>
                        <a href="{{ route('nasabah.profil.edit') }}" class="btn btn-outline-secondary">{{ __('app.common.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('profile-edit-form');
    var submitBtn = document.getElementById('profile-submit-btn');
    if (!form || !submitBtn) {
        return;
    }
    var submitting = false;
    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        submitBtn.disabled = true;
        submitBtn.textContent = @json(__('app.common.saving'));
    });
});
</script>
@endpush
