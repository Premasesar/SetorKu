{{-- Skrip anti-FOUC: terapkan data-bs-theme sebelum halaman dirender --}}
<script>
(function () {
    try {
        var saved = localStorage.getItem('setorku-theme');
        var theme = (saved === 'dark' || saved === 'light')
            ? saved
            : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', theme);
    } catch (e) {
        document.documentElement.setAttribute('data-bs-theme', 'light');
    }
})();
</script>
