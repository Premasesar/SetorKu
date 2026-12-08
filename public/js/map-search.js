/**
 * SetorKu — Pencarian Lokasi pada Peta (Nominatim + fallback Photon via /api/geocode)
 *
 * Fitur:
 * - Debounce ~500 ms saat mengetik
 * - Mengirim bias lokasi peta aktif (viewbox + pusat lat/lng) tanpa membatasi keras (bounded=0)
 * - Pencarian langsung dengan klik tombol cari atau tombol Enter (mencegah submit form induk)
 * - Navigasi keyboard (ArrowUp, ArrowDown, Enter, Escape) dan klik luar untuk menutup dropdown
 * - Tampilan saran terstruktur: nama tempat (tebal), jenis lokasi (badge), alamat singkat/kota (abu-abu)
 * - State loading, input terlalu pendek, hasil kosong yang membantu, rate limit (429), dan error jaringan/offline
 * - Semua pesan diambil dari data-msg-* (mengikuti sistem lokalisasi ID/EN)
 * - Tampilan mengikuti mode gelap/terang lewat CSS variables (.sk-map-search__*)
 */
(function () {
    'use strict';

    var DEBOUNCE_MS = 500;
    var MIN_LENGTH = 3;

    function extractBiasFromMap(map) {
        if (!map || typeof map.getBounds !== 'function' || typeof map.getCenter !== 'function') {
            return null;
        }
        try {
            var bounds = map.getBounds();
            var center = map.getCenter();
            if (!bounds || !center) {
                return null;
            }
            var west = bounds.getWest();
            var north = bounds.getNorth();
            var east = bounds.getEast();
            var south = bounds.getSouth();
            if (
                !isFinite(west) || !isFinite(north) || !isFinite(east) || !isFinite(south)
                || !isFinite(center.lat) || !isFinite(center.lng)
            ) {
                return null;
            }
            return {
                viewbox: west.toFixed(4) + ',' + north.toFixed(4) + ',' + east.toFixed(4) + ',' + south.toFixed(4),
                lat: center.lat.toFixed(4),
                lng: center.lng.toFixed(4)
            };
        } catch (e) {
            return null;
        }
    }

    function iconClassForKind(kind) {
        if (kind === 'street') {
            return 'bi bi-signpost-2-fill';
        }
        if (kind === 'village' || kind === 'district' || kind === 'city' || kind === 'area') {
            return 'bi bi-map-fill';
        }
        return 'bi bi-geo-alt-fill';
    }

    function attach(searchRoot, onSelect, attachOptions) {
        if (!searchRoot || searchRoot.getAttribute('data-map-search-ready') === '1') {
            return;
        }
        searchRoot.setAttribute('data-map-search-ready', '1');

        var opts = attachOptions || {};
        var input = searchRoot.querySelector('[data-map-search-input]');
        var button = searchRoot.querySelector('[data-map-search-btn]');
        var dropdown = searchRoot.querySelector('[data-map-search-results]');
        var geocodeUrl = searchRoot.getAttribute('data-geocode-url') || '/api/geocode';

        if (!input || !dropdown) {
            return;
        }

        var msg = {
            loading: searchRoot.getAttribute('data-msg-loading') || 'Mencari lokasi…',
            empty: searchRoot.getAttribute('data-msg-empty') || 'Lokasi tidak ditemukan. Coba nama jalan, desa, atau kecamatan terdekat, atau klik langsung pada peta.',
            tooShort: searchRoot.getAttribute('data-msg-too-short') || 'Ketik minimal 3 karakter untuk mencari lokasi.',
            error: searchRoot.getAttribute('data-msg-error') || 'Gagal menghubungi layanan pencarian lokasi.',
            rateLimited: searchRoot.getAttribute('data-msg-rate-limited') || 'Terlalu banyak permintaan pencarian. Tunggu sebentar.'
        };

        var debounceTimer = null;
        var abortController = null;
        var currentResults = [];
        var activeIndex = -1;

        function resolveBias() {
            if (typeof opts.getBias === 'function') {
                return opts.getBias();
            }
            if (opts.map) {
                return extractBiasFromMap(opts.map);
            }
            return null;
        }

        function openDropdown() {
            dropdown.classList.remove('d-none');
            input.setAttribute('aria-expanded', 'true');
        }

        function closeDropdown() {
            dropdown.classList.add('d-none');
            dropdown.innerHTML = '';
            input.setAttribute('aria-expanded', 'false');
            currentResults = [];
            activeIndex = -1;
        }

        function renderState(className, iconClass, text) {
            dropdown.innerHTML = '';
            var box = document.createElement('div');
            box.className = className;

            if (iconClass) {
                var icon = document.createElement('i');
                icon.className = iconClass + ' me-1';
                icon.setAttribute('aria-hidden', 'true');
                box.appendChild(icon);
            }

            var span = document.createElement('span');
            span.textContent = text;
            box.appendChild(span);

            dropdown.appendChild(box);
            currentResults = [];
            activeIndex = -1;
            openDropdown();
        }

        function renderLoading() {
            dropdown.innerHTML = '';
            var box = document.createElement('div');
            box.className = 'sk-map-search__loading d-flex align-items-center gap-2';

            var spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm text-success';
            spinner.setAttribute('role', 'status');
            spinner.setAttribute('aria-hidden', 'true');

            var span = document.createElement('span');
            span.textContent = msg.loading;

            box.appendChild(spinner);
            box.appendChild(span);
            dropdown.appendChild(box);
            currentResults = [];
            activeIndex = -1;
            openDropdown();
        }

        function highlightActive() {
            var items = dropdown.querySelectorAll('.sk-map-search__item');
            for (var i = 0; i < items.length; i++) {
                items[i].classList.toggle('active', i === activeIndex);
                items[i].setAttribute('aria-selected', i === activeIndex ? 'true' : 'false');
            }
        }

        function selectItem(item) {
            if (!item) {
                return;
            }
            var chosenTitle = String(item.title || item.display_name || '');
            input.value = chosenTitle;
            closeDropdown();
            if (typeof onSelect === 'function') {
                onSelect({
                    lat: Number(item.lat),
                    lon: Number(item.lon),
                    title: chosenTitle,
                    subtitle: String(item.subtitle || ''),
                    kind: String(item.kind || 'place'),
                    kind_label: String(item.kind_label || ''),
                    display_name: String(item.display_name || chosenTitle)
                });
            }
        }

        function renderResults(results) {
            if (!Array.isArray(results) || results.length === 0) {
                renderState('sk-map-search__empty', 'bi bi-geo-alt', msg.empty);
                return;
            }

            dropdown.innerHTML = '';
            currentResults = results;
            activeIndex = -1;

            results.forEach(function (item, idx) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sk-map-search__item';
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', 'false');

                var icon = document.createElement('i');
                icon.className = iconClassForKind(item.kind);
                icon.setAttribute('aria-hidden', 'true');

                var content = document.createElement('div');
                content.className = 'sk-map-search__content';

                var head = document.createElement('div');
                head.className = 'sk-map-search__head';

                var titleEl = document.createElement('span');
                titleEl.className = 'sk-map-search__title';
                titleEl.textContent = item.title || item.display_name || '';
                head.appendChild(titleEl);

                if (item.kind_label) {
                    var badgeEl = document.createElement('span');
                    badgeEl.className = 'sk-map-search__badge';
                    badgeEl.textContent = item.kind_label;
                    head.appendChild(badgeEl);
                }

                content.appendChild(head);

                if (item.subtitle) {
                    var subEl = document.createElement('div');
                    subEl.className = 'sk-map-search__subtitle';
                    subEl.textContent = item.subtitle;
                    content.appendChild(subEl);
                }

                btn.appendChild(icon);
                btn.appendChild(content);

                btn.addEventListener('click', function () {
                    selectItem(item);
                });

                btn.addEventListener('mouseenter', function () {
                    activeIndex = idx;
                    highlightActive();
                });

                dropdown.appendChild(btn);
            });

            openDropdown();
        }

        function runSearch(query, explicitTrigger) {
            var q = (query || '').trim();

            if (q.length === 0) {
                if (explicitTrigger) {
                    renderState('sk-map-search__empty', 'bi bi-info-circle', msg.tooShort);
                } else {
                    closeDropdown();
                }
                return;
            }

            if (q.length < MIN_LENGTH) {
                renderState('sk-map-search__empty', 'bi bi-info-circle', msg.tooShort);
                return;
            }

            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                renderState('sk-map-search__error', 'bi bi-wifi-off', msg.error);
                return;
            }

            if (abortController) {
                abortController.abort();
            }
            abortController = typeof AbortController !== 'undefined' ? new AbortController() : null;

            renderLoading();

            var params = ['q=' + encodeURIComponent(q)];
            var bias = resolveBias();
            if (bias) {
                if (bias.viewbox) {
                    params.push('viewbox=' + encodeURIComponent(bias.viewbox));
                }
                if (bias.lat !== undefined && bias.lng !== undefined) {
                    params.push('lat=' + encodeURIComponent(String(bias.lat)));
                    params.push('lng=' + encodeURIComponent(String(bias.lng)));
                }
            }

            var sep = geocodeUrl.indexOf('?') === -1 ? '?' : '&';
            var url = geocodeUrl + sep + params.join('&');

            var fetchOptions = {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            };
            if (abortController) {
                fetchOptions.signal = abortController.signal;
            }

            fetch(url, fetchOptions)
                .then(function (response) {
                    return response
                        .json()
                        .catch(function () {
                            return {};
                        })
                        .then(function (data) {
                            return { status: response.status, ok: response.ok, data: data };
                        });
                })
                .then(function (res) {
                    if (res.status === 429) {
                        renderState('sk-map-search__error', 'bi bi-hourglass-split', msg.rateLimited);
                        return;
                    }
                    if (res.status === 422) {
                        renderState(
                            'sk-map-search__empty',
                            'bi bi-info-circle',
                            (res.data && res.data.message) ? res.data.message : msg.tooShort
                        );
                        return;
                    }
                    if (!res.ok) {
                        renderState(
                            'sk-map-search__error',
                            'bi bi-exclamation-triangle',
                            (res.data && res.data.message) ? res.data.message : msg.error
                        );
                        return;
                    }

                    renderResults(res.data && res.data.results ? res.data.results : []);
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    renderState('sk-map-search__error', 'bi bi-wifi-off', msg.error);
                });
        }

        input.addEventListener('input', function () {
            if (debounceTimer) {
                window.clearTimeout(debounceTimer);
            }
            var q = input.value.trim();
            if (q.length === 0) {
                if (abortController) {
                    abortController.abort();
                }
                closeDropdown();
                return;
            }
            debounceTimer = window.setTimeout(function () {
                runSearch(input.value, false);
            }, DEBOUNCE_MS);
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' && currentResults.length > 0) {
                event.preventDefault();
                activeIndex = (activeIndex + 1) % currentResults.length;
                highlightActive();
                return;
            }
            if (event.key === 'ArrowUp' && currentResults.length > 0) {
                event.preventDefault();
                activeIndex = activeIndex <= 0 ? currentResults.length - 1 : activeIndex - 1;
                highlightActive();
                return;
            }
            if (event.key === 'Escape') {
                closeDropdown();
                return;
            }
            if (event.key === 'Enter') {
                event.preventDefault();
                if (debounceTimer) {
                    window.clearTimeout(debounceTimer);
                }
                if (activeIndex >= 0 && currentResults[activeIndex]) {
                    selectItem(currentResults[activeIndex]);
                } else {
                    runSearch(input.value, true);
                }
            }
        });

        if (button) {
            button.addEventListener('click', function () {
                if (debounceTimer) {
                    window.clearTimeout(debounceTimer);
                }
                runSearch(input.value, true);
            });
        }

        document.addEventListener('click', function (event) {
            if (!searchRoot.contains(event.target)) {
                closeDropdown();
            }
        });
    }

    function initInteractiveMap(options) {
        if (!options || typeof window.L === 'undefined') {
            return null;
        }

        var mapEl = document.getElementById(options.mapId);
        var latInput = document.getElementById(options.latInputId || 'latitude');
        var lngInput = document.getElementById(options.lngInputId || 'longitude');

        if (!mapEl || !latInput || !lngInput) {
            return null;
        }

        var defaultLat = typeof options.defaultLat === 'number' ? options.defaultLat : -7.7970680;
        var defaultLng = typeof options.defaultLng === 'number' ? options.defaultLng : 110.3705290;
        var defaultZoom = typeof options.defaultZoom === 'number' ? options.defaultZoom : 13;
        var selectedZoom = typeof options.selectedZoom === 'number' ? options.selectedZoom : 16;
        var minLat = typeof options.minLat === 'number' ? options.minLat : -90;
        var maxLat = typeof options.maxLat === 'number' ? options.maxLat : 90;
        var minLng = typeof options.minLng === 'number' ? options.minLng : -180;
        var maxLng = typeof options.maxLng === 'number' ? options.maxLng : 180;

        function parseValidCoord(rawLat, rawLng) {
            if (rawLat === '' || rawLng === '') {
                return null;
            }
            var lat = Number(String(rawLat).trim());
            var lng = Number(String(rawLng).trim());
            if (!isFinite(lat) || !isFinite(lng)) {
                return null;
            }
            if (lat < minLat || lat > maxLat || lng < minLng || lng > maxLng) {
                return null;
            }
            return { lat: lat, lng: lng };
        }

        var init = parseValidCoord(latInput.value, lngInput.value);
        var centerLat = init ? init.lat : defaultLat;
        var centerLng = init ? init.lng : defaultLng;

        var L = window.L;
        var map = L.map(mapEl).setView([centerLat, centerLng], init ? selectedZoom : defaultZoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        var marker = null;

        function bindMarkerDrag(m) {
            m.on('dragend', function (e) {
                var pos = e.target.getLatLng();
                setCoords(pos.lat, pos.lng);
            });
        }

        function setCoords(lat, lng) {
            latInput.value = Number(lat).toFixed(7);
            lngInput.value = Number(lng).toFixed(7);
            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                bindMarkerDrag(marker);
            } else {
                marker.setLatLng([lat, lng]);
            }
        }

        if (init) {
            marker = L.marker([init.lat, init.lng], { draggable: true }).addTo(map);
            bindMarkerDrag(marker);
        }

        map.on('click', function (e) {
            setCoords(e.latlng.lat, e.latlng.lng);
        });

        function syncFromInputs() {
            var parsed = parseValidCoord(latInput.value, lngInput.value);
            if (!parsed) {
                return;
            }
            if (!marker) {
                marker = L.marker([parsed.lat, parsed.lng], { draggable: true }).addTo(map);
                bindMarkerDrag(marker);
            } else {
                marker.setLatLng([parsed.lat, parsed.lng]);
            }
            map.panTo([parsed.lat, parsed.lng]);
        }

        latInput.addEventListener('change', syncFromInputs);
        lngInput.addEventListener('change', syncFromInputs);

        if (options.searchInputId) {
            var searchInput = document.getElementById(options.searchInputId);
            var searchRoot = searchInput ? searchInput.closest('[data-map-search]') : null;
            if (searchRoot) {
                attach(
                    searchRoot,
                    function (place) {
                        if (!isFinite(place.lat) || !isFinite(place.lon)) {
                            return;
                        }
                        setCoords(place.lat, place.lon);
                        if (typeof map.flyTo === 'function') {
                            map.flyTo([place.lat, place.lon], selectedZoom, { duration: 0.8 });
                        } else {
                            map.setView([place.lat, place.lon], selectedZoom);
                        }
                    },
                    { map: map }
                );
            }
        }

        window.setTimeout(function () {
            map.invalidateSize();
        }, 150);

        return { map: map, setCoords: setCoords };
    }

    window.SetorKuMapSearch = {
        attach: attach,
        initInteractiveMap: initInteractiveMap,
        extractBiasFromMap: extractBiasFromMap
    };
})();
