<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pengaturan Fitur Berita Sampah Indonesia — PBI-19
    |--------------------------------------------------------------------------
    |
    | Mengambil berita publik seputar pengelolaan sampah & lingkungan Indonesia
    | dari feed RSS/Atom resmi secara otomatis tanpa API key maupun scraping HTML.
    |
    */

    'aktif' => filter_var(env('BERITA_AKTIF', true), FILTER_VALIDATE_BOOLEAN),

    // Interval pembaruan otomatis (jam) untuk refreshIfStale() dan scheduler
    'interval_jam' => max(1, (int) env('BERITA_INTERVAL_JAM', 6)),

    // Batas waktu tunggu HTTP per sumber feed (detik)
    'http_timeout' => max(2, (int) env('BERITA_HTTP_TIMEOUT', 8)),

    // Batas waktu total (detik) untuk sinkronisasi langsung saat tabel masih kosong
    'batas_sinkron_awal_detik' => max(3, (int) env('BERITA_BATAS_SINKRON_AWAL_DETIK', 10)),

    // Jumlah item maksimal yang diproses per sumber dalam satu kali sinkronisasi
    'maks_item_per_sumber' => max(1, (int) env('BERITA_MAKS_ITEM_PER_SUMBER', 30)),

    // Umur maksimal artikel (hari); artikel lebih lama dihapus saat sinkronisasi
    'maks_umur_hari' => max(1, (int) env('BERITA_MAKS_UMUR_HARI', 90)),

    // Header User-Agent standar aplikasi saat meminta feed RSS
    'user_agent' => env('BERITA_USER_AGENT', 'SetorKu/1.0 (+https://github.com/Premasesar/SetorKu; RSS News Reader)'),

    // Kata kunci relevansi (cocok di judul atau ringkasan, case-insensitive)
    'kata_kunci' => [
        'sampah',
        'plastik',
        'daur ulang',
        'bank sampah',
        'TPA',
        'TPS',
        'limbah',
        'mikroplastik',
        'residu',
        'kompos',
        'circular economy',
    ],

    // Daftar feed RSS terverifikasi (HTTP 200 & XML valid)
    'sumber' => [
        [
            'name' => 'Google News Indonesia',
            'url' => 'https://news.google.com/rss/search?q=sampah+indonesia&hl=id&gl=ID&ceid=ID:id',
        ],
        [
            'name' => 'Mongabay Indonesia',
            'url' => 'https://mongabay.co.id/feed/',
        ],
        [
            'name' => 'Greeners.co',
            'url' => 'https://www.greeners.co/feed/',
        ],
        [
            'name' => 'Tempo Nasional',
            'url' => 'https://rss.tempo.co/nasional',
        ],
    ],
];
