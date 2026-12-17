# Fitur Berita Sampah Indonesia untuk Nasabah (PBI-19)

Dokumentasi teknis dan panduan uji untuk fitur **Berita Sampah Indonesia** (*read-only*, pembaruan otomatis dari RSS) di portal Nasabah **SetorKu**.

---

## 1. Tujuan & Ruang Lingkup

- Memberikan nasabah akses baca berita terkini seputar pengelolaan sampah, daur ulang, bank sampah, plastik, kompos, dan lingkungan di Indonesia langsung di dalam SetorKu.
- **Read-only khusus peran Nasabah**: tidak ada fitur CRUD atau moderasi berita oleh Admin maupun Petugas. Guest diarahkan ke halaman login, sedangkan Admin dan Petugas ditolak (`403 Forbidden`).
- **Tanpa paket baru & tanpa API berbayar**: seluruh pengambilan dan parsing feed menggunakan `Http` facade Laravel dan ekstensi `SimpleXML` bawaan PHP (RSS 2.0 & Atom sederhana). Tidak melakukan *HTML scraping* dan tidak menyalin isi artikel penuh.

---

## 2. Cara Kerja Pembaruan Otomatis

### a. Pemicu Utama (Saat Halaman Dibuka / Di-Refresh)
Setiap kali nasabah membuka atau me-refresh halaman **Berita** (`/nasabah/berita`) atau **Dashboard Nasabah** (`/nasabah/dashboard`), sistem memanggil `NewsFeedService::refreshIfStale()` secara langsung:

1. **Pengecekan kesegaran (*staleness*)**:
   - Waktu sinkronisasi terakhir disimpan pada Cache key `berita:last_sync_at` dengan driver `CACHE_STORE=database` (tabel `cache` di MySQL lokal maupun TiDB Cloud pada Render — aman terhadap *ephemeral filesystem* Render).
   - Jika cache kosong/dibersihkan, sistem melakukan fallback ke `NewsArticle::max('fetched_at')` pada database.
   - Jika selisih waktu masih di bawah `BERITA_INTERVAL_MENIT` (default `15` menit; bila `0` otomatis memakai `BERITA_INTERVAL_JAM * 60` menit), sinkronisasi dilewati sehingga halaman sangat cepat.
2. **Pengambilan paralel & sinkron langsung saat refresh**:
   - Seluruh feed RSS/Atom diambil **secara paralel** menggunakan `Http::pool()` (`connectTimeout` maks `4` detik).
   - Pada **kunjungan pertama (tabel `news_articles` kosong)**: batas total sinkronisasi adalah `10` detik (`BERITA_BATAS_SINKRON_AWAL_DETIK`).
   - Pada **refresh halaman ketika data melewati interval (`stale`)**: batas waktu ketat adalah `6` detik (`BERITA_BATAS_SINKRON_HALAMAN_DETIK`), berjalan sebelum query database/render view sehingga **satu kali refresh langsung menampilkan berita terbaru** tanpa perlu refresh kedua.
3. **Pencegahan sinkronisasi ganda & isolasi kesalahan**:
   - Dilindungi `Cache::lock('berita:sync_lock', ...)` (tabel `cache_locks` pada `CACHE_STORE=database`) agar permintaan bersamaan tidak menjalankan sinkronisasi ganda.
   - Kegagalan pada satu sumber (timeout, HTTP 4xx/5xx, XML rusak) dicatat lewat `Log::warning()`, tidak menghentikan sumber lain, tidak menghapus data lama yang masih valid, dan tidak pernah menampilkan halaman error kepada nasabah.
   - Jika seluruh sumber gagal serentak, dipasang jeda singkat (`2` menit) agar halaman tidak berulang kali menunggu timeout.

