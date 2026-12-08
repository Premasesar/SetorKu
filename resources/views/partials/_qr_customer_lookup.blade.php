{{-- Partial Pencarian Cepat Kode / QR Nasabah (Scanner Keyboard & Kamera via CDN) — PBI-12 --}}
<div class="card shadow-sm mb-4 sk-qr-panel"
     data-msg-https="{{ __('app.qr_lookup.camera_https_only') }}"
     data-msg-lib="{{ __('app.qr_lookup.camera_lib_missing') }}"
     data-msg-denied="{{ __('app.qr_lookup.camera_denied') }}">
    <div class="card-header fw-semibold">
        <i class="bi bi-qr-code-scan"></i> {{ __('app.qr_lookup.header') }}
    </div>
    <div class="card-body">
        <div class="row g-2 align-items-end mb-3">
            <div class="col-md-7 col-lg-6">
                <label for="qr-quick-code" class="form-label mb-1 fw-semibold">
                    <i class="bi bi-upc-scan"></i> {{ __('app.qr_lookup.quick_code_label') }}
                </label>
                <input type="text"
                       id="qr-quick-code"
                       class="form-control"
                       placeholder="{{ __('app.qr_lookup.quick_code_placeholder') }}"
                       autofocus
                       autocomplete="off">
            </div>
            <div class="col-auto d-flex flex-wrap gap-2">
                <button type="button" id="btn-scan-camera" class="btn btn-outline-primary">
                    <i class="bi bi-camera"></i> {{ __('app.qr_lookup.scan_camera') }}
                </button>
                <button type="button" id="btn-stop-camera" class="btn btn-outline-danger d-none">
                    <i class="bi bi-stop-circle"></i> {{ __('app.qr_lookup.close_camera') }}
                </button>
            </div>
        </div>

        <div id="camera-scan-alert" class="alert alert-warning small d-none mb-3" role="alert"></div>
        <div id="qr-camera-reader" class="border rounded mb-3 d-none" style="max-width: 420px;"></div>

        <form id="customer-search-form" method="GET" action="{{ $actionRoute }}" class="row g-2 align-items-end">
            <div class="col-md-8 col-lg-6">
                <label for="q" class="form-label mb-1">{{ __('app.qr_lookup.search_label') }}</label>
                <input type="text" id="q" name="q" value="{{ $customerSearch }}" class="form-control"
                       placeholder="{{ __('app.qr_lookup.search_placeholder') }}">
            </div>
            <div class="col-auto d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-outline-success"><i class="bi bi-search"></i> {{ __('app.common.search') }}</button>
                @if($customerSearch !== '')
                    <a href="{{ $actionRoute }}" class="btn btn-outline-secondary">{{ __('app.common.reset') }}</a>
                @endif
            </div>
        </form>
    </div>
</div>

@if($customerSearch !== '' && $customers->isEmpty())
    <div class="alert alert-warning shadow-sm mb-3" role="alert">
        <i class="bi bi-exclamation-circle-fill"></i>
        <strong>{{ __('app.qr_lookup.not_found_prefix') }}</strong>
        {!! __('app.qr_lookup.not_found_detail', ['query' => '<code>' . e($customerSearch) . '</code>']) !!}
    </div>
@endif

@once
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const panel = document.querySelector('.sk-qr-panel');
    const quickInput = document.getElementById('qr-quick-code');
    const searchForm = document.getElementById('customer-search-form');
    const searchInput = document.getElementById('q');
    const btnScan = document.getElementById('btn-scan-camera');
    const btnStop = document.getElementById('btn-stop-camera');
    const alertBox = document.getElementById('camera-scan-alert');
    const readerEl = document.getElementById('qr-camera-reader');

    const msgHttps = panel?.dataset?.msgHttps || 'Camera scanning requires HTTPS or localhost.';
    const msgLib = panel?.dataset?.msgLib || 'Camera QR scanner library is not loaded.';
    const msgDenied = panel?.dataset?.msgDenied || 'Camera is unavailable or permission was denied.';

    let html5QrScanner = null;

    function submitDetectedCode(rawCode) {
        const cleaned = (rawCode || '').trim();
        if (!cleaned || !searchInput || !searchForm) {
            return;
        }
        searchInput.value = cleaned;
        searchForm.submit();
    }

    if (quickInput) {
        quickInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitDetectedCode(quickInput.value);
            }
        });
    }

    function showCameraMessage(message) {
        if (!alertBox) {
            return;
        }
        alertBox.textContent = message;
        alertBox.classList.remove('d-none');
    }

    async function stopScanner() {
        if (html5QrScanner) {
            try {
                await html5QrScanner.stop();
                html5QrScanner.clear();
            } catch (_) {
                // Abaikan jika kamera sudah berhenti
            }
            html5QrScanner = null;
        }
        readerEl?.classList.add('d-none');
        btnStop?.classList.add('d-none');
        btnScan?.classList.remove('d-none');
    }

    if (btnScan) {
        btnScan.addEventListener('click', function () {
            alertBox?.classList.add('d-none');

            const host = window.location.hostname;
            const isLocalhost = host === 'localhost' || host === '127.0.0.1' || host === '::1';
            const isSecure = window.isSecureContext || window.location.protocol === 'https:' || isLocalhost;

            if (!isSecure || !navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                showCameraMessage(msgHttps);
                quickInput?.focus();
                return;
            }

            if (typeof Html5Qrcode === 'undefined') {
                showCameraMessage(msgLib);
                quickInput?.focus();
                return;
            }

            readerEl.classList.remove('d-none');
            btnScan.classList.add('d-none');
            btnStop.classList.remove('d-none');

            html5QrScanner = new Html5Qrcode('qr-camera-reader');
            html5QrScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                function (decodedText) {
                    stopScanner().finally(function () {
                        submitDetectedCode(decodedText);
                    });
                },
                function () {}
            ).catch(function () {
                stopScanner();
                showCameraMessage(msgDenied);
                quickInput?.focus();
            });
        });
    }

    if (btnStop) {
        btnStop.addEventListener('click', function () {
            stopScanner();
        });
    }
});
</script>
@endpush
@endonce
