# Checklist Deployment Render (Docker) + TiDB Cloud — SetorKu

Dokumen ini merupakan daftar periksa operasional siap pakai untuk menggelar aplikasi **SetorKu** (Laravel 12 + PHP 8.3 Apache Docker) ke **Render Web Service** menggunakan database eksternal **TiDB Cloud Starter** (MySQL-compatible wajib TLS) dan autentikasi **Google OAuth 2.0**.

> **Catatan Keamanan:** Dokumen ini **tidak memuat nilai rahasia apa pun**. Seluruh kunci (`APP_KEY`, `DB_PASSWORD`, `GOOGLE_CLIENT_SECRET`) wajib diisi langsung pada dashboard **Render → Environment** dan tidak pernah di-commit ke Git.

---

## 1. Prasyarat Sebelum Deploy

- [ ] Repositori GitHub `Premasesar/SetorKu` branch `main` sudah terbaru dan seluruh tes otomatis lulus (`php artisan test`).
- [ ] Sudah membuat kunci aplikasi Laravel di mesin lokal (**tanpa** mengubah `.env` lokal):
  ```bash
  php artisan key:generate --show
  ```
  *(Salin seluruh string hasil output, termasuk awalan `base64:...`.)*
- [ ] Sudah membuat cluster **TiDB Cloud Starter (Serverless)** dan menyiapkan database (misalnya `setorku`), lalu mencatat `Host`, `Port` (`4000`), `Database`, `Username`, dan `Password`.
- [ ] Sudah menyiapkan project di **Google Cloud Console** dengan OAuth Consent Screen dan OAuth 2.0 Client ID tipe **Web application** (lihat bagian 3 di bawah).
- [ ] Sudah menentukan alamat Gmail asli Admin pertama untuk `SEED_ADMIN_EMAIL` (**bukan** akhiran `@banksampah.test`).

---

## 2. Daftar Environment Variable di Render

Jika deploy menggunakan **New + → Blueprint** (`render.yaml`), variabel dengan kolom **Sumber** `render.yaml` terisi otomatis dan Anda hanya perlu mengisi yang bertanda **`Isi manual (sync: false)`**. Jika menggunakan **New + → Web Service (Docker)** secara manual, isi seluruh variabel berikut di tab **Environment**.

### A. Aplikasi & Logging

| Key | Contoh / Nilai yang Diisi | Wajib | Sumber di `render.yaml` | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `APP_NAME` | `SetorKu` | Ya | Otomatis | Nama aplikasi di judul halaman & header |
| `APP_ENV` | `production` | Ya | Otomatis | **Wajib `production`**: mengaktifkan proteksi seeder, pemaksaan HTTPS, dan menonaktifkan akun demo |
| `APP_DEBUG` | `false` | Ya | Otomatis | **Wajib `false`** agar stack trace/env tidak bocor |
| `APP_LOCALE` | `id` | Ya | Otomatis | Bahasa antarmuka & pesan validasi default |
| `APP_FALLBACK_LOCALE` | `id` | Ya | Otomatis | Bahasa cadangan |
| `APP_TIMEZONE` | `Asia/Jakarta` | Ya | Otomatis | Zona waktu aplikasi (WIB) untuk waktu transaksi, jadwal hari ini, & rekap bulanan |
| `APP_KEY` | `base64:<hasil_key_generate_show>` | **Ya** | **Isi manual (`sync: false`)** | Wajib terisi; `entrypoint.sh` akan menghentikan startup bila kosong |
| `APP_URL` | `https://<nama-service>.onrender.com` | **Ya** | **Isi manual (`sync: false`)** | Wajib diawali `https://`, **tanpa** garis miring akhir (`/`) |
| `LOG_CHANNEL` | `stderr` | Ya | Otomatis | Mengalirkan log Laravel ke tab **Logs** dashboard Render |
| `LOG_LEVEL` | `warning` | Ya | Otomatis | Tingkat pencatatan log produksi |

### B. Database TiDB Cloud Starter (MySQL-Compatible + Wajib TLS)

