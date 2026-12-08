/**
 * SetorKu — Pengelola Tema Gelap / Terang (Bootstrap 5.3 data-bs-theme).
 *
 * - Menyimpan pilihan pengguna di localStorage ("setorku-theme").
 * - Default mengikuti prefers-color-scheme perangkat bila belum ada pilihan tersimpan.
 * - Menyinkronkan seluruh tombol [data-theme-toggle] (desktop & mobile) di halaman.
 * - Memancarkan event "setorku:theme-changed" agar komponen dinamis (mis. Chart.js) ikut berubah.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'setorku-theme';

    function getSavedTheme() {
        try {
            var val = window.localStorage.getItem(STORAGE_KEY);
            return (val === 'dark' || val === 'light') ? val : null;
        } catch (e) {
            return null;
        }
    }

    function getSystemTheme() {
        return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
            ? 'dark'
            : 'light';
    }

    function resolveTheme() {
        return getSavedTheme() || getSystemTheme();
    }

    function updateButtons(theme) {
        var buttons = document.querySelectorAll('[data-theme-toggle]');
        var isDark = (theme === 'dark');

        for (var i = 0; i < buttons.length; i++) {
            var btn = buttons[i];
            var icon = btn.querySelector('[data-theme-icon]');
            var labelToLight = btn.getAttribute('data-label-light') || 'Aktifkan mode terang';
            var labelToDark = btn.getAttribute('data-label-dark') || 'Aktifkan mode gelap';
            var nextLabel = isDark ? labelToLight : labelToDark;

            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('aria-label', nextLabel);
            btn.setAttribute('title', nextLabel);

            if (icon) {
                icon.classList.remove('bi-sun-fill', 'bi-moon-stars-fill');
                icon.classList.add(isDark ? 'bi-sun-fill' : 'bi-moon-stars-fill');
            }
        }
    }

    function applyTheme(theme, persist) {
        var normalized = (theme === 'dark') ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', normalized);

        if (persist) {
            try {
                window.localStorage.setItem(STORAGE_KEY, normalized);
            } catch (e) {
                // Abaikan bila mode private/storage tidak tersedia
            }
        }

        updateButtons(normalized);

        try {
            window.dispatchEvent(new CustomEvent('setorku:theme-changed', {
                detail: { theme: normalized }
            }));
        } catch (e) {
            // Abaikan pada browser lawas
        }
    }

    function bindToggles() {
        var current = document.documentElement.getAttribute('data-bs-theme') || resolveTheme();
        applyTheme(current, false);

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest ? event.target.closest('[data-theme-toggle]') : null;
            if (!trigger) {
                return;
            }
            var active = document.documentElement.getAttribute('data-bs-theme') || resolveTheme();
            applyTheme(active === 'dark' ? 'light' : 'dark', true);
        });

        if (window.matchMedia) {
            var media = window.matchMedia('(prefers-color-scheme: dark)');
            var handleSystemChange = function (e) {
                if (getSavedTheme() === null) {
                    applyTheme(e.matches ? 'dark' : 'light', false);
                }
            };
            if (typeof media.addEventListener === 'function') {
                media.addEventListener('change', handleSystemChange);
            } else if (typeof media.addListener === 'function') {
                media.addListener(handleSystemChange);
            }
        }
    }

    window.SetorKuTheme = {
        get: function () {
            return document.documentElement.getAttribute('data-bs-theme') || resolveTheme();
        },
        set: function (theme) {
            applyTheme(theme, true);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindToggles);
    } else {
        bindToggles();
    }
})();
