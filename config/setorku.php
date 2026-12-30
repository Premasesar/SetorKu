<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Titik Depot Bank Sampah (Titik 0 Optimasi Rute — PBI-11)
    |--------------------------------------------------------------------------
    |
    | Digunakan sebagai titik keberangkatan dan kepulangan pada perhitungan
    | rute tertutup penjemputan sampah (Haversine + Nearest Neighbor + 2-Opt).
    | Default mengarah ke pusat Kota Yogyakarta.
    |
    */
    'bank_sampah' => [
        'name' => env('BANK_SAMPAH_NAME', 'Bank Sampah SetorKu Yogyakarta'),
        'lat' => (float) env('BANK_SAMPAH_LAT', -7.7970680),
        'lng' => (float) env('BANK_SAMPAH_LNG', 110.3705290),
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Admin Awal pada Seeder (PBI-15)
    |--------------------------------------------------------------------------
    |
    | Memungkinkan pemilik proyek mengisi Gmail aslinya di SEED_ADMIN_EMAIL
    | agar akun Admin langsung cocok saat login menggunakan Google.
    | Pada environment production, hanya email ini yang akan di-seed sebagai
    | admin pertama (tanpa password lokal).
    |
    */
    'seed_admin_email' => env('SEED_ADMIN_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Penarikan Saldo Online (Transfer Manual oleh Admin — PBI-20)
    |--------------------------------------------------------------------------
    */
    'withdrawal' => [
        'min_online_amount' => max(1, (int) env('MIN_ONLINE_WITHDRAWAL', 10000)),
        'providers' => [
            'bank' => ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI'],
            'e_wallet' => ['DANA', 'GoPay', 'OVO', 'ShopeePay'],
        ],
    ],
];