| Key | Contoh / Nilai yang Diisi | Wajib | Sumber di `render.yaml` | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `DB_CONNECTION` | `mysql` | Ya | Otomatis | Driver PDO MySQL Laravel |
| `DB_HOST` | `gateway01.<region>.prod.aws.tidbcloud.com` | **Ya** | **Isi manual (`sync: false`)** | Host gateway dari TiDB Cloud Console |
| `DB_PORT` | `4000` | Ya | Otomatis | Port bawaan TiDB Cloud Starter |
| `DB_DATABASE` | `setorku` *(atau nama DB pilihan Anda)* | **Ya** | **Isi manual (`sync: false`)** | Pastikan skema/database sudah dibuat di TiDB Cloud |
| `DB_USERNAME` | `<prefix>.root` *(atau user khusus)* | **Ya** | **Isi manual (`sync: false`)** | Username koneksi TiDB Cloud |
| `DB_PASSWORD` | `<password_database_tidb>` | **Ya** | **Isi manual (`sync: false`)** | Password user TiDB Cloud (simpan hanya di Render Env) |
| `DB_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` | Ya | Otomatis | Bundle CA Debian yang sudah terpasang di `Dockerfile` untuk TLS wajib TiDB |
| `DB_SSL_VERIFY_SERVER_CERT` | `true` | Ya | Otomatis | Mengaktifkan verifikasi sertifikat server TiDB Cloud |

### C. Sesi, Cache, & Antrean

| Key | Contoh / Nilai yang Diisi | Wajib | Sumber di `render.yaml` | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `SESSION_DRIVER` | `database` | Ya | Otomatis | Menyimpan sesi pada tabel `sessions` (aman untuk container ephemeral Render) |
| `SESSION_SECURE_COOKIE` | `true` | Ya | Otomatis | Cookie sesi hanya dikirim melalui HTTPS |
| `SESSION_HTTP_ONLY` | `true` | Ya | Otomatis | Mencegah akses cookie sesi dari JavaScript |
| `SESSION_SAME_SITE` | `lax` | Ya | Otomatis | Diperlukan agar callback redirect Google OAuth tetap membawa cookie `state` |
| `CACHE_STORE` | `database` | Ya | Otomatis | Menyimpan cache & throttle rate-limiter pada tabel `cache` |
| `QUEUE_CONNECTION` | `database` | Ya | Otomatis | Konfigurasi antrean standar tabel `jobs` |

### D. Google OAuth 2.0 & Admin Pertama

| Key | Contoh / Nilai yang Diisi | Wajib | Sumber di `render.yaml` | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `GOOGLE_CLIENT_ID` | `<client_id>.apps.googleusercontent.com` | **Ya** | **Isi manual (`sync: false`)** | OAuth 2.0 Client ID dari Google Cloud Console |
| `GOOGLE_CLIENT_SECRET` | `<client_secret_google>` | **Ya** | **Isi manual (`sync: false`)** | OAuth 2.0 Client Secret dari Google Cloud Console |
| `GOOGLE_REDIRECT_URI` | `https://<nama-service>.onrender.com/auth/google/callback` | **Ya** | **Isi manual (`sync: false`)** | Harus **identik 100%** dengan Authorized Redirect URI di Google Cloud Console |
| `SEED_ADMIN_EMAIL` | `<email_google_admin>@gmail.com` | **Ya** | **Isi manual (`sync: false`)** | Email Google Admin pertama (dibuat tanpa password lokal, **tidak boleh** berakhiran `@banksampah.test`) |

### E. Titik Depot Bank Sampah (Optimasi Rute Penjemputan)

| Key | Contoh / Nilai yang Diisi | Wajib | Sumber di `render.yaml` | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `BANK_SAMPAH_NAME` | `Bank Sampah SetorKu Yogyakarta` | Opsional | Otomatis | Nama depot titik 0 dan kartu QR |
| `BANK_SAMPAH_LAT` | `-7.7970680` | Opsional | Otomatis | Latitude titik awal & akhir rute |
| `BANK_SAMPAH_LNG` | `110.3705290` | Opsional | Otomatis | Longitude titik awal & akhir rute |

### F. Berita Sampah Indonesia & Penarikan Online (PBI-19 & PBI-20)

