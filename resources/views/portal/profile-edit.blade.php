@extends('layouts.ui-nasabah')

@section('title', 'Ubah Profil Saya')

@section('hero')
<x-page-hero
    title="Ubah Profil Saya"
    icon="bi-pencil-square"
    :breadcrumbs="[
        ['label' => 'Portal Nasabah', 'url' => route('nasabah.dashboard')],
        ['label' => 'Profil Saya', 'url' => route('nasabah.profil.edit')],
        'Ubah Profil',
    ]"
>
    Perbarui data diri dan titik lokasi rumah Anda pada peta.

    <x-slot:actions>
        <a href="{{ route('nasabah.profil.edit') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Profil
        </a>
    </x-slot:actions>
</x-page-hero>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-lock me-2 text-success"></i>Informasi Akun (Tidak Dapat Diubah)
                </h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0 g-2">
                    <dt class="col-5 text-muted">Kode</dt>
                    <dd class="col-7 mb-1"><code>{{ $customer->code }}</code></dd>

                    <dt class="col-5 text-muted">Peran</dt>
                    <dd class="col-7 mb-1"><x-status-pill status="nasabah" label="Nasabah" /></dd>

                    <dt class="col-5 text-muted">Email</dt>
                    <dd class="col-7 mb-1 text-break">{{ auth()->user()->email }}</dd>

                    <dt class="col-5 text-muted">Saldo</dt>
                    <dd class="col-7 fw-bold text-success mb-0">Rp {{ number_format($customer->balance, 2, ',', '.') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-pencil-square me-2 text-success"></i>Formulir Ubah Data Diri
                </h2>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Profil gagal disimpan. Periksa kembali isian berikut:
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
                        <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" maxlength="255"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $customer->name) }}" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label fw-semibold">No. HP <small class="text-muted fw-normal">(opsional)</small></label>
                        <input type="text" id="phone" name="phone" maxlength="30" placeholder="081234567890"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $customer->phone) }}">
                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label fw-semibold">Alamat <span class="text-danger">*</span></label>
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
                            <i class="bi bi-save me-1"></i>Simpan Perubahan
                        </button>
                        <a href="{{ route('nasabah.profil.edit') }}" class="btn btn-outline-secondary">Batal</a>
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
        submitBtn.textContent = 'Menyimpan...';
    });
});
</script>
@endpush
