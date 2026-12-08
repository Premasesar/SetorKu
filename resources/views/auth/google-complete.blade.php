@extends('layouts.ui-guest')

@section('title', __('app.auth.complete_title'))

@section('card_class', 'sk-guest__card--wide')

@section('aside_title', __('app.auth.complete_aside_title'))

@section('aside_subtitle', __('app.auth.complete_aside_subtitle'))

@section('content')
    <div class="card shadow">
        <div class="card-body">
            <div class="text-center mb-4">
                <h3 class="text-success fw-bold mb-1">
                    <i class="bi bi-recycle"></i> SetorKu
                </h3>
                <h5 class="fw-semibold mb-1">{{ __('app.auth.complete_title') }}</h5>
                <p class="text-muted small mb-0">
                    {!! __('app.auth.complete_lead', ['role' => '<strong>' . e(__('app.roles.nasabah')) . '</strong>']) !!}
                </p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    {{ __('app.auth.complete_invalid') }}
                </div>
            @endif

            <form method="POST" action="{{ route('google.register.complete') }}" novalidate>
                @csrf

                <div class="sk-form-section">
                    <div class="sk-form-section__title">
                        <i class="bi bi-person-vcard" aria-hidden="true"></i> {{ __('app.auth.personal_data') }}
                    </div>

                    <div class="mb-3">
                        <label for="google_email_display" class="form-label">{{ __('app.auth.google_email') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-google" aria-hidden="true"></i></span>
                            <input type="email"
                                   id="google_email_display"
                                   class="form-control bg-body-tertiary"
                                   value="{{ $pending['email'] }}"
                                   readonly
                                   disabled
                                   tabindex="-1">
                        </div>
                        <div class="form-text">{{ __('app.auth.google_email_help') }}</div>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label">{{ __('app.auth.full_name') }} <span class="text-danger">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               maxlength="255"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $pending['name']) }}"
                               required
                               autofocus>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">{{ __('app.auth.phone') }} <span class="text-danger">*</span></label>
                        <input type="text"
                               id="phone"
                               name="phone"
                               maxlength="30"
                               placeholder="081234567890"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone') }}"
                               required>
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-0">
                        <label for="address" class="form-label">{{ __('app.auth.full_address') }} <span class="text-danger">*</span></label>
                        <textarea id="address"
                                  name="address"
                                  rows="3"
                                  maxlength="1000"
                                  placeholder="{{ __('app.auth.address_placeholder') }}"
                                  class="form-control @error('address') is-invalid @enderror"
                                  required>{{ old('address') }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="sk-form-section">
                    <x-map-picker
                        id="home-location-map"
                        :lat-value="old('latitude')"
                        :lng-value="old('longitude')"
                    />
                </div>

                <div class="alert alert-light border small mb-3">
                    <i class="bi bi-info-circle"></i>
                    {!! __('app.auth.initial_balance_info', ['role' => '<strong>' . e(__('app.roles.nasabah')) . '</strong>', 'balance' => '<strong>Rp 0</strong>']) !!}
                </div>

                <button type="submit" class="btn btn-success btn-lg w-100">
                    <i class="bi bi-check2-circle"></i> {{ __('app.auth.complete_btn') }}
                </button>

                <div class="text-center mt-3">
                    <a href="{{ route('login') }}" class="text-muted small text-decoration-none">
                        <i class="bi bi-arrow-left"></i> {{ __('app.auth.back_to_login') }}
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