| Key | Contoh / Nilai yang Diisi | Wajib | Sumber di `render.yaml` | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `BERITA_AKTIF` | `true` | Opsional | Otomatis | Mengaktifkan agregasi otomatis feed RSS berita sampah |
| `BERITA_INTERVAL_MENIT` | `15` | Opsional | Otomatis | Interval sinkronisasi saat halaman berita/dashboard diakses |
| `BERITA_INTERVAL_JAM` | `6` | Opsional | Otomatis | Interval cadangan bila `BERITA_INTERVAL_MENIT=0` |
| `MIN_ONLINE_WITHDRAWAL` | `10000` | Opsional | Otomatis | Batas minimum penarikan saldo online nasabah (Rp) |

> **Catatan `PORT`:** Render otomatis menyuntikkan environment variable `PORT` (umumnya `10000`). Tidak perlu diisi manual; `docker/entrypoint.sh` otomatis menyesuaikan `Listen` dan `<VirtualHost>` Apache ke nilai `${PORT}`.

---

## 3. Konfigurasi Redirect URI Google Cloud Console untuk URL Render

Setelah service Render dibuat dan Anda mengetahui URL publiknya (misal `https://setorku.onrender.com` — atau URL aktual yang diberikan Render, misalnya `https://setorku-xxxx.onrender.com`), buka **Google Cloud Console → APIs & Services → Credentials → OAuth 2.0 Client IDs**:

- [ ] **Authorized JavaScript origins** — tambahkan URL root Render (**HTTPS**, tanpa garis miring akhir):
  ```text
  https://<nama-service-anda>.onrender.com
  ```
- [ ] **Authorized redirect URIs** — tambahkan URL callback persis berikut:
  ```text
  https://<nama-service-anda>.onrender.com/auth/google/callback
  ```
- [ ] Pastikan nilai `APP_URL` dan `GOOGLE_REDIRECT_URI` di tab **Environment** Render cocok persis dengan URL aktual di atas (perhatikan huruf kecil, `https://`, dan tidak ada spasi/trailing slash pada `APP_URL`).
- [ ] Pada **OAuth consent screen / Audience**:
  - Jika status aplikasi masih **Testing**: tambahkan email Gmail Admin (`SEED_ADMIN_EMAIL`), Petugas, dan penguji Nasabah ke daftar **Test users**.
  - Jika akan dipakai oleh masyarakat umum/nasabah luas: ubah status publikasi ke **In production** (Publish App).
- [ ] *(Opsional jika memakai custom domain)*: Tambahkan pula pasangan `https://<domain-anda>` dan `https://<domain-anda>/auth/google/callback`, lalu perbarui `APP_URL` dan `GOOGLE_REDIRECT_URI` di Render.

---

## 4. Langkah Menjalankan Migrate dan Seeder di Produksi

### A. Mode Otomatis di Render Free Tier (Berjalan via `docker/entrypoint.sh`)

Paket **Render Free** tidak menyediakan akses shell interaktif, sehingga seluruh proses inisialisasi dijalankan **otomatis** setiap kali container start melalui [`docker/entrypoint.sh`](../docker/entrypoint.sh):

1. Memastikan `APP_KEY` terisi (gagal cepat bila kosong).
2. Menyesuaikan port Apache ke `$PORT` (default `10000`).
3. Menjalankan optimasi cache:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. Menjalankan migrasi database:
   ```bash
   php artisan migrate --force
   ```
5. Menjalankan seeder produksi idempoten:
   ```bash
   php artisan db:seed --force
   ```
   - Pada `APP_ENV=production`, `DatabaseSeeder` **hanya** membuat:
     - **1 akun Admin pertama** berdasarkan `SEED_ADMIN_EMAIL` (dengan `password = null` → hanya login via Google OAuth).
     - **5 master jenis sampah awal** (`WasteTypeSeeder` menggunakan `firstOrCreate`).
   - **Tidak** membuat akun demo `admin@banksampah.test`, petugas dummy, nasabah dummy, ataupun 12 penjemputan contoh.
   - Aman dijalankan berulang kali saat container restart/redeploy tanpa menduplikasi data.