### b. Pemicu Pendukung (Laravel Scheduler)
Perintah `berita:sinkronisasi` didaftarkan pada `routes/console.php` mengikuti `BERITA_INTERVAL_MENIT` (`*/15 * * * *` untuk default 15 menit, atau mengikuti `BERITA_INTERVAL_JAM` bila `BERITA_INTERVAL_MENIT=0`) dengan `->withoutOverlapping()`.

- **Di lingkungan lokal (Windows/Laragon)**: scheduler berjalan bila Anda menjalankan perintah berikut di terminal terpisah:
  ```powershell
  php artisan schedule:work
  ```
- **Di Render (paket Free)**: tidak perlu menambah *background worker* atau *cron job* berbayar; mekanisme pemicu saat halaman dibuka (bagian 2a) menjadi pembaruan utama selama server menyala.

---

## 3. Sumber Feed RSS Terkonfigurasi

Seluruh feed berikut didefinisikan pada `config/berita.php` dan telah diverifikasi merespons HTTP `200` dengan XML RSS valid:

| Nama Sumber | URL Feed | Catatan |
| --- | --- | --- |
| **Google News Indonesia** | `https://news.google.com/rss/search?q=sampah+indonesia&hl=id&gl=ID&ceid=ID:id` | Nama media asli dibaca otomatis dari elemen `<source>` |
| **Mongabay Indonesia** | `https://mongabay.co.id/feed/` | Berita lingkungan umum, disaring oleh kata kunci; format tanggal bulan Indonesia (`Des`, `Mei`, dll.) dinormalisasi otomatis |
| **Greeners.co** | `https://www.greeners.co/feed/` | Media lingkungan & pengelolaan sampah Indonesia, disaring oleh kata kunci |
| **Tempo Nasional** | `https://rss.tempo.co/nasional` | Berita nasional Indonesia, disaring oleh kata kunci |

**Filter kata kunci bawaan**: `sampah`, `plastik`, `daur ulang`, `bank sampah`, `TPA`, `TPS`, `limbah`, `mikroplastik`, `residu`, `kompos`, `circular economy`.

---

## 4. Keamanan, Sanitasi & Penyimpanan

- **Tabel `news_articles`**: menyimpan `title`, `url`, `url_hash` (`char(64)` unik dari `sha256(url)`), `summary` (maks 300 karakter, opsional), `image_url` (opsional), `source_name`, `published_at` (terindeks), dan `fetched_at`. Tidak ada *foreign key* ke tabel transaksi/nasabah.
- **Anti-duplikat**: penyimpanan memakai `NewsArticle::upsert()` berdasarkan `url_hash`.
- **Sanitasi input RSS**:
  - Tag HTML (termasuk blok `<script>`/`<style>` dan tag ter-encode seperti `&lt;script&gt;`) dibersihkan dengan `strip_tags` + `html_entity_decode`.
  - Ringkasan dipotong maksimal `300` karakter.
  - Hanya menerima `url` dan `image_url` dengan skema `http://` atau `https://` (`javascript:`, `data:`, `ftp:`, dll. ditolak).
- **Keamanan tampilan**: seluruh data di Blade di-escape memakai `{{ }}` (tanpa `{!! !!}`), tautan eksternal memakai `target="_blank" rel="noopener noreferrer"`, gambar memakai `loading="lazy"` + fallback ikon, dan tanggal selalu dikonversi ke zona waktu `Asia/Jakarta` (`WIB`) di view.
- **Pembersihan otomatis**: artikel dengan `published_at` lebih lama dari `maks_umur_hari` (default `90` hari) dihapus otomatis setiap sinkronisasi.

---

## 5. Konfigurasi `.env`

