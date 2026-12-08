@php($isEdit = isset($officer))

@if($errors->any())
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ __('app.customers.save_error') }}
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-semibold">{{ __('app.officers.field_name') }} <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" maxlength="255"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $officer->name ?? '') }}" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="phone" class="form-label fw-semibold">{{ __('app.customers.field_phone') }} <small class="text-muted fw-normal">{{ __('app.common.optional') }}</small></label>
        <input type="text" id="phone" name="phone" maxlength="30" placeholder="081234567890"
               class="form-control @error('phone') is-invalid @enderror"
               value="{{ old('phone', $officer->phone ?? '') }}">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mb-3">
    <label for="email" class="form-label fw-semibold">{{ __('app.officers.field_google_email') }} <span class="text-danger">*</span></label>
    <input type="email" id="email" name="email" maxlength="255" placeholder="{{ __('app.officers.google_email_placeholder') }}"
           class="form-control @error('email') is-invalid @enderror"
           value="{{ old('email', $officer->email ?? '') }}" required>
    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">{{ __('app.officers.google_email_help') }}</div>
</div>

@unless($isEdit)
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <x-password-input
                name="password"
                id="password"
                :label="__('app.officers.initial_password')"
                autocomplete="new-password"
                :help-text="__('app.officers.initial_password_help')"
                minlength="8"
                :required="false"
                :required-indicator="false"
            />
        </div>
        <div class="col-md-6">
            <x-password-input
                name="password_confirmation"
                id="password_confirmation"
                :label="__('app.officers.initial_password_confirm')"
                autocomplete="new-password"
                minlength="8"
                :required="false"
                :required-indicator="false"
            />
        </div>
    </div>
@endunless