6. Menyelaraskan kepemilikan direktori `storage` dan `bootstrap/cache` ke `www-data`, lalu menyalakan Apache (`apache2-foreground`).

**Checklist eksekusi otomatis di Render:**
- [ ] Pastikan seluruh variabel database TiDB (`DB_HOST`, `DB_PORT=4000`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt`) dan `SEED_ADMIN_EMAIL` sudah terisi **sebelum** deploy pertama dijalankan.
- [ ] Pantau tab **Logs** di dashboard Render sampai muncul log berurutan:
  - `==> [SetorKu] Menjalankan migrasi database...` (seluruh 16 migrasi berstatus `DONE` / `Nothing to migrate`)
  - `==> [SetorKu] Menjalankan database seeder...` (`Admin production disiapkan: <email>` dan `Selesai inisialisasi master data production`)
  - `==> [SetorKu] Memulai web server Apache pada port ...`
- [ ] Jika `SEED_ADMIN_EMAIL` baru diisi atau diubah setelah deploy pertama, simpan perubahan env di Render lalu klik **Manual Deploy → Deploy latest commit** (container akan start ulang dan menjalankan `db:seed --force` secara idempoten).

### B. Mode Manual (Jika Menggunakan Shell Render Berbayar / VPS / Container Lokal)

Apabila memiliki akses shell dan perlu menjalankan migrasi/seeder secara manual:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan migrate:status
```

---

## 5. Checklist Verifikasi Pasca-Deploy

- [ ] **Health Check**: Akses `https://<nama-service-anda>.onrender.com/up` → merespons HTTP `200 OK` (sama dengan `healthCheckPath: /up` di `render.yaml`).
- [ ] **Halaman Login & HTTPS**: Buka `https://<nama-service-anda>.onrender.com` → otomatis redirect ke `/login`, sertifikat HTTPS valid, CSS `setorku-theme.css` dan ikon Bootstrap termuat tanpa *Mixed Content*.
- [ ] **Login Admin via Google**: Klik **Masuk dengan Google** dengan akun `SEED_ADMIN_EMAIL` → berhasil diarahkan ke `/admin/dashboard`.
- [ ] **Proteksi Akun Demo**: Coba login manual memakai `admin@banksampah.test` / `password` → harus **ditolak** (*"Email atau password salah."*).
- [ ] **Master Data Awal**: Buka menu **Jenis & Harga Sampah** di Admin → pastikan 5 jenis sampah awal tersedia.
- [ ] **Alur Petugas & Nasabah**:
  - Tambahkan 1 akun Petugas melalui **Kelola Petugas** menggunakan email Google petugas, lalu uji login Google Petugas.
  - Uji pendaftaran mandiri Nasabah via **Daftar dengan Google** → lengkapi formulir + peta → masuk `/nasabah/dashboard` (saldo awal `Rp 0`), cek **Profil Saya** & **Ubah Profil** (peta kunci/buka titik), cek **Kartu Saya** (QR Code), cek **Berita** (`/nasabah/berita`), serta uji alur **Tarik Saldo** (`/nasabah/penarikan/ajukan`) dan pemrosesan **Berhasil / Tolak** di Admin/Petugas.
- [ ] **Log Bersih**: Cek tab **Logs** di dashboard Render → tidak ada exception fatal (`PDOException`, `MissingAppKeyException`, atau `Permission denied`).
- [ ] **Aset Hero, Peta OSM, & Geocoding**:
  - Panel hero halaman login memakai `public/images/bank-sampah.jpg` jika tersedia, atau otomatis fallback ke foto Unsplash. Jika ingin mandiri tanpa bergantung CDN Unsplash, tempatkan gambar lokal di `public/images/bank-sampah.jpg`.
  - Peta Leaflet (tile OpenStreetMap) dan fitur pencarian lokasi `/api/geocode` (Nominatim + fallback Photon) memerlukan akses internet keluar dari server produksi serta `APP_URL` produksi yang benar (dipakai otomatis oleh `GeocodeController` sebagai header `User-Agent`).
  - Jika ke depan memakai penyimpanan file publik di `storage/app/public`, jalankan `php artisan storage:link` (tidak wajib untuk fitur saat ini karena seluruh aset publik langsung berada di `public/`).