| Variabel | Nilai Default | Deskripsi |
| --- | --- | --- |
| `BERITA_AKTIF` | `true` | Mengaktifkan/menonaktifkan sinkronisasi otomatis berita |
| `BERITA_INTERVAL_MENIT` | `15` | Jeda minimal antar pembaruan otomatis saat halaman di-refresh (menit; `0` = fallback ke `BERITA_INTERVAL_JAM`) |
| `BERITA_INTERVAL_JAM` | `6` | Jeda minimal cadangan (jam) bila `BERITA_INTERVAL_MENIT=0` |
| `BERITA_HTTP_TIMEOUT` | `8` | Batas waktu permintaan HTTP per sumber feed (detik) |
| `BERITA_MAKS_ITEM_PER_SUMBER` | `30` | Batas jumlah item yang dibaca per sumber tiap sinkronisasi |
| `BERITA_MAKS_UMUR_HARI` | `90` | Batas umur maksimal artikel sebelum dihapus otomatis (hari) |
| `BERITA_BATAS_SINKRON_AWAL_DETIK` | `10` | Batas waktu total sinkronisasi langsung saat tabel kosong (detik) |
| `BERITA_BATAS_SINKRON_HALAMAN_DETIK` | `6` | Batas waktu ketat sinkronisasi paralel langsung saat refresh halaman berisi data stale (detik) |

---

## 6. Cara Uji Manual (Windows / Laragon)

```powershell
# 1. Aktifkan PHP Laragon 8.3 pada sesi PowerShell
$env:Path = 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;' + $env:Path

# 2. Jalankan migrasi tabel news_articles
php artisan migrate

# 3. Uji sinkronisasi manual lewat Artisan command
php artisan berita:sinkronisasi --force

# 4. (Opsional) Jalankan scheduler lokal di terminal terpisah
php artisan schedule:work

# 5. Jalankan server lokal
php artisan serve --host=localhost --port=8000
```

Langkah verifikasi di browser:
1. Login sebagai **Nasabah** (`nasabah1@banksampah.test` / `password`).
2. Pada **Dashboard Nasabah**, pastikan widget **Berita Terbaru** menampilkan maksimal 3 artikel terbaru beserta tautan **Lihat semua**.
3. Klik menu **Berita** (`/nasabah/berita`): periksa kartu berita (maksimal 9 per halaman), tampilan gambar/fallback ikon, tanggal bertanda `WIB`, tautan terbuka di tab baru, dan catatan sumber pihak ketiga di bawah halaman.
4. Uji pergantian **tema gelap/terang** dan **bahasa ID/EN** pada halaman Berita dan Dashboard.
5. Login sebagai **Admin** dan **Petugas**, lalu buka `/nasabah/berita` — pastikan keduanya mendapat halaman **403 Forbidden**; dalam keadaan logout (guest), pastikan diarahkan ke `/login`.

> **Catatan TLS pada Laragon Windows**: Jika `php artisan berita:sinkronisasi --force` di komputer lokal Windows mencatat `cURL error 60: unable to get local issuer certificate` pada `storage/logs/laravel.log`, penyebab umumnya adalah berkas `C:\laragon\etc\ssl\cacert.pem` bawaan Laragon yang sudah kedaluwarsa (atau sertifikat proxy/antivirus lokal). Pada server produksi Render (container Docker Debian), paket `ca-certificates` sudah diperbarui secara otomatis saat build image.

---

## 7. Keterbatasan

1. **Tanpa moderasi admin**: berita tampil langsung berdasarkan hasil filter kata kunci dari feed RSS; tidak ada fitur sembunyikan/edit/hapus manual di antarmuka admin.
2. **Ketergantungan pihak ketiga**: ketersediaan artikel, kecepatan pembaruan, gambar thumbnail, dan struktur XML sepenuhnya bergantung pada penyedia feed eksternal.
3. **Tautan Google News**: artikel dari Google News RSS mengarah ke tautan pengalihan resmi `news.google.com` yang meneruskan pembaca ke media penerbit asli.
4. **Pembaruan pada Render Free**: karena Render Free menidurkan container saat tidak ada trafik, pembaruan otomatis terjadi saat nasabah membuka Dashboard atau halaman Berita setelah interval terlewati.
