# Inventaris Lengkap Halaman Aplikasi SetorKu

Dokumen ini memuat inventaris seluruh halaman antarmuka (UI) beserta route terkait pada aplikasi **SetorKu (Sistem Informasi Bank Sampah)** berdasarkan kode aktual di `routes/web.php`, Controller, Form Request, Service, Komponen, dan View Blade.

> **Catatan Umum Layout & Middleware:**
> - Seluruh route web melewati middleware `EnsureAccountIsActive`: jika akun sedang login lalu dinonaktifkan oleh Admin, request berikutnya otomatis mengakhiri sesi dan mengarahkan ke `/login` dengan pesan error `"Akun dinonaktifkan. Hubungi admin."`.
> - Route `GET /` (`guest`) otomatis mengalihkan (`redirect`) ke `/login`.
> - Route `GET /dashboard` (`auth`, nama route `dashboard`) mengalihkan pengguna sesuai peran ke `admin.dashboard`, `petugas.dashboard`, atau `nasabah.dashboard`.
> - Route `POST /logout` (`auth`, nama route `logout`) mengakhiri sesi dan mengalihkan ke `/login`.
> - Seluruh halaman aktif aplikasi kini menggunakan tema **Ecological Modernism** (`public/css/setorku-theme.css`) dengan tiga layout per peran: `resources/views/layouts/ui-guest.blade.php` (Publik/Tamu), `resources/views/layouts/ui-staff.blade.php` (Admin & Petugas, sidebar kiri), dan `resources/views/layouts/ui-nasabah.blade.php` (Nasabah, menu navigasi atas `.sk-topnav` + offcanvas mobile). Layout lama `resources/views/layouts/app.blade.php` tetap dipertahankan sebagai fallback tanpa dipakai view aktif mana pun. Seluruh layout terautentikasi menampilkan alert flash global `session('success')` (hijau, dapat ditutup) dan `session('error')` (merah, dapat ditutup) di atas konten halaman.

---

## 1. Peran Publik (Tamu / Belum Login — Middleware `guest`)

Peran Publik memiliki **2 halaman antarmuka (UI)** (`auth/login` dan `auth/google-complete`) serta **1 kelompok endpoint pengalihan OAuth Google** (`/auth/google` & `/auth/google/callback`) sebagai pintu masuk/daftar dengan Google. Tidak ada halaman registrasi email+password mandiri; pendaftaran mandiri menggunakan tombol/tautan **Daftar dengan Google** pada halaman Login.

### 1.1 Halaman Login

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Tampil halaman: `login` — `GET /login` (`LoginController@showLoginForm`)<br>- Submit login: *(tanpa nama)* — `POST /login` (`LoginController@login`)<br>- Redirect akar: *(tanpa nama)* — `GET /` → redirect ke `route('login')` |
| **2. Judul halaman & menu** | - `<title>`: `Login — SetorKu`<br>- Header kartu: `SetorKu` + subjudul `Sistem Informasi Bank Sampah`<br>- Menu: Tidak menggunakan sidebar (layout mandiri berlatar hijau `#198754`). |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta. Hanya kartu autentikasi terpusat (`max-width: 420px`) dan footer `© {tahun} SetorKu — Capstone Project`. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | - Tombol submit **Masuk** (`POST /login`) — Publik (`guest`)<br>- Tombol ikon mata **Tampilkan/Sembunyikan password** (`<x-password-input>`, `bi-eye` / `bi-eye-slash`) — Publik (`guest`)<br>- Tombol **Masuk dengan Google** (`GET /auth/google`, route `google.redirect`) — Publik (`guest`)<br>- Tautan teks **Daftar dengan Google** (`GET /auth/google`, route `google.redirect`) — Publik (`guest`) |
| **6. Field formulir & validasi** | - `email` (`type="email"`, wajib, `autofocus`, placeholder `contoh@banksampah.test`): aturan `required`, `email`<br>- `password` (`<x-password-input>`, `type="password"`, wajib, placeholder `Masukkan password`, `autocomplete="current-password"`): aturan `required`<br>- `remember` (`type="checkbox"`, label `Ingat saya`, opsional): dibaca dengan `$request->boolean('remember')` |
| **7. Status/badge & format kode** | Tidak menampilkan badge status atau kode entitas. Setelah login berhasil, diarahkan sesuai `role`: `admin` → `/admin/dashboard`, `petugas` → `/petugas/dashboard`, `nasabah` → `/nasabah/dashboard`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: Tidak ada.<br>- **Pesan error** (alert merah di atas form, menampilkan `$errors->first()` atau `session('error')`):<br>  - `"Email atau password salah."` (kredensial tidak cocok)<br>  - `"Akun dinonaktifkan. Hubungi admin."` (akun nonaktif saat login biasa/Google atau terputus oleh middleware `EnsureAccountIsActive`)<br>  - Pesan error validasi standar untuk `email` / `password`<br>  - Pesan error alur Google OAuth (lihat bagian 1.2)<br>- **Pesan sukses**: Menampilkan `session('success')` (alert hijau) bila ada di sesi. |

### 1.2 Alur Masuk & Daftar dengan Google (Endpoint Redirect OAuth, Tanpa View Tersendiri)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | Middleware `guest` + `throttle:20,1`:<br>- `google.redirect` — `GET /auth/google` (`GoogleAuthController@redirectToGoogle`)<br>- `google.callback` — `GET /auth/google/callback` (`GoogleAuthController@handleGoogleCallback`) |
| **2. Judul halaman & menu** | Tidak merender view Blade sendiri; mengarahkan ke halaman persetujuan Google OAuth, lalu kembali ke dashboard sesuai peran (jika email sudah terdaftar) atau ke halaman **Lengkapi Pendaftaran** (`/daftar/lengkapi`, jika email belum terdaftar). |
| **3. Data/ringkasan yang tampil** | Tidak ada (endpoint transisi OAuth; menyimpan data sementara `google_id`, `email`, `name`, `expires_at` selama 15 menit di session `google_oauth_pending_registration` untuk email baru). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada. |
| **5. Tombol/tautan aksi & peran** | Dipicu dari tombol **Masuk dengan Google** atau tautan **Daftar dengan Google** di `/login` — Publik (`guest`). |
| **6. Field formulir & validasi** | Tidak ada form HTML; pada callback memvalidasi parameter OAuth `state` (Socialite non-stateless), klaim `email_verified === true`, keberadaan `google_id` & `email` (dinormalisasi lowercase+trim), kecocokan `google_id`, serta keaktifan akun. |
| **7. Status/badge & format kode** | Tidak ada tampilan langsung. Akun lama yang cocok otomatis ditautkan `google_id`-nya dan login sesuai peran (`admin` / `petugas` / `nasabah`); akun baru diarahkan ke `google.register.form`. |
| **8. Pesan kosong, error, sukses** | Seluruh kegagalan diarahkan kembali ke `/login` dengan error pada key `email`:<br>- `"Fitur Masuk dengan Google belum dikonfigurasi pada server. Silakan masuk menggunakan email dan password."` / `"Fitur Masuk dengan Google belum dikonfigurasi pada server."`<br>- `"Tidak dapat menghubungkan ke Google saat ini. Silakan coba lagi."`<br>- `"Proses masuk dengan Google dibatalkan."` (`error=access_denied`)<br>- `"Autentikasi Google tidak dapat dilanjutkan. Silakan coba lagi."`<br>- `"Sesi autentikasi Google tidak valid atau telah kedaluwarsa. Silakan coba lagi."`<br>- `"Gagal terhubung ke layanan Google. Silakan coba lagi atau gunakan login email dan password."`<br>- `"Email akun Google belum terverifikasi oleh Google."`<br>- `"Data akun Google tidak lengkap (email atau ID Google tidak tersedia)."`<br>- `"Email ini sudah terhubung dengan akun Google yang berbeda."`<br>- `"Akun Google ini sudah terhubung dengan akun pengguna lain."`<br>- `"Akun dinonaktifkan. Hubungi admin."` |

### 1.3 Halaman Lengkapi Pendaftaran (Pendaftaran Mandiri Nasabah via Google)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | Middleware `guest` + `throttle:20,1`:<br>- Tampil form: `google.register.form` — `GET /daftar/lengkapi` (`GoogleAuthController@showCompleteRegistrationForm`)<br>- Submit pendaftaran: `google.register.complete` — `POST /daftar/lengkapi` (`GoogleAuthController@completeRegistration`, `CompleteGoogleRegistrationRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Lengkapi Pendaftaran — SetorKu`<br>- Heading: `SetorKu` + `Lengkapi Pendaftaran` + deskripsi `"Lengkapi data diri Anda untuk membuat akun Nasabah Bank Sampah."`<br>- Menu: Tidak menggunakan sidebar (layout mandiri berlatar hijau `#198754`, `max-width: 540px`). Hanya dapat diakses jika session `google_oauth_pending_registration` masih valid (≤ 15 menit). |
| **3. Data/ringkasan yang tampil** | - Email akun Google terverifikasi (`readonly` + `disabled`)<br>- **Peta Interaktif Pemilih Titik Rumah** (`<x-map-picker id="home-location-map" mode="edit">`, Leaflet 1.9.4 + OpenStreetMap, pusat awal `-7.7970680, 110.3705290` zoom 13; saat belum ada titik awal langsung berada di mode ubah titik aktif dengan bingkai hijau)<br>- Kotak info: `"Akun Anda akan didaftarkan sebagai Nasabah dengan saldo awal Rp 0."` |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Semua untuk Publik (`guest` dengan sesi pending Google valid):<br>- Tombol peta **Ubah Titik** (muncul jika ada koordinat awal dari `old()`, membuka kunci pin)<br>- Tombol peta **Gunakan Lokasi Saya** (HTML5 Geolocation browser)<br>- Tombol peta **Kembalikan Titik Semula** (muncul jika ada titik awal yang diubah)<br>- Tombol peta **Hapus Titik** (mengosongkan pin serta input latitude & longitude)<br>- Tombol submit **Selesaikan Pendaftaran** (`POST /daftar/lengkapi`)<br>- Tautan **Kembali ke halaman login** (`GET /login`) |
| **6. Field formulir & validasi** | Validasi di `CompleteGoogleRegistrationRequest` (field sensitif `role`, `email`, `google_id`, `is_active`, `balance` diabaikan dari input browser):<br>- `google_email_display` (`type="email"`, `readonly`, `disabled`, tidak dikirim; nilai dari session `$pending['email']`)<br>- `name` (`type="text"`, wajib, `maxlength="255"`, default nama dari Google): `required`, `string`, `max:255`<br>- `phone` (`type="text"`, wajib, `maxlength="30"`, placeholder `081234567890`): `required`, `string`, `max:30`, `regex:/^[0-9+\-\s()]+$/`<br>- `address` (`textarea`, wajib, `rows="3"`, `maxlength="1000"`): `required`, `string`, `max:1000`<br>- `latitude` (`type="text"`, `readonly`, opsional, diisi lewat peta 7 desimal): `nullable`, `numeric`, `between:-90,90`, `required_with:longitude`<br>- `longitude` (`type="text"`, `readonly`, opsional, diisi lewat peta 7 desimal): `nullable`, `numeric`, `between:-180,180`, `required_with:latitude` |
| **7. Status/badge & format kode** | - Akun baru otomatis ber-role `nasabah`, `is_active = true`, `balance = 0`, `password = null`, `email_verified_at = now()`.<br>- Kode nasabah otomatis mengikuti format accessor `NSB-{id 4 digit}` (mis. `NSB-0001`). |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: Status peta saat belum ada titik: `"Mode ubah titik aktif: klik peta atau geser pin."`<br>- **Pesan error**:<br>  - Banner validasi form: `"Data pendaftaran belum valid. Periksa kembali kolom di bawah ini."` + pesan per kolom Bahasa Indonesia (`"Kolom :attribute wajib diisi."`, `"Format nomor HP tidak valid."`, dll.)<br>  - Jika sesi pending tidak ada / kedaluwarsa / duplikat (redirect ke `/login`):<br>    - `"Sesi pendaftaran Google tidak ditemukan. Silakan klik Masuk dengan Google terlebih dahulu."`<br>    - `"Sesi pendaftaran Google telah kedaluwarsa (lebih dari 15 menit). Silakan ulangi Masuk dengan Google."`<br>    - `"Email ini sudah terdaftar. Silakan langsung masuk menggunakan Google."`<br>    - `"Akun Google ini sudah terdaftar. Silakan langsung masuk menggunakan Google."`<br>    - `"Email atau akun Google ini sudah terdaftar. Silakan masuk melalui halaman login."`<br>- **Pesan sukses** (setelah redirect ke `/nasabah/dashboard`): `"Pendaftaran berhasil! Selamat datang di Portal Nasabah SetorKu."` |

---

## 2. Peran Admin (Middleware `auth`, `role:admin`, Prefix `/admin`, Nama `admin.`)

Peran Admin memiliki **23 halaman antarmuka (UI)** yang tersebar di 10 menu sidebar. Tidak ada fitur hapus permanen (*hard delete*) pada seluruh modul Admin; pengelolaan siklus hidup data master menggunakan status `Aktif` / `Nonaktif`.

### 2.1 Dashboard Admin

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.dashboard` — `GET /admin/dashboard` (`DashboardController@admin`) |
| **2. Judul halaman & menu** | - `<title>`: `Dashboard Admin — SetorKu`<br>- Heading: `Dashboard Admin` + sapaan `Selamat datang, {nama}!`<br>- Menu sidebar: **Dashboard** |
| **3. Data/ringkasan yang tampil** | - **4 Kartu Statistik Utama**:<br>  1. `Nasabah Aktif` (jumlah nasabah aktif)<br>  2. `Total Saldo Seluruh Nasabah` (`Rp x,xx`)<br>  3. `Setoran Bulan Ini ({n} trx)` — total nilai `Rp x,xx` & `Total Berat: x,xxx kg`<br>  4. `Penarikan Bulan Ini ({n} trx)` — total nominal `Rp x,xx` (hanya berstatus `berhasil` berdasar `processed_at`, disertai catatan antrean `menunggu` bila ada)<br>- Banner peringatan **Penarikan Menunggu** bila masih ada pengajuan penarikan online menunggu transfer & verifikasi.<br>- **Panel Ringkasan Penjemputan per Status**: 4 kotak angka untuk `Menunggu`, `Ditolak`, `Terjadwal`, `Selesai`.<br>- Tidak ada grafik atau peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Tabel `Penjemputan Terjadwal Hari Ini ({n})`**: kolom `Kode`, `Nasabah`, `Petugas`, `Aksi`.<br>- Pencarian/filter/pagination di halaman ini: Tidak ada (daftar hari ini langsung ditampilkan). |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Buka Laporan Bulanan** (`GET /admin/laporan`)<br>- Tautan **Lihat Semua** (`GET /admin/penjemputan?status=terjadwal&date={hari_ini}`)<br>- Tombol **Detail** per baris penjemputan (`GET /admin/penjemputan/{pickupRequest}`) |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | - Badge peran: `Admin` (`badge-admin`, biru)<br>- Badge status penjemputan (`PickupStatus`): `Menunggu` (`bg-warning text-dark`), `Ditolak` (`bg-danger`), `Terjadwal` (`bg-primary`), `Selesai` (`bg-success`)<br>- Format kode: `JMP-xxxx` (mis. `JMP-0001`). |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Tidak ada penjemputan terjadwal untuk hari ini."`<br>- **Pesan error/sukses**: Mengikuti flash global layout (`session('success')` / `session('error')`). |

### 2.2 Daftar Data Nasabah (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.nasabah.index` — `GET /admin/nasabah` (`CustomerController@index`, berbagi view `customers/index.blade.php` dengan Petugas) |
| **2. Judul halaman & menu** | - `<title>`: `Data Nasabah — SetorKu` \| Heading: `Data Nasabah`<br>- Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta; menampilkan info jumlah baris paginasi. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel**: `No`, `Kode`, `Nama`, `Email`, `Alamat` (dipotong 40 karakter), `Saldo` (`Rp`, tanpa desimal), `Status`, `Aksi`.<br>- **Pencarian (`GET ?q=`)**: placeholder `"Cari nama atau alamat..."` (di backend mencari `name`, `address`, serta pola kode `NSB-xxxx`).<br>- **Filter lain**: Tidak ada.<br>- **Urutan**: `latest()` (`created_at DESC`).<br>- **Pagination**: 10 per halaman (`withQueryString()`), teks `"Menampilkan {first}–{last} dari {total} nasabah"`. |
| **5. Tombol/tautan aksi & peran** | - Tombol **Tambah Nasabah** (`GET /admin/nasabah/create`) — `admin` (juga tersedia versi `petugas`)<br>- Tombol **Cari** (`submit GET`) & **Reset** (muncul saat `q` terisi) — `admin`, `petugas`<br>- Tombol ikon mata **Detail** (`GET /admin/nasabah/{customer}`) — `admin` (juga tersedia versi `petugas`)<br>- Tombol ikon pensil **Ubah** (`GET /admin/nasabah/{customer}/edit`) — **khusus `admin`** |
| **6. Field formulir & validasi** | Form pencarian GET: input teks `q` (opsional, di-`trim`). |
| **7. Status/badge & format kode** | - Badge status nasabah: `Aktif` (`bg-success`), `Nonaktif` (`bg-secondary`)<br>- Format kode: `NSB-xxxx` (`sprintf('NSB-%04d', $id)`). |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Belum ada data nasabah."` atau `"Tidak ada nasabah yang cocok dengan pencarian "{q}"."`<br>- **Pesan sukses/error**: Flash global layout. |

### 2.3 Tambah Nasabah (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `admin.nasabah.create` — `GET /admin/nasabah/create` (`CustomerController@create`)<br>- Simpan: `admin.nasabah.store` — `POST /admin/nasabah` (`CustomerController@store`, `StoreCustomerRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Tambah Nasabah — SetorKu` \| Heading: `Tambah Nasabah`<br>- Breadcrumb: `Data Nasabah > Tambah` \| Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta (`<x-map-picker>` belum dipasang di form Admin; masih memakai dua input angka manual). Menampilkan kotak info aturan saldo. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Tersedia untuk `admin` (dan versi route `petugas`):<br>- Tombol **Simpan** (`POST /admin/nasabah`)<br>- Tombol ikon mata toggle password pada `password` & `password_confirmation` (`<x-password-input>`)<br>- Tautan **Batal** (`GET /admin/nasabah`) |
| **6. Field formulir & validasi** | Validasi di `StoreCustomerRequest` (`balance` diabaikan):<br>- `name` (`text`, wajib, `maxlength="255"`): `required`, `string`, `max:255`<br>- `address` (`textarea`, wajib, `rows="3"`, `maxlength="1000"`): `required`, `string`, `max:1000`<br>- `phone` (`text`, opsional, `maxlength="30"`, placeholder `081234567890`): `nullable`, `string`, `max:30`, `regex:/^[0-9+\-\s()]+$/`<br>- `latitude` (`text`, `inputmode="decimal"`, opsional, placeholder `-6.2000000`): `nullable`, `numeric`, `between:-90,90`, `required_with:longitude`<br>- `longitude` (`text`, `inputmode="decimal"`, opsional, placeholder `106.8166667`): `nullable`, `numeric`, `between:-180,180`, `required_with:latitude`<br>- `email` (`email`, wajib, `maxlength="255"`): `required`, `email`, `max:255`, `unique:users,email`<br>- `password` (`<x-password-input>`, wajib, `minlength="8"`, help `"Minimal 8 karakter."`): `required`, `string`, `min:8`, `confirmed`<br>- `password_confirmation` (`<x-password-input>`, wajib, `minlength="8"`) |
| **7. Status/badge & format kode** | Membuat `User` (`role = 'nasabah'`, `is_active = true`) + `Customer` (`balance = 0`, `is_active = true`, kode `NSB-xxxx`). |
| **8. Pesan kosong, error, sukses** | - **Pesan info**: `"Saldo tidak dapat diisi atau diubah dari form ini. Saldo hanya berubah melalui transaksi."`<br>- **Pesan error**: Banner `"Data gagal disimpan. Periksa kembali isian berikut."` + pesan validasi Bahasa Indonesia per kolom.<br>- **Pesan sukses** (redirect ke `admin.nasabah.show`): `"Nasabah berhasil ditambahkan beserta akun loginnya."` |

### 2.4 Detail Nasabah (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Tampil: `admin.nasabah.show` — `GET /admin/nasabah/{customer}` (`CustomerController@show`)<br>- Aksi nonaktifkan: `admin.nasabah.deactivate` — `PATCH /admin/nasabah/{customer}/nonaktifkan`<br>- Aksi aktifkan: `admin.nasabah.activate` — `PATCH /admin/nasabah/{customer}/aktifkan` |
| **2. Judul halaman & menu** | - `<title>`: `Detail Nasabah — SetorKu` \| Heading: `{Nama Nasabah}` + badge status<br>- Breadcrumb: `Data Nasabah > {Nama}` \| Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | - **Kartu Biodata**: `Kode Nasabah`, `Nama`, `Email (akun login)`, `No. HP`, `Alamat`, `Koordinat` (`lat, lng` atau teks `"Belum diisi"`), `Terdaftar` (`d-m-Y H:i`).<br>- **Kartu Statistik Saldo**: `Saldo` (`Rp x.xxx`).<br>- Tidak ada grafik atau peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | - Tombol **Cetak kartu** (`GET /admin/nasabah/{customer}/kartu`) — `admin` (juga versi `petugas`)<br>- Tombol **Ubah** (`GET /admin/nasabah/{customer}/edit`) — **khusus `admin`**<br>- Tombol **Nonaktifkan** (`PATCH .../nonaktifkan`, muncul saat aktif, dialog `confirm('Nonaktifkan nasabah ini? Data tidak akan dihapus.')`) — **khusus `admin`**<br>- Tombol **Aktifkan** (`PATCH .../aktifkan`, muncul saat nonaktif, dialog `confirm('Aktifkan kembali nasabah ini?')`) — **khusus `admin`**<br>- Tautan **Kembali ke daftar** (`GET /admin/nasabah`) — `admin`, `petugas` |
| **6. Field formulir & validasi** | Hanya form tombol aksi `PATCH` dengan `@csrf` + `@method('PATCH')` tanpa input tambahan. |
| **7. Status/badge & format kode** | - Badge status: `Aktif` (`bg-success`), `Nonaktif` (`bg-secondary`)<br>- Format kode: `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: Koordinat kosong menampilkan `"Belum diisi"`; No. HP kosong menampilkan `"-"`.<br>- **Pesan sukses**: `"Nasabah berhasil ditambahkan beserta akun loginnya."`, `"Data nasabah berhasil diperbarui."`, `"Nasabah berhasil dinonaktifkan."`, atau `"Nasabah berhasil diaktifkan kembali."` |

### 2.5 Ubah Data Nasabah (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `admin.nasabah.edit` — `GET /admin/nasabah/{customer}/edit` (`CustomerController@edit`)<br>- Update: `admin.nasabah.update` — `PUT|PATCH /admin/nasabah/{customer}` (`CustomerController@update`, `UpdateCustomerRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Ubah Nasabah — SetorKu` \| Heading: `Ubah Data Nasabah`<br>- Breadcrumb: `Data Nasabah > {Nama} > Ubah` \| Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | Form praisi data nasabah + kotak info aturan saldo. Tidak ada peta (`<x-map-picker>` belum dipasang di form Admin). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Simpan Perubahan** (`PUT /admin/nasabah/{customer}`)<br>- Tautan **Batal** (`GET /admin/nasabah/{customer}`) |
| **6. Field formulir & validasi** | Validasi di `UpdateCustomerRequest` (tanpa kolom password dan tanpa `balance`):<br>- `name` (`text`, wajib): `required`, `string`, `max:255`<br>- `address` (`textarea`, wajib): `required`, `string`, `max:1000`<br>- `phone` (`text`, opsional): `nullable`, `string`, `max:30`, `regex:/^[0-9+\-\s()]+$/`<br>- `latitude` (`text`, opsional): `nullable`, `numeric`, `between:-90,90`, `required_with:longitude`<br>- `longitude` (`text`, opsional): `nullable`, `numeric`, `between:-180,180`, `required_with:latitude`<br>- `email` (`email`, wajib): `required`, `email`, `max:255`, `unique:users,email` (mengabaikan `user_id` nasabah ini) |
| **7. Status/badge & format kode** | Tidak ada badge/kode pada form. |
| **8. Pesan kosong, error, sukses** | - **Pesan info**: `"Saldo tidak dapat diisi atau diubah dari form ini. Saldo hanya berubah melalui transaksi."`<br>- **Pesan error**: `"Data gagal disimpan. Periksa kembali isian berikut."` + pesan validasi per kolom.<br>- **Pesan sukses** (redirect ke `admin.nasabah.show`): `"Data nasabah berhasil diperbarui."` |

### 2.6 Cetak Kartu QR Nasabah (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.nasabah.card` — `GET /admin/nasabah/{customer}/kartu` (`CustomerController@card`, berbagi view `customers/card.blade.php` dengan Petugas & Nasabah) |
| **2. Judul halaman & menu** | - `<title>`: `Cetak Kartu Nasabah — SetorKu` \| Heading: `Cetak Kartu Nasabah`<br>- Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | **Kartu Anggota Nasabah** siap cetak (`max-width: 420px`): nama Bank Sampah (`config('setorku.bank_sampah.name')`), nama nasabah, kode `NSB-xxxx`, dan **QR Code** (dirender client-side dengan `qrcodejs` 168×168 px; payload QR hanya berisi string kode `NSB-xxxx` tanpa saldo/data sensitif). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Disembunyikan saat cetak (`@media print` `.no-print`):<br>- Tombol **Cetak Kartu** (`window.print()`) — `admin`, `petugas`, `nasabah`<br>- Tautan **Kembali** (`GET /admin/nasabah/{customer}`) — `admin` |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Format kode pada kartu & payload QR: `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Teks petunjuk: `"Kartu identitas nasabah siap cetak. Kode QR hanya memuat kode nasabah tanpa saldo maupun data sensitif."` dan `"Tunjukkan kartu ini kepada petugas saat setoran atau penarikan."` |

### 2.7 Daftar Kelola Petugas

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.petugas.index` — `GET /admin/petugas` (`OfficerController@index`) |
| **2. Judul halaman & menu** | - `<title>`: `Kelola Petugas — SetorKu` \| Heading: `Kelola Petugas`<br>- Menu sidebar: **Kelola Petugas** |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta (hanya menampilkan akun `role = 'petugas'`, tidak pernah mencampur `admin` atau `nasabah`). |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel**: `Kode`, `Nama`, `Email`, `No. HP`, `Status`, `Aksi`.<br>- **Pencarian (`GET ?q=`)**: placeholder `"Cari nama, email, nomor HP, atau kode petugas..."` (mencari `name`, `email`, `phone`, serta pola `PTG-xxxx`).<br>- **Filter lain**: Tidak ada.<br>- **Urutan**: `latest('id')` (`id DESC`).<br>- **Pagination**: 10 per halaman (`withQueryString()`), teks `"Menampilkan {first}–{last} dari {total} petugas"`. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Tambah Petugas** (`GET /admin/petugas/create`)<br>- Tombol **Cari** (`submit GET`) & **Reset** (saat `q` terisi)<br>- Tombol **Detail** (`GET /admin/petugas/{officer}`)<br>- Tombol **Ubah** (`GET /admin/petugas/{officer}/edit`) |
| **6. Field formulir & validasi** | Form pencarian GET: input teks `q` (opsional). |
| **7. Status/badge & format kode** | - Badge status: `Aktif` (`bg-success`), `Nonaktif` (`bg-secondary`)<br>- Format kode petugas (`User::getOfficerCodeAttribute()`): `PTG-xxxx` (mis. `PTG-0002`). |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Belum ada data petugas."` atau `"Tidak ada petugas yang cocok dengan pencarian."`<br>- **Pesan sukses/error**: Flash global layout. |

### 2.8 Tambah Akun Petugas

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `admin.petugas.create` — `GET /admin/petugas/create` (`OfficerController@create`)<br>- Simpan: `admin.petugas.store` — `POST /admin/petugas` (`OfficerController@store`, `StoreOfficerRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Tambah Petugas — SetorKu` \| Heading: `Tambah Akun Petugas`<br>- Breadcrumb: `Kelola Petugas > Tambah` \| Menu sidebar: **Kelola Petugas** |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Simpan Petugas** (`POST /admin/petugas`)<br>- Tombol ikon mata toggle password pada `password` & `password_confirmation`<br>- Tautan **Batal** (`GET /admin/petugas`) |
| **6. Field formulir & validasi** | Validasi di `StoreOfficerRequest` (`email` dinormalisasi lowercase+trim):<br>- `name` (`text`, wajib, label `Nama Petugas`): `required`, `string`, `max:255`<br>- `email` (`email`, wajib, label `Email akun Google petugas`, placeholder `nama.petugas@gmail.com`): `required`, `email`, `max:255`, `unique:users,email`<br>- `phone` (`text`, opsional, placeholder `081234567890`): `nullable`, `string`, `max:30`, `regex:/^[0-9+\-\s()]+$/`<br>- `password` (`<x-password-input>`, opsional, label `Password Awal (opsional)`): `nullable`, `string`, `min:8`, `confirmed`<br>- `password_confirmation` (`<x-password-input>`, opsional, label `Konfirmasi Password (opsional)`) |
| **7. Status/badge & format kode** | Membuat `User` dengan `role = 'petugas'`, `is_active = true`, kode `PTG-xxxx`. Password boleh kosong bila petugas hanya login memakai Google. |
| **8. Pesan kosong, error, sukses** | - **Pesan petunjuk**: `"Isi email akun Google petugas agar dapat langsung masuk melalui tombol Masuk dengan Google."` dan `"Opsional, minimal 8 karakter jika diisi. Kosongkan bila petugas hanya login dengan Google."`<br>- **Pesan error**: `"Data gagal disimpan. Periksa kembali isian berikut."` + pesan validasi Bahasa Indonesia per kolom.<br>- **Pesan sukses** (redirect ke `admin.petugas.show`): `"Akun petugas berhasil ditambahkan."` |

### 2.9 Detail Petugas & Reset Password

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Tampil: `admin.petugas.show` — `GET /admin/petugas/{officer}` (`OfficerController@show`)<br>- Reset password: `admin.petugas.reset-password` — `PATCH /admin/petugas/{officer}/reset-password` (`ResetOfficerPasswordRequest`)<br>- Nonaktifkan: `admin.petugas.deactivate` — `PATCH /admin/petugas/{officer}/nonaktifkan`<br>- Aktifkan: `admin.petugas.activate` — `PATCH /admin/petugas/{officer}/aktifkan` |
| **2. Judul halaman & menu** | - `<title>`: `Detail Petugas — SetorKu` \| Heading: `{Nama Petugas}` + badge status<br>- Breadcrumb: `Kelola Petugas > {Nama}` \| Menu sidebar: **Kelola Petugas** |
| **3. Data/ringkasan yang tampil** | - **Kartu Informasi Akun Petugas**: `Kode` (`PTG-xxxx`), `Nama`, `Email`, `No. HP` (atau `"-"`), `Peran` (`Petugas`), `Terdaftar` (`d-m-Y H:i`).<br>- **Kartu Form Reset Password Petugas** di kolom kanan. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin` (target wajib akun ber-role `petugas`, selain itu `403`):<br>- Tombol **Ubah Data** (`GET /admin/petugas/{officer}/edit`)<br>- Tombol **Nonaktifkan** (`PATCH .../nonaktifkan`, muncul saat aktif, `confirm('Nonaktifkan akun petugas ini? Sesi aktif petugas akan di-logout otomatis.')`)<br>- Tombol **Aktifkan** (`PATCH .../aktifkan`, muncul saat nonaktif, `confirm('Aktifkan kembali akun petugas ini?')`)<br>- Tombol **Reset Password** (`PATCH .../reset-password`) + tombol ikon mata toggle password<br>- Tautan **Kembali ke daftar petugas** (`GET /admin/petugas`) |
| **6. Field formulir & validasi** | Form Reset Password (`ResetOfficerPasswordRequest`):<br>- `password` (`<x-password-input>`, wajib, label `Password Baru`, `minlength="8"`, help `"Minimal 8 karakter."`): `required`, `string`, `min:8`, `confirmed`<br>- `password_confirmation` (`<x-password-input>`, wajib, label `Konfirmasi Password Baru`, `minlength="8"`) |
| **7. Status/badge & format kode** | - Badge status: `Aktif` (`bg-success`), `Nonaktif` (`bg-secondary`)<br>- Badge peran: `Petugas` (`badge-petugas`, kuning)<br>- Format kode: `PTG-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan error**: Pesan validasi inline pada `password` (`"Kolom password wajib diisi."`, `"Kolom password minimal 8 karakter."`, `"Konfirmasi password tidak cocok."`).<br>- **Pesan sukses**: `"Akun petugas berhasil ditambahkan."`, `"Data petugas berhasil diperbarui."`, `"Password petugas berhasil direset."`, `"Akun petugas berhasil dinonaktifkan."`, atau `"Akun petugas berhasil diaktifkan kembali."` |

### 2.10 Ubah Data Petugas

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `admin.petugas.edit` — `GET /admin/petugas/{officer}/edit` (`OfficerController@edit`)<br>- Update: `admin.petugas.update` — `PUT|PATCH /admin/petugas/{officer}` (`OfficerController@update`, `UpdateOfficerRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Ubah Petugas — SetorKu` \| Heading: `Ubah Data Petugas`<br>- Breadcrumb: `Kelola Petugas > {Nama} > Ubah` \| Menu sidebar: **Kelola Petugas** |
| **3. Data/ringkasan yang tampil** | Form praisi profil petugas (tanpa kolom password). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Simpan Perubahan** (`PUT /admin/petugas/{officer}`)<br>- Tautan **Batal** (`GET /admin/petugas/{officer}`) |
| **6. Field formulir & validasi** | Validasi di `UpdateOfficerRequest`:<br>- `name` (`text`, wajib): `required`, `string`, `max:255`<br>- `email` (`email`, wajib, dinormalisasi lowercase+trim): `required`, `email`, `max:255`, `unique:users,email` (mengabaikan `officer->id`)<br>- `phone` (`text`, opsional): `nullable`, `string`, `max:30`, `regex:/^[0-9+\-\s()]+$/` |
| **7. Status/badge & format kode** | Tidak ada badge/kode pada form. |
| **8. Pesan kosong, error, sukses** | - **Pesan error**: `"Data gagal disimpan. Periksa kembali isian berikut."` + pesan validasi per kolom.<br>- **Pesan sukses** (redirect ke `admin.petugas.show`): `"Data petugas berhasil diperbarui."` |

### 2.11 Daftar Jenis & Harga Sampah (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Tampil: `admin.jenis-sampah.index` — `GET /admin/jenis-sampah` (`WasteTypeController@index`, berbagi view `waste-types/index.blade.php` dengan Petugas)<br>- Nonaktifkan: `admin.jenis-sampah.deactivate` — `PATCH /admin/jenis-sampah/{wasteType}/nonaktifkan`<br>- Aktifkan: `admin.jenis-sampah.activate` — `PATCH /admin/jenis-sampah/{wasteType}/aktifkan` |
| **2. Judul halaman & menu** | - `<title>`: `Jenis & Harga Sampah — SetorKu` \| Heading: `Jenis & Harga Sampah`<br>- Menu sidebar: **Jenis & Harga Sampah** |
| **3. Data/ringkasan yang tampil** | Menampilkan seluruh jenis sampah (baik `Aktif` maupun `Nonaktif` untuk Admin). Tidak ada kartu statistik, grafik, atau peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel**: `No`, `Nama Jenis Sampah`, `Satuan`, `Harga per Satuan` (`Rp x,xx`), `Status`, `Aksi` (kolom `Aksi` hanya dirender untuk Admin).<br>- **Pencarian (`GET ?q=`)**: placeholder `"Cari nama jenis sampah..."` (mencari kolom `name`).<br>- **Filter lain**: Tidak ada.<br>- **Urutan**: `orderBy('name')` (alfabetis A–Z).<br>- **Pagination**: 10 per halaman (`withQueryString()`), teks `"Menampilkan {first}–{last} dari {total} jenis sampah"`. |
| **5. Tombol/tautan aksi & peran** | - Tombol **Cari** & **Reset** — `admin`, `petugas`<br>- Tombol **Tambah Jenis Sampah** (`GET /admin/jenis-sampah/create`) — **khusus `admin`**<br>- Tombol **Ubah** (`GET /admin/jenis-sampah/{wasteType}/edit`) — **khusus `admin`**<br>- Tombol **Nonaktifkan** (`PATCH .../nonaktifkan`, muncul saat aktif, `confirm('Nonaktifkan jenis sampah ini?')`) — **khusus `admin`**<br>- Tombol **Aktifkan** (`PATCH .../aktifkan`, muncul saat nonaktif, `confirm('Aktifkan kembali jenis sampah ini?')`) — **khusus `admin`** |
| **6. Field formulir & validasi** | Form pencarian GET `q` + form inline `PATCH` aktivasi/deaktivasi. |
| **7. Status/badge & format kode** | - Badge status: `Aktif` (`bg-success`), `Nonaktif` (`bg-secondary`)<br>- Jenis sampah tidak memakai kode berprefiks. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Belum ada data jenis sampah."`<br>- **Pesan sukses**: `"Jenis sampah berhasil ditambahkan."`, `"Jenis sampah berhasil diperbarui."`, `"Jenis sampah berhasil dinonaktifkan."`, atau `"Jenis sampah berhasil diaktifkan kembali."` |

### 2.12 Tambah Jenis Sampah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `admin.jenis-sampah.create` — `GET /admin/jenis-sampah/create` (`WasteTypeController@create`)<br>- Simpan: `admin.jenis-sampah.store` — `POST /admin/jenis-sampah` (`WasteTypeController@store`, `StoreWasteTypeRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Tambah Jenis Sampah — SetorKu` \| Heading: `Tambah Jenis Sampah`<br>- Breadcrumb: `Jenis & Harga Sampah > Tambah` \| Menu sidebar: **Jenis & Harga Sampah** |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Simpan** (`POST /admin/jenis-sampah`)<br>- Tautan **Batal** (`GET /admin/jenis-sampah`) |
| **6. Field formulir & validasi** | Validasi di `StoreWasteTypeRequest` (jika `unit` dikosongkan otomatis diisi `'kg'` di `prepareForValidation`):<br>- `name` (`text`, wajib, `maxlength="255"`): `required`, `string`, `max:255`, `unique:waste_types,name`<br>- `unit` (`text`, default `kg`, `maxlength="20"`, placeholder `kg`): `required`, `string`, `max:20`<br>- `price_per_unit` (`number`, wajib, `step="0.01"`, `min="0.01"`, label `Harga per Satuan (Rp)`): `required`, `numeric`, `gt:0`, `max:9999999999.99` |
| **7. Status/badge & format kode** | Jenis sampah baru otomatis `is_active = true`. |
| **8. Pesan kosong, error, sukses** | - **Pesan error**: `"Data gagal disimpan. Periksa kembali isian berikut."` + pesan validasi (`"nama jenis sampah sudah terdaftar."`, `"Kolom harga per satuan harus lebih besar dari 0."`, dll.)<br>- **Pesan sukses** (redirect ke `admin.jenis-sampah.index`): `"Jenis sampah berhasil ditambahkan."` |

### 2.13 Detail Jenis Sampah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.jenis-sampah.show` — `GET /admin/jenis-sampah/{wasteType}` (`WasteTypeController@show`) |
| **2. Judul halaman & menu** | - `<title>`: `Detail Jenis Sampah — SetorKu` \| Heading: `{Nama Jenis Sampah}`<br>- Breadcrumb: `Jenis & Harga Sampah > {Nama}` \| Menu sidebar: **Jenis & Harga Sampah** *(Catatan: route dan view tersedia, namun tabel daftar `index` tidak menampilkan tombol ke halaman ini).* |
| **3. Data/ringkasan yang tampil** | Kartu detail: `Satuan`, `Harga per Satuan` (`Rp x,xx`), dan `Status`. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`: tautan **Kembali ke daftar** (`GET /admin/jenis-sampah`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Badge status: `Aktif` (`bg-success`), `Nonaktif` (`bg-secondary`). |
| **8. Pesan kosong, error, sukses** | Mengikuti flash global layout. |

### 2.14 Ubah Jenis Sampah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `admin.jenis-sampah.edit` — `GET /admin/jenis-sampah/{wasteType}/edit` (`WasteTypeController@edit`)<br>- Update: `admin.jenis-sampah.update` — `PUT|PATCH /admin/jenis-sampah/{wasteType}` (`WasteTypeController@update`, `UpdateWasteTypeRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Ubah Jenis Sampah — SetorKu` \| Heading: `Ubah Jenis Sampah`<br>- Breadcrumb: `Jenis & Harga Sampah > Ubah` \| Menu sidebar: **Jenis & Harga Sampah** |
| **3. Data/ringkasan yang tampil** | Form praisi data jenis sampah (perubahan harga hanya berlaku untuk transaksi berikutnya karena transaksi lama menyimpan snapshot harga). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Simpan Perubahan** (`PUT /admin/jenis-sampah/{wasteType}`)<br>- Tautan **Batal** (`GET /admin/jenis-sampah`) |
| **6. Field formulir & validasi** | Validasi di `UpdateWasteTypeRequest`: sama dengan Tambah Jenis Sampah (`name` unik dengan `ignore($wasteType->id)`, `unit`, `price_per_unit > 0`). |
| **7. Status/badge & format kode** | Tidak ada badge/kode pada form. |
| **8. Pesan kosong, error, sukses** | - **Pesan error**: `"Data gagal disimpan. Periksa kembali isian berikut."` + pesan validasi per kolom.<br>- **Pesan sukses** (redirect ke `admin.jenis-sampah.index`): `"Jenis sampah berhasil diperbarui."` |

### 2.15 Riwayat Setoran (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.setoran.index` — `GET /admin/setoran` (`DepositController@index`, berbagi view `deposits/index.blade.php` dengan Petugas; Admin baca-saja tanpa tombol catat setoran) |
| **2. Judul halaman & menu** | - `<title>`: `Riwayat Setoran — SetorKu` \| Heading: `Riwayat Setoran`<br>- Menu sidebar: **Riwayat Setoran** |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta; daftar seluruh transaksi setoran dengan harga snapshot. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel**: `Kode`, `Waktu` (`d-m-Y H:i`), `Nasabah` (nama + kode `NSB-xxxx`), `Jenis Sampah`, `Berat` (`x,xxx {unit}`), `Harga Snapshot` (`Rp x,xx`), `Total Nilai` (`Rp x,xx` hijau), `Petugas`, `Aksi`.<br>- **Pencarian (`GET ?q=`)**: placeholder `"Cari nama/kode nasabah, kode setoran, atau jenis sampah..."` (mencari nama nasabah, kode `NSB-xxxx`, nama jenis sampah, serta kode `STR-xxxx`).<br>- **Filter lain**: Tidak ada.<br>- **Urutan**: `latest('id')` (`id DESC`).<br>- **Pagination**: 10 per halaman (`withQueryString()`), teks `"Menampilkan {first}–{last} dari {total} setoran"`. |
| **5. Tombol/tautan aksi & peran** | - Tombol **Cari** & **Reset** — `admin`, `petugas`<br>- Tombol **Bukti** (`GET /admin/setoran/{deposit}`) — `admin` (versi `petugas` ke `/petugas/setoran/{deposit}`)<br>- *(Tombol **Catat Setoran Baru** disembunyikan untuk `admin`, hanya muncul untuk `petugas`).* |
| **6. Field formulir & validasi** | Form pencarian GET `q` (opsional). |
| **7. Status/badge & format kode** | - Badge asal penjemputan (opsional): `Dari penjemputan JMP-xxxx` (`bg-info text-dark`) jika `pickup_request_id` terisi<br>- Format kode: `STR-xxxx` (setoran), `NSB-xxxx` (nasabah), `JMP-xxxx` (penjemputan). |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Belum ada riwayat setoran."`<br>- **Pesan sukses/error**: Flash global layout. |

### 2.16 Bukti Setoran (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.setoran.show` — `GET /admin/setoran/{deposit}` (`DepositController@show`, berbagi view `deposits/show.blade.php` dengan Petugas) |
| **2. Judul halaman & menu** | - `<title>`: `Bukti Setoran — SetorKu` \| Header kartu: `Bukti Setoran Sampah — SetorKu`<br>- Breadcrumb: `Riwayat Setoran > Bukti STR-xxxx` \| Menu sidebar: **Riwayat Setoran** |
| **3. Data/ringkasan yang tampil** | Kartu struk/bukti siap cetak (`max-width: 680px`): `Kode Transaksi`, `Waktu Transaksi` (`d-m-Y H:i:s`), `Nasabah` (`Nama (NSB-xxxx)`), `Petugas Pencatat`, `Jenis Sampah`, `Berat`, `Harga Satuan (Snapshot)`, `Total Nilai Setoran`. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Disembunyikan saat cetak (`d-print-none`):<br>- Tautan **Riwayat Setoran** (`GET /admin/setoran`) — `admin` (versi `petugas` ke `/petugas/setoran`)<br>- Tombol **Cetak Bukti** (`window.print()`) — `admin`, `petugas`<br>- *(Tombol **Catat Setoran Baru** hanya muncul untuk `petugas`).* |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | - Badge opsional: `Dari penjemputan JMP-xxxx` (`bg-info text-dark`)<br>- Format kode: `STR-xxxx`, `NSB-xxxx`, `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | Flash global layout. |

### 2.17 Riwayat Penarikan Saldo (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Daftar: `admin.penarikan.index` — `GET /admin/penarikan` (`WithdrawalController@index`, berbagi view `withdrawals/index.blade.php` dengan Petugas)<br>- Proses Berhasil (dari detail): `admin.penarikan.approve` — `PATCH /admin/penarikan/{withdrawal}/berhasil` (`ApproveWithdrawalRequest`)<br>- Tolak Pengajuan (dari detail): `admin.penarikan.reject` — `PATCH /admin/penarikan/{withdrawal}/tolak` (`RejectWithdrawalRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Riwayat Penarikan — SetorKu` \| Heading: `Riwayat Penarikan Saldo`<br>- Menu sidebar: **Riwayat Penarikan** (disertai lencana jumlah antrean `menunggu` bila > 0) |
| **3. Data/ringkasan yang tampil** | Banner peringatan antrean penarikan online `Menunggu` beserta tombol cepat filter `Menunggu`. Tanpa grafik atau peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel**: `Kode`, `Waktu` (`d-m-Y H:i`), `Nasabah` (nama + `NSB-xxxx`), `Metode`, `Tujuan / Rekening` (selalu **tersamar** di daftar), `Status`, `Nominal Penarikan` (`Rp x,xx` merah), `Petugas` (nama + pill peran pemroses), `Aksi`.<br>- **Pencarian (`GET ?q=`)**: placeholder `"Cari nama/kode nasabah atau kode penarikan..."` (mencari nama nasabah, kode `NSB-xxxx`, `TRK-xxxx`, `provider_name`, `transfer_reference`).<br>- **Filter**: dropdown `status` (`Semua Status`, `Menunggu`, `Berhasil`, `Ditolak`).<br>- **Urutan**: `latest('id')` (`id DESC`).<br>- **Pagination**: 10 per halaman (`withQueryString()`), teks `"Menampilkan {first}–{last} dari {total} penarikan"`. |
| **5. Tombol/tautan aksi & peran** | - Tombol **Cari** & **Reset** — `admin`, `petugas`<br>- Tombol **Detail & Proses** (untuk `menunggu`) atau **Bukti** (`GET /admin/penarikan/{withdrawal}`) — `admin` (versi `petugas` ke `/petugas/penarikan/{withdrawal}`)<br>- *(Tombol **Catat Penarikan Baru** hanya muncul untuk `petugas`).* |
| **6. Field formulir & validasi** | Form pencarian GET `q` (opsional) & `status` (enum status penarikan). |
| **7. Status/badge & format kode** | Pill `<x-status-pill>` `Menunggu` / `Berhasil` / `Ditolak` dan pill peran pemroses (`Admin` / `Petugas`); format kode `TRK-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Belum ada riwayat penarikan saldo."`<br>- **Pesan sukses/error**: Flash global layout. |

### 2.18 Bukti & Proses Penarikan Saldo (Admin)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Detail: `admin.penarikan.show` — `GET /admin/penarikan/{withdrawal}` (`WithdrawalController@show`, berbagi view `withdrawals/show.blade.php` dengan Petugas)<br>- Tandai Berhasil: `admin.penarikan.approve` — `PATCH /admin/penarikan/{withdrawal}/berhasil`<br>- Tolak & Kembalikan Saldo: `admin.penarikan.reject` — `PATCH /admin/penarikan/{withdrawal}/tolak` |
| **2. Judul halaman & menu** | - `<title>`: `Bukti Penarikan Saldo — SetorKu` \| Header kartu: `Bukti Penarikan Saldo — SetorKu`<br>- Breadcrumb: `Riwayat Penarikan > Bukti TRK-xxxx` \| Menu sidebar: **Riwayat Penarikan** |
| **3. Data/ringkasan yang tampil** | - Kartu bukti siap cetak (`max-width: 680px`): `Kode Transaksi`, `Waktu Transaksi` (`d-m-Y H:i:s`), `Nasabah`, `Metode Penarikan`, `Status`, serta detail tambahan sesuai metode: **Tunai** (`Petugas Pencatat` + peran, `Waktu Diproses`); **Online Bank/E-Wallet** (`Penyedia`, `Nomor Rekening / HP` tampil **utuh hanya saat status `Menunggu`**, tersamar pascaproses, `Nama Penerima`, `Diajukan Oleh`, `Diproses Oleh` + pill peran, `Waktu Diproses`, `Nomor Referensi Transfer` / `Alasan Penolakan`), `Nominal Penarikan`, dan `Saldo Akhir Nasabah`.<br>- Jika online & `Menunggu`: kartu **Proses Pengajuan Penarikan Online** dengan peringatan pencocokan nama penerima. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Disembunyikan saat cetak (`d-print-none`):<br>- Tautan **Riwayat Penarikan** (`GET /admin/penarikan`) & tombol **Cetak Bukti** (`window.print()`) — `admin`, `petugas`<br>- Saat online `Menunggu`: tombol **Tandai Berhasil** & **Tolak Pengajuan** — `admin` & `petugas` aktif (dengan `lockForUpdate` agar tidak bisa diproses ganda)<br>- *(Tombol **Catat Penarikan Baru** hanya muncul untuk `petugas`).* |
| **6. Field formulir & validasi** | Saat online `Menunggu`:<br>1. `ApproveWithdrawalRequest`: `transfer_reference` (`required`, `string`, `max:120`)<br>2. `RejectWithdrawalRequest`: `rejection_reason` (`required`, `string`, `max:1000`) |
| **7. Status/badge & format kode** | Pill status (`Menunggu`/`Berhasil`/`Ditolak`), pill peran pemroses (`Admin`/`Petugas`), kode `TRK-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Flash sukses: `"Pengajuan penarikan saldo berhasil ditandai berhasil."` atau `"Pengajuan penarikan saldo ditolak dan saldo nasabah telah dikembalikan."` |

### 2.19 Daftar Kelola Penjemputan Sampah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.penjemputan.index` — `GET /admin/penjemputan` (`AdminPickupController@index`) |
| **2. Judul halaman & menu** | - `<title>`: `Kelola Penjemputan Sampah — SetorKu` \| Heading: `Kelola Penjemputan Sampah`<br>- Menu sidebar: **Penjemputan Sampah** |
| **3. Data/ringkasan yang tampil** | Tidak ada kartu statistik, grafik, atau peta di halaman daftar. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel**: `Kode`, `Nasabah` (nama + `NSB-xxxx`), `Tgl Pengajuan` (`d-m-Y`), `Tgl Jadwal` (`d-m-Y` atau `"-"`), `Petugas` (nama atau `"-"`), `Status`, `Aksi`.<br>- **Pencarian (`GET ?q=`)**: placeholder `"Cari kode JMP atau nama nasabah..."` (mencari nama nasabah dan pola `JMP-xxxx`).<br>- **Filter**: dropdown `status` (`Semua Status`, `Menunggu`, `Ditolak`, `Terjadwal`, `Selesai`) + input tanggal `date` (mencocokkan `requested_date` ATAU `scheduled_date`).<br>- **Urutan**: `latest('id')` (`id DESC`).<br>- **Pagination**: 10 per halaman (`withQueryString()`), teks `"Menampilkan {first}–{last} dari {total} penjemputan"`. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tombol **Filter** (`submit GET`) & **Reset** (muncul jika salah satu filter terisi)<br>- Tombol **Detail & Kelola** (`GET /admin/penjemputan/{pickupRequest}`) |
| **6. Field formulir & validasi** | Form filter GET: `q` (`text`), `status` (`select`), `date` (`date`). Nilai `status` di luar enum otomatis diabaikan. |
| **7. Status/badge & format kode** | - Badge status penjemputan: `Menunggu` (`bg-warning text-dark`), `Ditolak` (`bg-danger`), `Terjadwal` (`bg-primary`), `Selesai` (`bg-success`)<br>- Format kode: `JMP-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Tidak ada data penjemputan yang ditemukan."`<br>- **Pesan sukses/error**: Flash global layout. |

### 2.20 Detail & Kelola Penjemputan Sampah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Tampil: `admin.penjemputan.show` — `GET /admin/penjemputan/{pickupRequest}` (`AdminPickupController@show`)<br>- Jadwalkan (dari `menunggu`): `admin.penjemputan.schedule` — `PATCH /admin/penjemputan/{pickupRequest}/jadwalkan` (`SchedulePickupRequest`)<br>- Tolak (dari `menunggu`): `admin.penjemputan.reject` — `PATCH /admin/penjemputan/{pickupRequest}/tolak` (`RejectPickupRequest`)<br>- Ubah jadwal (saat `terjadwal`): `admin.penjemputan.reschedule` — `PATCH /admin/penjemputan/{pickupRequest}/ubah-jadwal` (`SchedulePickupRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Detail Penjemputan JMP-xxxx — SetorKu` \| Heading: `Penjemputan JMP-xxxx` + badge status<br>- Breadcrumb: `Kelola Penjemputan > JMP-xxxx` \| Menu sidebar: **Penjemputan Sampah** |
| **3. Data/ringkasan yang tampil** | - **Kartu Informasi Pengajuan & Jadwal**: `Kode`, `Nasabah` (`Nama (NSB-xxxx)` + No. HP), `Tgl Pengajuan`, `Tgl Dijadwalkan`, `Petugas Penjemput`, `Dijadwalkan Oleh` (`nama (d-m-Y H:i)`), `Waktu Selesai`, `Alamat`, `Koordinat`, `Catatan Nasabah`.<br>- **Peta Lokasi Baca-Saja** (`#admin-pickup-map`, Leaflet 1.9.4 + OSM tinggi 280 px, zoom 16 dengan 1 marker titik penjemputan).<br>- Jika status `ditolak`, tampil kotak merah `Alasan Penolakan: ...`. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Jika sudah ada hasil setoran (`$pickupRequest->deposits`), tampil tabel **`Daftar Bukti Setoran Hasil Penjemputan`** dengan kolom: `Kode Setoran`, `Jenis Sampah`, `Berat`, `Harga Snapshot`, `Total Nilai`, `Bukti` (tanpa pencarian/filter/pagination). |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Saat status `menunggu`: tombol **Simpan Jadwal** (`PATCH .../jadwalkan`) dan tombol **Tolak Pengajuan** (`PATCH .../tolak`)<br>- Saat status `terjadwal`: tombol **Perbarui Jadwal** (`PATCH .../ubah-jadwal`)<br>- Saat ada setoran hasil jemput: tombol **Bukti** (`GET /admin/setoran/{deposit}`)<br>- Tautan **Kembali ke daftar penjemputan** (`GET /admin/penjemputan`) |
| **6. Field formulir & validasi** | 1. **Form Jadwalkan / Ubah Jadwal** (`SchedulePickupRequest` + `PickupService`):<br>   - `scheduled_date` (`date`, wajib, `min="{hari_ini}"`): `required`, `date`, `after_or_equal:today`<br>   - `officer_id` (`select`, wajib, daftar petugas aktif `PTG-xxxx — Nama`): `required`, `integer` + validasi service harus petugas aktif (`"Petugas tidak valid atau sedang nonaktif."`)<br>2. **Form Tolak Pengajuan** (`RejectPickupRequest`):<br>   - `rejection_reason` (`textarea`, wajib, `rows="3"`, `maxlength="1000"`): `required`, `string`, `max:1000` (tidak boleh hanya spasi) |
| **7. Status/badge & format kode** | - Badge status: `Menunggu` (`bg-warning text-dark`), `Ditolak` (`bg-danger`), `Terjadwal` (`bg-primary`), `Selesai` (`bg-success`)<br>- Format kode: `JMP-xxxx`, `NSB-xxxx`, `PTG-xxxx`, `STR-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Catatan UI** (saat `terjadwal`): `"Catatan: Penyelesaian penjemputan hanya dapat dilakukan oleh Petugas di lapangan saat mencatat hasil timbangan."`<br>- **Pesan error**: Daftar bullet `$errors->all()` (mis. `"Tanggal jadwal penjemputan tidak boleh sebelum hari ini."`, `"Petugas tidak valid atau sedang nonaktif."`, `"Penjemputan berstatus '...' tidak dapat ditolak..."`).<br>- **Pesan sukses**: `"Penjemputan berhasil dijadwalkan."`, `"Pengajuan penjemputan telah ditolak."`, atau `"Jadwal penjemputan berhasil diperbarui."` |

### 2.21 Optimasi Rute Penjemputan

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Tampil & hitung rute: `admin.rute.index` — `GET /admin/rute-penjemputan` (`AdminRouteController@index`)<br>- Simpan urutan rute: `admin.rute.save` — `POST /admin/rute-penjemputan/simpan` (`AdminRouteController@save`) |
| **2. Judul halaman & menu** | - `<title>`: `Rute Penjemputan — SetorKu` \| Heading: `Optimasi Rute Penjemputan`<br>- Menu sidebar: **Rute Penjemputan** |
| **3. Data/ringkasan yang tampil** | Muncul setelah memilih tanggal & petugas (`valid_count >= 2`):<br>- **4 Kartu Metrik Jarak**:<br>  1. `Urutan Awal (Waktu Masuk)` (`x,xx km`)<br>  2. `Hasil Nearest Neighbor` (`x,xx km`)<br>  3. `Hasil Nearest Neighbor + 2-Opt` (`x,xx km`)<br>  4. `Penghematan vs Urutan Awal` (`x,xx%` + `Hemat x,xx km`)<br>- **Peta Rute Tertutup Interaktif** (`#admin-route-map`, Leaflet 1.9.4 + OSM, tinggi 400 px): marker biru `BS` untuk titik depot Bank Sampah (`0`), marker bulat hijau bernomor `1..N` dengan popup, dan polyline hijau rute tertutup (Depot → 1..N → Depot). |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Filter (`GET`)**: `date` (`Tanggal Jadwal Jemput`, default hari ini) dan `officer_id` (`Petugas Aktif`).<br>- **Tabel 1 (kondisional)**: `Titik Dikecualikan dari Perhitungan ({n})` — kolom `Kode`, `Nasabah`, `Koordinat Mentah`, `Alasan Dikecualikan` (untuk titik koordinat null/di luar rentang).<br>- **Tabel 2 (saat `valid_count >= 2`)**: `Tabel Urutan Rute Penjemputan` — kolom `No.`, `Kode JMP`, `Nasabah`, `Alamat`, `Jarak dari Titik Sebelumnya (km)`, `Jarak Kumulatif (km)` (diawali baris `0 DEPOT` keberangkatan dan ditutup baris `0 DEPOT` kepulangan). Tidak memakai pagination. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`:<br>- Tautan **Daftar Penjemputan** (`GET /admin/penjemputan`)<br>- Tombol **Hitung rute** (`GET /admin/rute-penjemputan?date=...&officer_id=...`)<br>- Tombol **Simpan urutan rute** / **Simpan urutan rute (1 titik)** (`POST /admin/rute-penjemputan/simpan`)<br>- Tautan kode **`JMP-xxxx`** di tabel menuju detail penjemputan (`GET /admin/penjemputan/{id}`) |
| **6. Field formulir & validasi** | 1. Form hitung (`GET`): `date` (`date`, wajib), `officer_id` (`select`, wajib).<br>2. Form simpan (`POST`): hidden `date` (`required`, `date_format:Y-m-d`) dan `officer_id` (`required`, `integer`, harus petugas aktif). |
| **7. Status/badge & format kode** | - Badge urutan: `0` (`bg-primary`, `DEPOT`) dan `1..N` (`bg-success`)<br>- Format kode: `DEPOT`, `JMP-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Catatan metodologi (selalu tampil)**: `"Catatan Metodologi: Perhitungan menggunakan jarak garis lurus (Haversine), bukan jarak jalan sebenarnya, dan algoritma heuristik Nearest Neighbor + 2-Opt tidak menjamin optimum global."`<br>- **Pesan kurang dari 2 titik**: `"Optimasi tidak diperlukan: Jumlah titik penjemputan terjadwal dengan koordinat valid pada tanggal {date} untuk petugas {nama} kurang dari 2 (ditemukan {0|1} titik valid)."`<br>- **Pesan error**: `"Tanggal jadwal wajib dipilih."`, `"Format tanggal tidak valid."`, `"Petugas wajib dipilih."`, `"Petugas tidak valid atau sedang nonaktif."`<br>- **Pesan sukses**: `"Urutan rute penjemputan berhasil disimpan ({n} titik diurutkan)."` |

### 2.22 Laporan Rekap Bulanan

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.laporan.index` — `GET /admin/laporan` (`ReportController@index`) |
| **2. Judul halaman & menu** | - `<title>`: `Laporan Rekap Bulanan — SetorKu` \| Heading: `Laporan Rekap Bulanan`<br>- Menu sidebar: **Laporan Bulanan** |
| **3. Data/ringkasan yang tampil** | Rekapitulasi bulanan dalam 3 tabel berbaris total (tanpa kartu terpisah, grafik, atau peta; belum ada tombol ekspor PDF/Excel). |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Filter (`GET`)**: `month` (Januari–Desember, default bulan berjalan) dan `year` (`2020`–`2100`, default tahun berjalan).<br>- **Tabel 1 — `1. Rekap Setoran per Jenis Sampah ({Bulan} {Tahun})`**: kolom `Jenis Sampah`, `Satuan`, `Jumlah Transaksi`, `Total Berat`, `Total Nilai (Rp)` + baris footer `Total` (menampilkan semua jenis sampah termasuk yang 0 transaksi).<br>- **Tabel 2 — `2. Rekap Penarikan Saldo ({Bulan} {Tahun})`**: baris `Jumlah Transaksi Penarikan` & `Total Nominal Penarikan` (hanya berstatus `berhasil` berdasar `processed_at`; `ditolak` dikecualikan) serta baris terpisah `Pengajuan Menunggu (Terpisah)` & `Total Nominal Menunggu` (berdasar `created_at`).<br>- **Tabel 3 — `3. Rekap Penjemputan per Status ({Bulan} {Tahun})`**: kolom `Status`, `Jumlah` + baris footer `Total Pengajuan`.<br>- Tanpa pencarian teks dan tanpa pagination. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`: tombol **Tampilkan** (`GET /admin/laporan?month=...&year=...`). |
| **6. Field formulir & validasi** | Form filter GET (`ReportController@index`):<br>- `month` (`select`, opsional): `nullable`, `integer`, `between:1,12`<br>- `year` (`number`, opsional, `min="2020"`, `max="2100"`): `nullable`, `integer`, `between:2020,2100` |
| **7. Status/badge & format kode** | Badge status penjemputan pada Tabel 3: `Menunggu` (`bg-warning text-dark`), `Ditolak` (`bg-danger`), `Terjadwal` (`bg-primary`), `Selesai` (`bg-success`). |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong** (Tabel 1 bila tabel master `waste_types` kosong): `"Belum ada jenis sampah terdaftar."`<br>- **Pesan error/sukses**: Flash global layout. |

### 2.23 Dampak Pengelolaan Sampah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `admin.dampak.index` — `GET /admin/dampak` (`ImpactController@index`) |
| **2. Judul halaman & menu** | - `<title>`: `Dampak Pengelolaan Sampah — SetorKu` \| Heading: `Dampak Pengelolaan Sampah`<br>- Subjudul: `"Ringkasan seluruh waktu berdasarkan data setoran nyata yang tersimpan di sistem."`<br>- Menu sidebar: **Dampak** |
| **3. Data/ringkasan yang tampil** | - **3 Kartu Statistik Seluruh Waktu**:<br>  1. `Total Sampah Terkelola (Seluruh Waktu)` (`x,xxx kg` + `{n} transaksi setoran`)<br>  2. `Total Nilai Setoran (Seluruh Waktu)` (`Rp x,xx`)<br>  3. `Jumlah Nasabah Aktif` (`{n}` nasabah berstatus aktif)<br>- **Grafik Batang (`Chart.js 4.4.4`)**: `Grafik Berat Sampah Terkelola per Bulan (12 Bulan Terakhir)` (`#monthlyWeightBarChart`, satuan sumbu Y `Kilogram (kg)`). *(Tanpa klaim angka emisi CO₂ sesuai aturan bisnis proyek).* |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Tabel `Komposisi Sampah Terkelola per Jenis Sampah`**: kolom `Jenis Sampah`, `Jumlah Setoran`, `Total Berat (kg)`, `Persentase (%)` + baris footer `Total` (`100,00%` atau `0,00%`).<br>- Tanpa pencarian, filter, maupun pagination. |
| **5. Tombol/tautan aksi & peran** | Khusus `admin`: tautan **Laporan Bulanan** (`GET /admin/laporan`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Tidak ada badge status atau kode entitas. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong** (bila belum ada master jenis sampah): `"Belum ada jenis sampah terdaftar."`<br>- **Pesan error/sukses**: Flash global layout. |

---

## 3. Peran Petugas (Middleware `auth`, `role:petugas`, Prefix `/petugas`, Nama `petugas.`)

Peran Petugas memiliki **15 halaman antarmuka (UI)** yang tersebar di 7 menu sidebar (termasuk menu khusus **Pengajuan Penarikan** dengan lencana antrean `menunggu`). Petugas berfokus pada operasional loket & lapangan: mencatat setoran dan penarikan tunai (termasuk pemindaian QR nasabah), **memproses pengajuan penarikan saldo online** (bersama Admin), menambah nasabah baru, serta menyelesaikan tugas penjemputan miliknya sendiri.

### 3.1 Dashboard Petugas

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.dashboard` — `GET /petugas/dashboard` (`DashboardController@petugas`) |
| **2. Judul halaman & menu** | - `<title>`: `Dashboard Petugas — SetorKu` \| Heading: `Dashboard Petugas` + sapaan `Selamat datang, {nama}!`<br>- Menu sidebar: **Dashboard** |
| **3. Data/ringkasan yang tampil** | **4 Kartu Statistik**:<br>1. `Tugas Penjemputan Hari Ini` (`{n}`)<br>2. `Setoran Dicatat Hari Ini` (`{n}` + `Nilai: Rp x,xx`)<br>3. `Penarikan Dicatat Hari Ini` (`{n}` + `Nominal: Rp x,xx`)<br>4. `Penarikan Menunggu` (`{n}` pengajuan online menunggu + total nominal)<br>Ditambah banner peringatan bila terdapat pengajuan `Menunggu`. Tanpa grafik atau peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | **Tabel `Daftar Tugas Penjemputan Hari Ini`**: kolom `Kode`, `Nasabah`, `Alamat` (dipotong 55 karakter), `Aksi`. Tanpa pencarian, filter, atau pagination. |
| **5. Tombol/tautan aksi & peran** | Khusus `petugas`:<br>- Tombol **Catat Setoran** (`GET /petugas/setoran/create`)<br>- Tombol **Catat Penarikan** (`GET /petugas/penarikan/create`)<br>- Tombol **Pengajuan Penarikan ({n})** & **Tinjau Pengajuan** (`GET /petugas/penarikan?status=menunggu`)<br>- Tautan **Semua Tugas Terjadwal** (`GET /petugas/penjemputan`)<br>- Tombol **Detail & Catat Hasil** per baris (`GET /petugas/penjemputan/{pickupRequest}`) |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | - Badge peran: `Petugas` (`badge-petugas`, kuning)<br>- Format kode: `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong**: `"Tidak ada tugas penjemputan terjadwal untuk Anda hari ini."`<br>- **Pesan error/sukses**: Flash global layout. |

### 3.2 Tugas Penjemputan Terjadwal (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.penjemputan.index` — `GET /petugas/penjemputan` (`OfficerPickupController@index`; menolak `403` jika query `officer_id` berisi ID petugas lain) |
| **2. Judul halaman & menu** | - `<title>`: `Tugas Penjemputan Saya — SetorKu` \| Heading: `Tugas Penjemputan Terjadwal`<br>- Menu sidebar: **Tugas Penjemputan** |
| **3. Data/ringkasan yang tampil** | **Panel Peta Rute Hari Ini Read-Only** (`pickups/petugas/_route_map.blade.php`, `#officer-route-map`, Leaflet 1.9.4 + OSM tinggi 340 px): badge `{n} titik | Estimasi garis lurus: x,xx km`, marker biru `BS` (depot Bank Sampah), marker bulat hijau bernomor `1..N`, dan polyline hijau rute tertutup. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel** (hanya tugas berstatus `terjadwal` milik petugas yang login): `Urutan`, `Kode`, `Tgl Jadwal` (`d-m-Y`), `Nasabah` (nama + `NSB-xxxx`), `Alamat` (50 karakter), `Catatan` (35 karakter), `Aksi`.<br>- **Pencarian/filter**: Tidak ada form filter.<br>- **Urutan**: `scheduled_date ASC`, lalu titik yang sudah punya `route_sequence` lebih dulu (`route_sequence ASC`), lalu `id ASC`.<br>- **Pagination**: 10 per halaman, teks `"Menampilkan {first}–{last} dari {total} tugas"`. |
| **5. Tombol/tautan aksi & peran** | Khusus `petugas`:<br>- Tombol **Halaman Peta Rute Saya** (`GET /petugas/rute`)<br>- Tombol **Detail & Catat Hasil** (`GET /petugas/penjemputan/{pickupRequest}`) |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | - Badge urutan rute: `#{n}` (`bg-success`) atau `"-"` bila `route_sequence` null<br>- Badge ringkasan peta: `{n} titik | Estimasi garis lurus: x,xx km` (`bg-success`)<br>- Format kode: `JMP-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong peta**: `"Belum ada titik tugas penjemputan berkoordinat valid pada tanggal {hari_ini}."`<br>- **Pesan kosong tabel**: `"Tidak ada tugas penjemputan terjadwal untuk Anda saat ini."`<br>- **Pesan error akses**: `403 "Anda tidak diizinkan melihat rute petugas lain."` |

### 3.3 Detail Tugas Penjemputan & Catat Hasil Timbangan

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Tampil: `petugas.penjemputan.show` — `GET /petugas/penjemputan/{pickupRequest}` (`OfficerPickupController@show`, wajib tugas milik sendiri atau `403`)<br>- Selesaikan & catat setoran: `petugas.penjemputan.complete` — `POST /petugas/penjemputan/{pickupRequest}/selesaikan` (`CompletePickupRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Tugas Penjemputan JMP-xxxx — SetorKu` \| Heading: `Tugas Penjemputan JMP-xxxx` + badge status<br>- Breadcrumb: `Tugas Penjemputan > JMP-xxxx` \| Menu sidebar: **Tugas Penjemputan** |
| **3. Data/ringkasan yang tampil** | - **Kartu Informasi Nasabah & Lokasi**: `Kode`, `Tanggal Jadwal`, `Nasabah` (`Nama (NSB-xxxx)` + telepon), `Alamat`, `Koordinat`, `Catatan`.<br>- **Peta & Navigasi** (`#officer-pickup-map`, Leaflet 1.9.4 + OSM tinggi 280 px, zoom 16 + marker lokasi). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Saat sudah diselesaikan (`deposits` tidak kosong), tampil tabel **`Bukti Setoran Hasil Penjemputan ({n} setoran)`** dengan kolom: `Kode Setoran`, `Jenis Sampah`, `Berat`, `Harga Snapshot`, `Total Nilai`, `Bukti` (tanpa filter/pagination). |
| **5. Tombol/tautan aksi & peran** | Khusus `petugas` pemilik tugas:<br>- Tautan eksternal tab baru **Google Maps** dan **OpenStreetMap**<br>- Saat status `terjadwal`: tombol **Tambah Baris** (`#btn-add-row`, dinonaktifkan saat 10 baris), tombol **Hapus** per baris (`.btn-remove-row`, dinonaktifkan jika sisa 1 baris), tombol submit **Simpan Setoran & Selesaikan Penjemputan** (`POST .../selesaikan`), dan tautan **Batal** (`GET /petugas/penjemputan`)<br>- Saat status `selesai`: tombol **Bukti** per baris setoran (`GET /petugas/setoran/{deposit}`)<br>- Tautan **Kembali ke daftar tugas** (`GET /petugas/penjemputan`) |
| **6. Field formulir & validasi** | Form dinamis 1–10 baris (`CompletePickupRequest` + `PickupService::completePickup` + `DepositService::recordDeposit`, transaksi atomik):<br>- `items` (`array`): `required`, `array`, `min:1`, `max:10`<br>- `items.*.waste_type_id` (`select` jenis sampah aktif): `required`, `integer`, `distinct` (tidak boleh dobel), `exists:waste_types,id` + harus berstatus aktif<br>- `items.*.weight` (`number`, `step="0.001"`, `min="0.001"`, placeholder `Berat (mis. 2.500)`): `required`, `numeric`, `gt:0`, `max:9999999.999` |
| **7. Status/badge & format kode** | - Badge status: `Terjadwal` (`bg-primary`), `Selesai` (`bg-success`)<br>- Format kode: `JMP-xxxx`, `NSB-xxxx`, `STR-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan petunjuk**: `"Setiap baris akan disimpan sebagai satu transaksi setoran terpisah yang terhubung ke JMP-xxxx. Jenis sampah tidak boleh dobel."`<br>- **Pesan error**: Banner `"Pencatatan hasil gagal. Periksa kembali isian berikut:"` + daftar bullet (`"Minimal harus ada 1 baris hasil penjemputan."`, `"Maksimal hanya diperbolehkan 10 baris jenis sampah."`, `"Jenis sampah tidak boleh dobel dalam satu penjemputan."`, `"Nasabah tidak ditemukan atau sedang nonaktif."`, `"Jenis sampah tidak ditemukan atau sedang nonaktif."`, `"Penjemputan ini tidak dalam status terjadwal atau sudah diselesaikan."`).<br>- **Pesan sukses**: `"Penjemputan JMP-xxxx selesai dicatat ({n} setoran dibuat)."` |

### 3.4 Peta Rute Tugas Jemput Saya (Read-Only)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.rute.show` — `GET /petugas/rute/{officer?}` (`OfficerPickupController@route`; mendukung query opsional `?date=YYYY-MM-DD`; menolak `403` jika `{officer}` atau `officer_id` bukan milik sendiri) |
| **2. Judul halaman & menu** | - `<title>`: `Peta Rute Tugas Jemput Saya — SetorKu` \| Heading: `Rute Penjemputan Saya (Read-Only)`<br>- Menu sidebar: **Tugas Penjemputan** (diakses dari tombol di halaman Tugas Penjemputan) |
| **3. Data/ringkasan yang tampil** | **Peta Rute Read-Only** (`pickups/petugas/_route_map.blade.php`, `#officer-route-map`, Leaflet 1.9.4 + OSM): badge `{n} titik | Estimasi garis lurus: x,xx km`, marker depot `BS`, marker titik `1..N`, dan polyline tertutup. Tanpa tombol hitung atau simpan rute. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - Jika ada tugas pada tanggal tersebut, tampil tabel **`Daftar Titik pada Tanggal {date}`**: kolom `Urutan`, `Kode`, `Nasabah`, `Alamat`, `Aksi`.<br>- Urutan: `route_sequence ASC` (yang `null` di akhir), lalu `id ASC`. Tanpa pagination. |
| **5. Tombol/tautan aksi & peran** | Khusus `petugas` pemilik rute:<br>- Tautan **Kembali ke Tugas Jemput** (`GET /petugas/penjemputan`)<br>- Tombol **Detail & Catat Hasil** (`GET /petugas/penjemputan/{pickupRequest}`) |
| **6. Field formulir & validasi** | Tidak ada form di UI (menerima query `?date=YYYY-MM-DD`, jika format tidak valid otomatis kembali ke tanggal hari ini). |
| **7. Status/badge & format kode** | - Badge urutan: `#{n}` (`bg-success`) atau `Belum diurutkan` (`bg-secondary`)<br>- Format kode: `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong peta**: `"Belum ada titik tugas penjemputan berkoordinat valid pada tanggal {date}."`<br>- **Pesan error akses**: `403 "Anda tidak diizinkan melihat rute petugas lain."` |

### 3.5 Daftar Data Nasabah (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.nasabah.index` — `GET /petugas/nasabah` (`CustomerController@index`, berbagi view `customers/index.blade.php` dengan Admin) |
| **2. Judul halaman & menu** | - `<title>`: `Data Nasabah — SetorKu` \| Heading: `Data Nasabah`<br>- Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | Sama seperti Admin (tanpa kartu statistik/grafik/peta). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Sama seperti bagian 2.2: kolom `No`, `Kode`, `Nama`, `Email`, `Alamat`, `Saldo`, `Status`, `Aksi`; pencarian `q` (nama, alamat, `NSB-xxxx`); urutan terbaru; paginasi 10 per halaman. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas`:<br>- Tombol **Tambah Nasabah** (`GET /petugas/nasabah/create`)<br>- Tombol **Cari** & **Reset**<br>- Tombol ikon mata **Detail** (`GET /petugas/nasabah/{customer}`)<br>- *(Tanpa tombol **Ubah**, berbeda dengan Admin).* |
| **6. Field formulir & validasi** | Form pencarian GET `q`. |
| **7. Status/badge & format kode** | Badge `Aktif` (`bg-success`) / `Nonaktif` (`bg-secondary`); kode `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | `"Belum ada data nasabah."` atau `"Tidak ada nasabah yang cocok dengan pencarian "{q}"."` |

### 3.6 Tambah Nasabah (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `petugas.nasabah.create` — `GET /petugas/nasabah/create` (`CustomerController@create`)<br>- Simpan: `petugas.nasabah.store` — `POST /petugas/nasabah` (`CustomerController@store`, `StoreCustomerRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Tambah Nasabah — SetorKu` \| Heading: `Tambah Nasabah`<br>- Breadcrumb: `Data Nasabah > Tambah` \| Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | Sama seperti bagian 2.3 (form data nasabah + akun login + info aturan saldo; input koordinat angka manual tanpa peta). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas`: tombol **Simpan** (`POST /petugas/nasabah`), toggle ikon mata password, dan tautan **Batal** (`GET /petugas/nasabah`). |
| **6. Field formulir & validasi** | Identik dengan bagian 2.3 (`StoreCustomerRequest`: `name`, `address`, `phone` opsional, `latitude` & `longitude` opsional berpasangan, `email` unik, `password` wajib min 8 karakter + `confirmed`). |
| **7. Status/badge & format kode** | Membuat akun `nasabah` aktif bersaldo awal `Rp 0` dengan kode `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Error `"Data gagal disimpan. Periksa kembali isian berikut."`; sukses redirect ke `petugas.nasabah.show` dengan `"Nasabah berhasil ditambahkan beserta akun loginnya."` |

### 3.7 Detail Nasabah (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.nasabah.show` — `GET /petugas/nasabah/{customer}` (`CustomerController@show`, berbagi view `customers/show.blade.php`) |
| **2. Judul halaman & menu** | - `<title>`: `Detail Nasabah — SetorKu` \| Heading: `{Nama Nasabah}` + badge status<br>- Breadcrumb: `Data Nasabah > {Nama}` \| Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | Sama seperti bagian 2.4: kartu biodata lengkap + kartu statistik `Saldo`. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas` (baca-saja + cetak kartu):<br>- Tombol **Cetak kartu** (`GET /petugas/nasabah/{customer}/kartu`)<br>- Tautan **Kembali ke daftar** (`GET /petugas/nasabah`)<br>- *(Tanpa tombol **Ubah**, **Nonaktifkan**, maupun **Aktifkan**).* |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Badge `Aktif` / `Nonaktif`; kode `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Koordinat kosong `"Belum diisi"`; flash sukses setelah tambah nasabah baru. |

### 3.8 Cetak Kartu QR Nasabah (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.nasabah.card` — `GET /petugas/nasabah/{customer}/kartu` (`CustomerController@card`, berbagi view `customers/card.blade.php`) |
| **2. Judul halaman & menu** | - `<title>`: `Cetak Kartu Nasabah — SetorKu` \| Heading: `Cetak Kartu Nasabah`<br>- Menu sidebar: **Data Nasabah** |
| **3. Data/ringkasan yang tampil** | Kartu anggota siap cetak dengan nama nasabah, kode `NSB-xxxx`, dan QR Code `qrcodejs` (payload hanya kode `NSB-xxxx`). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas`: tombol **Cetak Kartu** (`window.print()`) dan tautan **Kembali** (`GET /petugas/nasabah/{customer}`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Kode `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Sama seperti bagian 2.6. |

### 3.9 Daftar Jenis & Harga Sampah Aktif (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.jenis-sampah.index` — `GET /petugas/jenis-sampah` (`WasteTypeController@index`, berbagi view `waste-types/index.blade.php`) |
| **2. Judul halaman & menu** | - `<title>`: `Jenis & Harga Sampah — SetorKu` \| Heading: `Jenis & Harga Sampah`<br>- Menu sidebar: **Jenis & Harga Sampah** |
| **3. Data/ringkasan yang tampil** | Hanya menampilkan jenis sampah berstatus **Aktif** (`WasteType::active()`). |
| **4. Tabel, pencarian, filter, urutan, pagination** | - **Kolom tabel**: `No`, `Nama Jenis Sampah`, `Satuan`, `Harga per Satuan`, `Status` *(tanpa kolom `Aksi`)*.<br>- **Pencarian (`GET ?q=`)**: nama jenis sampah.<br>- **Urutan**: alfabetis `name ASC` \| **Pagination**: 10 per halaman. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas`: hanya tombol **Cari** dan **Reset** *(tanpa tombol Tambah, Ubah, Nonaktifkan, atau Aktifkan)*. |
| **6. Field formulir & validasi** | Form pencarian GET `q`. |
| **7. Status/badge & format kode** | Badge `Aktif` (`bg-success`). |
| **8. Pesan kosong, error, sukses** | `"Belum ada data jenis sampah."` |

### 3.10 Riwayat Setoran (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.setoran.index` — `GET /petugas/setoran` (`DepositController@index`, berbagi view `deposits/index.blade.php`) |
| **2. Judul halaman & menu** | - `<title>`: `Riwayat Setoran — SetorKu` \| Heading: `Riwayat Setoran`<br>- Menu sidebar: **Setoran Sampah** |
| **3. Data/ringkasan yang tampil** | Daftar riwayat setoran beserta snapshot harga. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Sama seperti bagian 2.15: kolom `Kode`, `Waktu`, `Nasabah`, `Jenis Sampah`, `Berat`, `Harga Snapshot`, `Total Nilai`, `Petugas`, `Aksi`; pencarian `q` (nama/`NSB-xxxx`, `STR-xxxx`, nama jenis sampah); `latest('id')`; paginasi 10 per halaman. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas`:<br>- Tombol **Catat Setoran Baru** (`GET /petugas/setoran/create`) — **khusus `petugas`**<br>- Tombol **Cari** & **Reset**<br>- Tombol **Bukti** (`GET /petugas/setoran/{deposit}`) |
| **6. Field formulir & validasi** | Form pencarian GET `q`. |
| **7. Status/badge & format kode** | Badge `Dari penjemputan JMP-xxxx` (`bg-info text-dark`, bila dari penjemputan); kode `STR-xxxx`, `NSB-xxxx`, `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | `"Belum ada riwayat setoran."` |

### 3.11 Catat Setoran Sampah Baru

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form & cari nasabah/QR: `petugas.setoran.create` — `GET /petugas/setoran/create` (`DepositController@create`)<br>- Simpan setoran: `petugas.setoran.store` — `POST /petugas/setoran` (`DepositController@store`, `StoreDepositRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Catat Setoran Sampah — SetorKu` \| Heading: `Catat Setoran Sampah`<br>- Breadcrumb: `Riwayat Setoran > Catat Setoran` \| Menu sidebar: **Setoran Sampah** |
| **3. Data/ringkasan yang tampil** | - **Panel Pencarian Cepat Kode / Scanner QR** (`partials/_qr_customer_lookup.blade.php` dengan `html5-qrcode` kamera + input scanner fisik/keyboard; jika hasil pencarian tepat 1 nasabah aktif maka dropdown otomatis memilih nasabah tersebut).<br>- **Kotak `Perkiraan Nilai Setoran`** (`#estimated-total`, kalkulasi pratinjau client-side `Rp x,xx`; nilai resmi dihitung ulang di server). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel; daftar pilihan nasabah aktif dibatasi hingga 100 entri terurut `name ASC` sesuai pencarian `GET ?q=`. |
| **5. Tombol/tautan aksi & peran** | Khusus `petugas`:<br>- Tombol **Scan dengan kamera** (`#btn-scan-camera`) & **Tutup Kamera** (`#btn-stop-camera`)<br>- Input cepat scanner (`#qr-quick-code`, submit otomatis saat `Enter`), tombol **Cari** & **Reset** pencarian nasabah (`GET /petugas/setoran/create?q=...`)<br>- Tombol **Simpan Setoran** (`POST /petugas/setoran`)<br>- Tautan **Batal** (`GET /petugas/setoran`) |
| **6. Field formulir & validasi** | 1. Pencarian cepat (`GET`): `q` (nama, kode `NSB-xxxx`, atau angka ID).<br>2. Form transaksi (`StoreDepositRequest` + `DepositService`; `price_per_unit`, `total_value`, `balance`, `officer_id` tidak pernah dibaca dari browser):<br>   - `customer_id` (`select` nasabah aktif, wajib): `required`, `integer`, `exists:customers,id` + harus berstatus aktif<br>   - `waste_type_id` (`select` jenis sampah aktif, wajib): `required`, `integer`, `exists:waste_types,id` + harus berstatus aktif<br>   - `weight` (`number`, wajib, `step="0.001"`, `min="0.001"`, placeholder `Contoh: 2.500`): `required`, `numeric`, `gt:0`, `max:9999999.999` |
| **7. Status/badge & format kode** | Kode nasabah di dropdown: `NSB-xxxx`; menghasilkan transaksi baru berkode `STR-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan pencarian QR tidak ketemu**: `"Nasabah tidak ditemukan untuk pencarian {q} (pastikan kode benar dan status akun nasabah aktif)."` dan teks `"Tidak ada nasabah aktif yang cocok."`<br>- **Pesan kamera QR**: `"Pemindaian kamera hanya dapat berjalan pada koneksi HTTPS atau localhost. Silakan gunakan kolom input kode manual di atas."`, `"Pustaka pemindai QR kamera belum termuat..."`, atau `"Kamera tidak tersedia atau izin kamera ditolak. Anda tetap dapat mengetik atau memindai kode secara manual."`<br>- **Pesan error validasi**: Banner `"Setoran gagal disimpan. Periksa kembali isian berikut."` + pesan kolom (`"Nasabah tidak ditemukan atau sedang nonaktif."`, `"Jenis sampah tidak ditemukan atau sedang nonaktif."`, `"Kolom berat sampah harus lebih besar dari 0."`).<br>- **Pesan sukses** (redirect ke `petugas.setoran.show`): `"Setoran berhasil dicatat dan saldo nasabah telah diperbarui."` |

### 3.12 Bukti Setoran (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.setoran.show` — `GET /petugas/setoran/{deposit}` (`DepositController@show`, berbagi view `deposits/show.blade.php`) |
| **2. Judul halaman & menu** | - `<title>`: `Bukti Setoran — SetorKu` \| Header kartu: `Bukti Setoran Sampah — SetorKu`<br>- Breadcrumb: `Riwayat Setoran > Bukti STR-xxxx` \| Menu sidebar: **Setoran Sampah** |
| **3. Data/ringkasan yang tampil** | Sama seperti bagian 2.16: rincian struk setoran dengan harga snapshot & total nilai. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas`:<br>- Tautan **Riwayat Setoran** (`GET /petugas/setoran`)<br>- Tombol **Cetak Bukti** (`window.print()`)<br>- Tombol **Catat Setoran Baru** (`GET /petugas/setoran/create`) — **khusus `petugas`** |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Badge opsional `Dari penjemputan JMP-xxxx`; kode `STR-xxxx`, `NSB-xxxx`, `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | Menampilkan flash `"Setoran berhasil dicatat dan saldo nasabah telah diperbarui."` sesaat setelah simpan. |

### 3.13 Riwayat Penarikan Saldo (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `petugas.penarikan.index` — `GET /petugas/penarikan` (`WithdrawalController@index`, berbagi view `withdrawals/index.blade.php`; mendukung filter `?status=menunggu`) |
| **2. Judul halaman & menu** | - `<title>`: `Riwayat Penarikan — SetorKu` \| Heading: `Riwayat Penarikan Saldo`<br>- Menu sidebar: **Penarikan Saldo** (dan **Pengajuan Penarikan** saat filter `?status=menunggu`) |
| **3. Data/ringkasan yang tampil** | Daftar riwayat penarikan saldo tunai maupun pengajuan online (nomor rekening/HP tersamar) beserta banner pengajuan `Menunggu`. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Sama seperti bagian 2.17: kolom `Kode`, `Waktu`, `Nasabah`, `Metode`, `Tujuan / Rekening` (tersamar), `Status`, `Nominal Penarikan`, `Petugas` (+ peran pemroses), `Aksi`; pencarian `q` & filter `status`; `latest('id')`; paginasi 10 per halaman. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas` aktif:<br>- Tombol **Catat Penarikan Baru** (`GET /petugas/penarikan/create`) — **khusus `petugas`**<br>- Tombol **Cari** & **Reset**<br>- Tombol **Detail & Proses** (`Menunggu`) / **Bukti** (`GET /petugas/penarikan/{withdrawal}`) |
| **6. Field formulir & validasi** | Form pencarian GET `q` & filter `status`. |
| **7. Status/badge & format kode** | Pill status (`Menunggu`/`Berhasil`/`Ditolak`), pill peran (`Admin`/`Petugas`), kode `TRK-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | `"Belum ada riwayat penarikan saldo."` |

### 3.14 Catat Penarikan Saldo Baru

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form & cari nasabah/QR: `petugas.penarikan.create` — `GET /petugas/penarikan/create` (`WithdrawalController@create`)<br>- Simpan penarikan: `petugas.penarikan.store` — `POST /petugas/penarikan` (`WithdrawalController@store`, `StoreWithdrawalRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Catat Penarikan Saldo — SetorKu` \| Heading: `Catat Penarikan Saldo`<br>- Breadcrumb: `Riwayat Penarikan > Catat Penarikan` \| Menu sidebar: **Penarikan Saldo** |
| **3. Data/ringkasan yang tampil** | - **Panel Pencarian Cepat Kode / Scanner QR** (`partials/_qr_customer_lookup.blade.php`, identik dengan halaman Catat Setoran).<br>- **Kotak `Perkiraan Sisa Saldo`** (`#remaining-balance`, pratinjau client-side berubah merah jika `< 0`; validasi resmi dilakukan atomik di server). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel; dropdown nasabah aktif menampilkan `NSB-xxxx — Nama (Saldo: Rp x,xx)` (maks 100 hasil pencarian). |
| **5. Tombol/tautan aksi & peran** | Khusus `petugas`:<br>- Tombol **Scan dengan kamera**, **Tutup Kamera**, input cepat QR (`Enter`), tombol **Cari** & **Reset**<br>- Tombol **Simpan Penarikan** (`POST /petugas/penarikan`)<br>- Tautan **Batal** (`GET /petugas/penarikan`) |
| **6. Field formulir & validasi** | 1. Pencarian cepat (`GET`): `q`.<br>2. Form transaksi (`StoreWithdrawalRequest` + `WithdrawalService`; `balance` & `officer_id` diabaikan dari browser):<br>   - `customer_id` (`select` nasabah aktif, wajib): `required`, `integer`, `exists:customers,id` + harus aktif<br>   - `amount` (`number`, wajib, `step="0.01"`, `min="0.01"`, placeholder `Contoh: 10000`): `required`, `numeric`, `gt:0`, `max:9999999999.99` + tidak boleh melebihi saldo nasabah saat ini (`lockForUpdate`) |
| **7. Status/badge & format kode** | Kode nasabah `NSB-xxxx`; menghasilkan kode penarikan `TRK-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan pencarian QR / kamera**: Sama seperti bagian 3.11.<br>- **Pesan error**: Banner `"Penarikan gagal disimpan. Periksa kembali isian berikut."` + pesan kolom (`"Saldo nasabah tidak mencukupi untuk penarikan ini."`, `"Saldo nasabah tidak boleh menjadi negatif."`, `"Nasabah tidak ditemukan atau sedang nonaktif."`, `"Kolom nominal penarikan harus lebih besar dari 0."`).<br>- **Pesan sukses** (redirect ke `petugas.penarikan.show`): `"Penarikan saldo berhasil dicatat dan saldo nasabah telah diperbarui."` |

### 3.15 Bukti & Proses Penarikan Saldo (Petugas)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Detail: `petugas.penarikan.show` — `GET /petugas/penarikan/{withdrawal}` (`WithdrawalController@show`, berbagi view `withdrawals/show.blade.php`)<br>- Tandai Berhasil: `petugas.penarikan.approve` — `PATCH /petugas/penarikan/{withdrawal}/berhasil` (`ApproveWithdrawalRequest`)<br>- Tolak & Kembalikan Saldo: `petugas.penarikan.reject` — `PATCH /petugas/penarikan/{withdrawal}/tolak` (`RejectWithdrawalRequest`) |
| **2. Judul halaman & menu** | - `<title>`: `Bukti Penarikan Saldo — SetorKu` \| Header kartu: `Bukti Penarikan Saldo — SetorKu`<br>- Breadcrumb: `Riwayat Penarikan > Bukti TRK-xxxx` \| Menu sidebar: **Penarikan Saldo** |
| **3. Data/ringkasan yang tampil** | Sama seperti bagian 2.18: untuk pengajuan online, nomor rekening/HP tampil **utuh hanya saat status `Menunggu`** dan **otomatis tersamar setelah diproses**; menampilkan nama & peran pemroses (`Admin`/`Petugas`) setelah selesai/ditolak. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Untuk `petugas` aktif:<br>- Tautan **Riwayat Penarikan** (`GET /petugas/penarikan`) & tombol **Cetak Bukti** (`window.print()`)<br>- Tombol **Catat Penarikan Baru** (`GET /petugas/penarikan/create`) — **khusus `petugas`**<br>- Saat online `Menunggu`: form **Tandai Berhasil** (`PATCH .../berhasil`) & **Tolak Pengajuan** (`PATCH .../tolak`) |
| **6. Field formulir & validasi** | Sama seperti bagian 2.18 (`transfer_reference` / `rejection_reason`); `petugas` nonaktif ditolak (`403` / auto-logout). |
| **7. Status/badge & format kode** | Pill status & peran pemroses, kode `TRK-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Flash tunai / online sesuai hasil aksi. |

---

## 4. Peran Nasabah — Ringkas (Middleware `auth`, `role:nasabah`, Prefix `/nasabah`, Nama `nasabah.`)

Peran Nasabah memiliki **12 halaman antarmuka (UI)** yang seluruhnya menggunakan layout `layouts.ui-nasabah` (tema *Ecological Modernism* dengan menu navigasi atas `.sk-topnav` + offcanvas mobile, sub-hero `<x-page-hero>`, pill status `<x-status-pill>`, serta daftar kartu mobile `.sk-mobile-list` pada layar `<768px`). Seluruh akses dibatasi ketat hanya untuk data milik akun nasabah yang sedang login (`403` jika mengakses milik nasabah lain; `404 "Profil nasabah belum tersedia."` jika relasi `customer` belum ada).

### 4.1 Portal / Dashboard Nasabah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.dashboard` — `GET /nasabah/dashboard` (`DashboardController@nasabah` → `CustomerPortalController@dashboard`) |
| **2. Judul halaman & menu** | `<title>`: `Portal Nasabah — SetorKu` \| Heading: `Portal Nasabah` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Dashboard** |
| **3. Data/ringkasan yang tampil** | 3 kartu saldo (`Saldo Tabungan Saat Ini`, `Total Setoran`, `Total Penarikan` yang hanya menghitung status `berhasil` dengan hint pengajuan `menunggu`), panel `Kontribusi saya`, panel `Status Penjemputan Aktif Terakhir`, widget `Berita Terbaru` (3 artikel terbaru PBI-19), tanpa grafik/peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tabel `5 Transaksi Terakhir` (gabungan setoran & penarikan beserta status/metode/nomor tersamar & alasan penolakan bila ditolak): kolom `Kode`, `Waktu`, `Jenis`, `Keterangan`, `Nominal`, `Bukti`. Urutan waktu terbaru, maks 5 baris. |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: **Tarik Saldo** (`nasabah.penarikan.create`), **Kartu Saya** (`nasabah.kartu.show`), **Riwayat Lengkap** (`nasabah.riwayat.index`), **Ubah Profil** (`nasabah.profil.edit`), **Ajukan Penjemputan** (`nasabah.penjemputan.create`), **Lihat semua** berita (`nasabah.berita.index`), dan **Bukti** per transaksi. |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Pill peran `Nasabah` (`<x-status-pill>`); jenis transaksi `Setoran` & `Penarikan`; status penjemputan (`Menunggu`/`Terjadwal`); kode `NSB-xxxx`, `STR-xxxx`, `TRK-xxxx`, `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | Kosong penjemputan: `"Tidak ada pengajuan penjemputan yang sedang menunggu atau terjadwal."` \| Kosong transaksi: `"Belum ada transaksi tercatat."` \| Sukses pendaftaran baru Google: `"Pendaftaran berhasil! Selamat datang di Portal Nasabah SetorKu."` |

### 4.2 Penjemputan Sampah Saya (Daftar)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.penjemputan.index` — `GET /nasabah/penjemputan` (`CustomerPickupController@index`, view `pickups/nasabah/index.blade.php`) |
| **2. Judul halaman & menu** | `<title>`: `Penjemputan Sampah — SetorKu` \| Heading hero: `Penjemputan Sampah` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Penjemputan Sampah** |
| **3. Data/ringkasan yang tampil** | Sub-hero `<x-page-hero>` dengan badge total pengajuan dan daftar pengajuan penjemputan milik sendiri (tanpa grafik/peta). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Kolom tabel desktop (`d-none d-md-block`) + kartu mobile (`sk-mobile-list d-md-none`): `Kode`, `Tgl Pengajuan`, `Jadwal Jemput`, `Alamat` (45 karakter), `Petugas`, `Status`, `Aksi`. Tanpa pencarian/filter; urutan terbaru; paginasi 10 per halaman (`"Menampilkan {first}–{last} dari {total} penjemputan"`). |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: tombol **Ajukan Penjemputan Baru** (`GET /nasabah/penjemputan/create`) dan **Detail** (`GET /nasabah/penjemputan/{pickupRequest}`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Pill `<x-status-pill>` untuk 4 status: `Menunggu`, `Ditolak`, `Terjadwal`, `Selesai`; kode `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | Kosong (`<x-empty-state>`): `"Belum ada pengajuan penjemputan sampah."` beserta tombol `Ajukan Penjemputan Baru`. |

### 4.3 Ajukan Penjemputan Sampah

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `nasabah.penjemputan.create` — `GET /nasabah/penjemputan/create` (`CustomerPickupController@create`, view `pickups/nasabah/create.blade.php`)<br>- Simpan: `nasabah.penjemputan.store` — `POST /nasabah/penjemputan` (`CustomerPickupController@store`, `StorePickupRequest`) |
| **2. Judul halaman & menu** | `<title>`: `Ajukan Penjemputan Sampah — SetorKu` \| Breadcrumb hero: `Portal Nasabah / Penjemputan Saya / Ajukan Penjemputan` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Penjemputan Sampah** |
| **3. Data/ringkasan yang tampil** | **Peta Pilih Lokasi Penjemputan** (`#pickup-map`, Leaflet 1.9.4 + OSM tinggi 340 px, klik peta / geser marker untuk mengisi koordinat, praisi alamat & koordinat dari profil nasabah). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: tombol **Kirim Pengajuan** (`POST /nasabah/penjemputan`), tombol hero **Kembali**, dan tautan **Batal** (`GET /nasabah/penjemputan`). |
| **6. Field formulir & validasi** | `StorePickupRequest` (status selalu diset `'menunggu'` di server):<br>- `requested_date` (`date`, wajib, `min` hari ini): `required`, `date`, `after_or_equal:today`<br>- `address` (`textarea`, wajib): `required`, `string`, `max:1000`<br>- `latitude` (`text`, wajib): `required`, `numeric`, `between:-11,6` (wilayah Indonesia)<br>- `longitude` (`text`, wajib): `required`, `numeric`, `between:95,141` (wilayah Indonesia)<br>- `notes` (`textarea`, opsional): `nullable`, `string`, `max:1000` |
| **7. Status/badge & format kode** | Menghasilkan pengajuan baru berstatus `Menunggu` dengan kode `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | Error: `"Pengajuan gagal dikirim. Periksa kembali isian berikut."` + pesan kolom (`"Tanggal penjemputan tidak boleh di masa lampau."`, `"Koordinat latitude harus berada di wilayah Indonesia (-11 s.d. 6)."`). Sukses (redirect ke detail): `"Pengajuan penjemputan berhasil dikirim dan menunggu konfirmasi admin."` |

### 4.4 Detail Penjemputan Sampah (Nasabah)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.penjemputan.show` — `GET /nasabah/penjemputan/{pickupRequest}` (`CustomerPickupController@show`, view `pickups/nasabah/show.blade.php`, wajib milik sendiri atau `403`) |
| **2. Judul halaman & menu** | `<title>`: `Detail Penjemputan JMP-xxxx — SetorKu` \| Breadcrumb hero: `Portal Nasabah / Penjemputan Saya / JMP-xxxx` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Penjemputan Sampah** |
| **3. Data/ringkasan yang tampil** | Kartu `Informasi Penjemputan` (`Kode Pengajuan`, `Status`, `Tanggal Diajukan`, `Jadwal Penjemputan`, `Petugas Penjemput`, `Waktu Selesai`, `Alamat`, `Koordinat`, `Catatan Sampah`), alert merah `Alasan Penolakan` bila `ditolak`, serta kartu **Lokasi Penjemputan** (`#detail-map`, Leaflet 280 px). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Bila sudah ada hasil jemput, tampil tabel desktop + kartu mobile `Daftar Bukti Setoran Hasil Penjemputan` (`Kode Setoran`, `Jenis Sampah`, `Berat`, `Harga Snapshot`, `Total Nilai`, `Bukti`). |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah` pemilik: tombol **Bukti** setoran (`nasabah.riwayat.deposit`) dan tautan **Kembali ke daftar penjemputan** (`nasabah.penjemputan.index`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Pill `<x-status-pill>` untuk `Menunggu`, `Ditolak`, `Terjadwal`, `Selesai`; kode `JMP-xxxx`, `STR-xxxx`. |
| **8. Pesan kosong, error, sukses** | Menampilkan `Alasan Penolakan: ...` saat status `ditolak`, atau flash sukses sesaat setelah kirim pengajuan. |

### 4.5 Riwayat Transaksi (Gabungan Setoran & Penarikan)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.riwayat.index` — `GET /nasabah/riwayat` (`CustomerPortalController@transactions`, view `portal/transactions.blade.php`) |
| **2. Judul halaman & menu** | `<title>`: `Riwayat Transaksi — SetorKu` \| Heading hero: `Riwayat Setoran & Penarikan` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Riwayat Transaksi** |
| **3. Data/ringkasan yang tampil** | Sub-hero dengan info `Nasabah: {Nama} (NSB-xxxx) — Saldo: Rp x,xx` dan badge saldo. Tanpa grafik/peta. |
| **4. Tabel, pencarian, filter, urutan, pagination** | - Kolom tabel desktop (`d-none d-md-block`) + kartu mobile (`sk-mobile-list d-md-none`): `Kode`, `Waktu` (`d-m-Y H:i:s`), `Jenis`, `Keterangan`, `Petugas`, `Nominal` (`+ Rp` hijau / `- Rp` merah), `Aksi`.<br>- Filter (`GET ?type=`, auto-submit `onchange`): `Semua Transaksi` (`all`), `Setoran Saja` (`setoran`), `Penarikan Saja` (`penarikan`). Tanpa pencarian teks; urutan waktu terbaru; paginasi 10 per halaman (`vendor.pagination.setorku`). |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: dropdown filter `type`, tautan **Reset** (saat `type != 'all'`), dan tombol **Bukti** (`nasabah.riwayat.deposit` / `nasabah.riwayat.withdrawal`). |
| **6. Field formulir & validasi** | Filter GET `type` (`in:all,setoran,penarikan`, selain itu fallback ke `all`). |
| **7. Status/badge & format kode** | Pill `<x-status-pill>` `Setoran` & `Penarikan`, badge `Dari penjemputan JMP-xxxx` (`bg-info text-dark`); kode `NSB-xxxx`, `STR-xxxx`, `TRK-xxxx`, `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | Kosong (`<x-empty-state>`): `"Belum ada riwayat transaksi."` |

### 4.6 Bukti Setoran Saya

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.riwayat.deposit` — `GET /nasabah/riwayat/setoran/{deposit}` (`CustomerPortalController@showDeposit`, view `portal/show-deposit.blade.php`, wajib milik sendiri atau `403`) |
| **2. Judul halaman & menu** | `<title>`: `Bukti Setoran Saya — SetorKu` \| Breadcrumb hero (`d-print-none`): `Portal Nasabah / Riwayat Transaksi / Bukti STR-xxxx` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Riwayat Transaksi** |
| **3. Data/ringkasan yang tampil** | Kartu struk siap cetak `max-width: 680px` (`Kode Transaksi`, `Waktu Transaksi`, `Nasabah`, `Petugas Pencatat`, `Jenis Sampah`, `Berat`, `Harga Satuan (Snapshot)`, `Total Nilai Setoran`). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah` pemilik: tautan **Riwayat Transaksi** (`GET /nasabah/riwayat`) dan tombol **Cetak Bukti** (`window.print()`) pada hero & footer (`d-print-none`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Badge opsional `Dari penjemputan JMP-xxxx`; kode `STR-xxxx`, `NSB-xxxx`, `JMP-xxxx`. |
| **8. Pesan kosong, error, sukses** | Tidak ada pesan khusus. |

### 4.7 Bukti Penarikan Saya

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.riwayat.withdrawal` — `GET /nasabah/riwayat/penarikan/{withdrawal}` (`CustomerPortalController@showWithdrawal`, view `portal/show-withdrawal.blade.php`, wajib milik sendiri atau `403`) |
| **2. Judul halaman & menu** | `<title>`: `Bukti Penarikan Saya — SetorKu` \| Breadcrumb hero (`d-print-none`): `Portal Nasabah / Riwayat Transaksi / Bukti TRK-xxxx` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Riwayat Transaksi** |
| **3. Data/ringkasan yang tampil** | Kartu bukti penarikan siap cetak `max-width: 680px`: `Kode Transaksi`, `Waktu Transaksi`, `Nasabah`, `Metode Penarikan`, `Status`, plus (Tunai: `Petugas Pencatat` + peran, `Waktu Diproses`; Online: `Penyedia`, `Nomor Rekening / HP` tersamar, `Nama Penerima`, `Diproses Oleh` + pill peran, `Waktu Diproses`, `Nomor Referensi Transfer` / `Alasan Penolakan`) dan `Nominal Penarikan`. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah` pemilik: tautan **Riwayat Transaksi** (`GET /nasabah/riwayat`), **Tarik Saldo** (`GET /nasabah/penarikan/ajukan`), dan tombol **Cetak Bukti** (`window.print()`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Kode `TRK-xxxx`, `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Tidak ada pesan khusus. |

### 4.8 Kartu Saya (Kartu QR Nasabah)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.kartu.show` — `GET /nasabah/kartu/{customer?}` (`CustomerPortalController@card`, berbagi view `customers/card.blade.php` dengan layout dinamis `layouts.ui-nasabah`; menolak `403` jika `{customer}` milik nasabah lain) |
| **2. Judul halaman & menu** | `<title>`: `Kartu Saya — SetorKu` \| Heading: `Kartu Saya` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Kartu Saya** |
| **3. Data/ringkasan yang tampil** | Kartu anggota nasabah siap cetak dengan nama Bank Sampah, nama nasabah, kode `NSB-xxxx`, dan QR Code `qrcodejs` (payload hanya kode `NSB-xxxx`, tanpa saldo). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: tombol **Cetak Kartu** (`window.print()`) dan tautan **Kembali** (`GET /nasabah/dashboard`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Kode `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | Error akses kartu orang lain: `403 "Anda tidak diizinkan membuka kartu nasabah lain."` |

### 4.9 Profil Saya (Halaman Lihat Baca-Saja)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.profil.edit` — `GET /nasabah/profil` (`CustomerPortalController@showProfile`, view `portal/profile.blade.php`; dipisahkan menjadi halaman baca-saja pada PBI-18 dengan tetap mempertahankan nama route `nasabah.profil.edit` demi kompatibilitas) |
| **2. Judul halaman & menu** | `<title>`: `Profil Saya — SetorKu` \| Heading hero: `Profil Saya` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Profil Saya** |
| **3. Data/ringkasan yang tampil** | - Kartu `Informasi Akun`: `Kode` (`NSB-xxxx`), `Peran` (`Nasabah`), `Email`, `Saldo` (`Rp x,xx`).<br>- Kartu `Data Diri`: `Nama Lengkap`, `Alamat`, `No. HP` (atau `"-"`), `Koordinat` (`lat, lng` atau `"-"`), serta **Peta Lokasi Rumah Baca-Saja** (`<x-map-picker mode="view">`, tinggi 300 px, hanya muncul bila koordinat sudah terisi; pin tidak dapat digeser dan klik peta diabaikan). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: tombol hero **Ubah Profil** (`GET /nasabah/profil/ubah`) dan tautan **Kembali** (`GET /nasabah/dashboard`). |
| **6. Field formulir & validasi** | Tidak ada formulir (murni halaman lihat). |
| **7. Status/badge & format kode** | Pill `<x-status-pill>` `Nasabah`; kode `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan kosong lokasi**: `"Titik lokasi rumah belum ditentukan."` (peta disembunyikan bila koordinat kosong).<br>- **Pesan sukses** (setelah simpan dari halaman ubah): `"Profil berhasil diperbarui."` |

### 4.10 Ubah Profil Saya

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form: `nasabah.profil.ubah` — `GET /nasabah/profil/ubah` (`CustomerPortalController@editProfile`, view `portal/profile-edit.blade.php`)<br>- Simpan: `nasabah.profil.update` — `PUT /nasabah/profil` (`CustomerPortalController@updateProfile`, `UpdateCustomerProfileRequest`, redirect validasi gagal kembali ke `nasabah.profil.ubah`) |
| **2. Judul halaman & menu** | `<title>`: `Ubah Profil Saya — SetorKu` \| Breadcrumb hero: `Portal Nasabah / Profil Saya / Ubah Profil` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Profil Saya** (`sk-topnav__link active` pada `nasabah.profil.*`) |
| **3. Data/ringkasan yang tampil** | Kartu `Informasi Akun (Tidak Dapat Diubah)` (`Kode`, `Peran`, `Email`, `Saldo`) + **Peta Pemilih Titik Rumah Berpengaman Kunci** (`<x-map-picker id="profile-location-map" mode="edit">`: jika sudah punya titik awal otomatis mulai dalam keadaan **TERKUNCI** agar pin tidak bergeser tanpa sengaja; jika belum punya titik langsung aktif). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Tidak ada tabel. |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`:<br>- Tombol peta: **Ubah Titik** (membuka kunci pin saat titik awal tersedia), **Gunakan Lokasi Saya** (Geolocation), **Kembalikan Titik Semula** (reset ke titik awal), **Hapus Titik**<br>- Tombol submit **Simpan Perubahan** (`PUT /nasabah/profil`, anti-klik ganda otomatis berubah menjadi `"Menyimpan..."` + `disabled`)<br>- Tautan hero **Kembali ke Profil** & tombol **Batal** (`GET /nasabah/profil`) |
| **6. Field formulir & validasi** | `UpdateCustomerProfileRequest` (`balance`, `code`, `role`, `email`, `is_active`, `user_id` diabaikan):<br>- `name` (`text`, wajib): `required`, `string`, `max:255`<br>- `phone` (`text`, opsional): `nullable`, `string`, `max:30`, `regex:/^[0-9+\-\s()]+$/`<br>- `address` (`textarea`, wajib): `required`, `string`, `max:1000`<br>- `latitude` (`text`, `readonly`, opsional): `nullable`, `numeric`, `between:-90,90`, `required_with:longitude`<br>- `longitude` (`text`, `readonly`, opsional): `nullable`, `numeric`, `between:-180,180`, `required_with:latitude` |
| **7. Status/badge & format kode** | Pill `<x-status-pill>` `Nasabah`; kode `NSB-xxxx`. |
| **8. Pesan kosong, error, sukses** | - **Pesan pengaman peta**: `"Titik terkunci agar tidak berpindah tanpa sengaja."` (saat terkunci) / `"Mode ubah titik aktif: klik peta atau geser pin."` (saat dibuka/kosong).<br>- **Pesan error**: Banner `"Profil gagal disimpan. Periksa kembali isian berikut:"` + daftar bullet error.<br>- **Pesan sukses** (redirect ke `/nasabah/profil`): `"Profil berhasil diperbarui."` |

### 4.11 Tarik Saldo Online (Nasabah — PBI-20)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | - Form & riwayat online: `nasabah.penarikan.create` — `GET /nasabah/penarikan/ajukan` (`CustomerWithdrawalController@create`, view `portal/withdrawals/create.blade.php`)<br>- Submit pengajuan: `nasabah.penarikan.store` — `POST /nasabah/penarikan` (`StoreOnlineWithdrawalRequest`) |
| **2. Judul halaman & menu** | `<title>`: `Tarik Saldo Online — SetorKu` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Tarik Saldo** |
| **3. Data/ringkasan yang tampil** | 2 kartu statistik (`Saldo Tabungan Saat Ini` & minimum penarikan online `Rp 10.000`), peringatan kekurangan saldo bila `< Rp 10.000`, form pengajuan 4 kolom, serta daftar `Riwayat Pengajuan Online Saya` (nomor rekening/HP selalu tersamar, dilengkapi status, nama & peran pemroses, referensi transfer, dan alasan penolakan). |
| **4. Tabel, pencarian, filter, urutan, pagination** | Daftar kartu `Riwayat Pengajuan Online Saya` berpaginasi 8 item per halaman (`latest('id')`). |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: radio **Transfer Bank** / **E-Wallet** (selalu dapat diklik meski saldo `< Rp 10.000`), dropdown penyedia dinamis, tombol submit **Ajukan Tarik Saldo** (nonaktif bila saldo `< Rp 10.000` atau akun nonaktif), tombol **Bukti** per pengajuan, serta tautan **Riwayat Transaksi**. |
| **6. Field formulir & validasi** | `StoreOnlineWithdrawalRequest` + `WithdrawalService` (`account_holder` diisi otomatis dari `$customer->name` di server):<br>- `method`: `required`, `in:bank,e_wallet`<br>- `provider_name`: `required`, cocok dengan `config('setorku.withdrawal.providers')` (`Bank`: BCA/BRI/BNI/Mandiri/BSI; `E-Wallet`: DANA/GoPay/OVO/ShopeePay)<br>- `account_number`: `required`, hanya angka (`/^[0-9]+$/`); `Bank` 8–25 digit; `E-Wallet` wajib diawali `08` (10–15 digit)<br>- `amount`: `required`, `numeric`, min `MIN_ONLINE_WITHDRAWAL` (`10000`), serta tidak melebihi saldo (`lockForUpdate`) |
| **7. Status/badge & format kode** | Pill status `Menunggu`, `Berhasil`, `Ditolak`; pill peran pemroses (`Admin`/`Petugas`); kode `TRK-xxxx`. |
| **8. Pesan kosong, error, sukses** | - Kosong riwayat: `"Belum ada pengajuan penarikan online."`<br>- Kurang minimum: `"Saldo Anda kurang Rp x,xx lagi untuk mencapai minimum penarikan online Rp 10.000."`<br>- Sukses (redirect ke `nasabah.riwayat.withdrawal`): `"Pengajuan penarikan saldo berhasil dikirim. Saldo telah dipotong dan menunggu verifikasi transfer."` |

### 4.12 Berita Sampah Indonesia (Nasabah — PBI-19)

| Aspek | Detail |
| :--- | :--- |
| **1. Nama route, URL, metode** | `nasabah.berita.index` — `GET /nasabah/berita` (`CustomerNewsController@index`, view `portal/news/index.blade.php`) |
| **2. Judul halaman & menu** | `<title>`: `Berita Sampah Indonesia — SetorKu` \| Layout: `layouts.ui-nasabah` \| Menu atas: **Berita** |
| **3. Data/ringkasan yang tampil** | Daftar kartu berita pengelolaan sampah & lingkungan di Indonesia (*read-only* otomatis dari feed RSS pihak ketiga melalui `NewsFeedService::refreshIfStale()`), paginasi 9 item per halaman, gambar opsional `loading="lazy"`, sumber, tanggal dalam `WIB`, serta catatan sumber di bawah halaman. |
| **4. Tabel, pencarian, filter, urutan, pagination** | Grid kartu paginasi 9 per halaman (`orderByDesc('published_at')`). |
| **5. Tombol/tautan aksi & peran** | Khusus `nasabah`: tautan judul artikel & tombol **Baca di sumber** (`target="_blank" rel="noopener noreferrer"`). |
| **6. Field formulir & validasi** | Tidak ada formulir. |
| **7. Status/badge & format kode** | Sumber berita & waktu publikasi `WIB`. |
| **8. Pesan kosong, error, sukses** | Empty state: `"Belum ada berita. Berita akan dimuat otomatis, coba lagi beberapa saat."` |

---

## Lampiran A — Daftar Menu Navigasi per Peran

Berdasarkan layout tema *Ecological Modernism* (`resources/views/layouts/ui-staff.blade.php` untuk Admin/Petugas pada sidebar kiri + offcanvas mobile, dan `resources/views/layouts/ui-nasabah.blade.php` untuk Nasabah pada navigasi atas `.sk-topnav` + offcanvas mobile):

### A.1 Publik (`guest`)
Tidak memiliki menu sidebar. Navigasi hanya berupa tautan antar halaman autentikasi (`Login` ↔ `Masuk/Daftar dengan Google` ↔ `Lengkapi Pendaftaran`).

### A.2 Admin (`role:admin` — 10 Menu + Keluar)
1. **Dashboard** (`bi-house-door`) → `admin.dashboard` (`/admin/dashboard`)
2. **Data Nasabah** (`bi-people`) → `admin.nasabah.index` (`/admin/nasabah`, aktif pada `admin.nasabah.*`)
3. **Kelola Petugas** (`bi-person-badge`) → `admin.petugas.index` (`/admin/petugas`, aktif pada `admin.petugas.*`)
4. **Jenis & Harga Sampah** (`bi-tags`) → `admin.jenis-sampah.index` (`/admin/jenis-sampah`, aktif pada `admin.jenis-sampah.*`)
5. **Riwayat Setoran** (`bi-arrow-down-circle`) → `admin.setoran.index` (`/admin/setoran`, aktif pada `admin.setoran.*`)
6. **Riwayat Penarikan** (`bi-arrow-up-circle`) → `admin.penarikan.index` (`/admin/penarikan`, aktif pada `admin.penarikan.*`)
7. **Penjemputan Sampah** (`bi-truck`) → `admin.penjemputan.index` (`/admin/penjemputan`, aktif pada `admin.penjemputan.*`)
8. **Rute Penjemputan** (`bi-signpost-split`) → `admin.rute.index` (`/admin/rute-penjemputan`, aktif pada `admin.rute.*`)
9. **Laporan Bulanan** (`bi-journal-text`) → `admin.laporan.index` (`/admin/laporan`, aktif pada `admin.laporan.*`)
10. **Dampak** (`bi-bar-chart-line`) → `admin.dampak.index` (`/admin/dampak`, aktif pada `admin.dampak.*`)
- **Keluar** (`bi-box-arrow-left`) → `logout` (`POST /logout`)

### A.3 Petugas (`role:petugas` — 7 Menu + Keluar)
1. **Dashboard** (`bi-house-door`) → `petugas.dashboard` (`/petugas/dashboard`)
2. **Tugas Penjemputan** (`bi-truck`) → `petugas.penjemputan.index` (`/petugas/penjemputan`, aktif pada `petugas.penjemputan.*`, `petugas.rute.*`)
3. **Data Nasabah** (`bi-people`) → `petugas.nasabah.index` (`/petugas/nasabah`, aktif pada `petugas.nasabah.*`)
4. **Jenis & Harga Sampah** (`bi-tags`) → `petugas.jenis-sampah.index` (`/petugas/jenis-sampah`, aktif pada `petugas.jenis-sampah.*`)
5. **Setoran Sampah** (`bi-arrow-down-circle`) → `petugas.setoran.index` (`/petugas/setoran`, aktif pada `petugas.setoran.*`)
6. **Penarikan Saldo** (`bi-arrow-up-circle`) → `petugas.penarikan.index` (`/petugas/penarikan`, aktif saat bukan filter `?status=menunggu`)
7. **Pengajuan Penarikan** (`bi-hourglass-split`) → `petugas.penarikan.index?status=menunggu` (`/petugas/penarikan?status=menunggu`, disertai lencana jumlah `menunggu`)
- **Keluar** (`bi-box-arrow-left`) → `logout` (`POST /logout`)

### A.4 Nasabah (`role:nasabah` — 7 Menu + Keluar)
1. **Dashboard** (`bi-house-door`) → `nasabah.dashboard` (`/nasabah/dashboard`)
2. **Penjemputan Sampah** (`bi-truck`) → `nasabah.penjemputan.index` (`/nasabah/penjemputan`, aktif pada `nasabah.penjemputan.*`)
3. **Riwayat Transaksi** (`bi-clock-history`) → `nasabah.riwayat.index` (`/nasabah/riwayat`, aktif pada `nasabah.riwayat.*`)
4. **Tarik Saldo** (`bi-cash-coin`) → `nasabah.penarikan.create` (`/nasabah/penarikan/ajukan`, aktif pada `nasabah.penarikan.*`)
5. **Berita** (`bi-newspaper`) → `nasabah.berita.index` (`/nasabah/berita`, aktif pada `nasabah.berita.*`)
6. **Kartu Saya** (`bi-qr-code`) → `nasabah.kartu.show` (`/nasabah/kartu`, aktif pada `nasabah.kartu.*`)
7. **Profil Saya** (`bi-person-gear`) → `nasabah.profil.edit` (`/nasabah/profil`, aktif pada `nasabah.profil.*`)
- **Keluar** (`bi-box-arrow-left`) → `logout` (`POST /logout`)

---

## Lampiran B — Aturan Bisnis yang Tampil / Ditegakkan di UI

1. **Integritas Saldo Nasabah**:
   - Saldo awal nasabah baru selalu **Rp 0** (ditampilkan eksplisit pada halaman Lengkapi Pendaftaran dan tidak pernah ada input saldo di form Tambah/Ubah Nasabah maupun Ubah Profil).
   - Form Nasabah menampilkan keterangan: *"Saldo tidak dapat diisi atau diubah dari form ini. Saldo hanya berubah melalui transaksi."*
   - Pratinjau nilai setoran dan sisa saldo penarikan di browser disertai catatan bahwa perhitungan harga & validasi kecukupan saldo diputuskan ulang secara resmi di server (saldo tidak pernah boleh negatif).
2. **Snapshot Harga Setoran**:
   - Tabel dan struk bukti setoran menampilkan kolom **Harga Snapshot** (`price_per_unit` pada saat transaksi terjadi), sehingga perubahan harga master jenis sampah di kemudian hari tidak mengubah nilai transaksi historis.
3. **Tanpa Hapus Permanen (*No Hard Delete*) & Pemutusan Sesi Otomatis**:
   - Nasabah, Petugas, dan Jenis Sampah hanya dapat dinonaktifkan (`Nonaktif`) atau diaktifkan kembali (`Aktif`) oleh Admin dengan dialog konfirmasi bahwa data historis tidak dihapus.
   - Konfirmasi nonaktifkan petugas menyebutkan sesi aktif akan di-logout otomatis (`EnsureAccountIsActive`), dan akun nonaktif/jenis sampah nonaktif tidak muncul pada dropdown transaksi maupun penjadwalan baru.
4. **Pemisahan Wewenang Transaksi, Penarikan Online & Penjemputan**:
   - **Admin** mengelola master data, menjadwalkan/menolak/mengubah jadwal penjemputan, mengoptimasi rute, memverifikasi & memproses pengajuan penarikan online (`Berhasil`/`Ditolak`), serta melihat riwayat transaksi, laporan bulanan, dan dampak — tetapi **tidak** mencatat setoran maupun penarikan tunai dan tidak menyelesaikan penjemputan lapangan.
   - **Petugas** mencatat setoran dan penarikan tunai (`tunai`, langsung `berhasil`), **memverifikasi/memproses pengajuan penarikan online** (saat akun aktif), menambah nasabah baru, melihat jenis sampah aktif, dan menyelesaikan tugas penjemputan miliknya sendiri — tetapi **tidak** mengubah/menonaktifkan nasabah atau jenis sampah dan tidak menghitung/menyimpan urutan rute.
   - **Nasabah** mengakses data miliknya sendiri, mengajukan penarikan online (min `Rp 10.000`, saldo dipotong langsung dengan `lockForUpdate`, nomor rekening tersamar di daftar/riwayat, nama penerima terisi otomatis dari nama nasabah di server), membaca berita sampah Indonesia (`/nasabah/berita`), mengajukan penjemputan, melihat bukti & kartu QR, serta memperbarui profil diri.
5. **Privasi Nomor Rekening/HP & Akuntansi Penarikan Online**:
   - Nomor rekening/HP penarikan online **hanya tampil utuh** pada halaman detail Admin/Petugas aktif selama status masih `Menunggu`, dan disamarkan di daftar, riwayat nasabah, serta bukti setelah diproses.
   - Rekap bulanan & dashboard menghitung total penarikan berstatus `berhasil` berdasarkan `processed_at`, memisahkan `menunggu` berdasarkan `created_at`, dan mengecualikan `ditolak` (dengan pengembalian saldo tunggal).
5. **Alur Status Penjemputan Ketat**:
   - Transisi satu arah: `Menunggu` → `Ditolak` (wajib mengisi alasan penolakan) atau `Menunggu` → `Terjadwal` (wajib memilih tanggal `>= hari ini` dan petugas aktif) → `Selesai` (ketika petugas menyimpan hasil timbangan menjadi setoran `STR-xxxx`). Perubahan tanggal/petugas saat `Terjadwal` me-reset `route_sequence`.
6. **Transparansi Metodologi Optimasi Rute & Dampak**:
   - Halaman Rute Penjemputan menampilkan catatan metodologi bahwa jarak dihitung memakai **garis lurus Haversine** (bukan jarak jalan sebenarnya), algoritma **Nearest Neighbor + 2-Opt** bersifat heuristik (tidak menjamin optimum global), rute bersifat tertutup berangkat & kembali ke Depot Bank Sampah, dan optimasi hanya dijalankan bila terdapat **minimal 2 titik valid**. Titik berkoordinat tidak valid ditampilkan di tabel pengecualian beserta alasannya.
   - Halaman Dampak hanya menampilkan metrik faktual dari tabel setoran (berat kg, nilai Rp, nasabah aktif, komposisi jenis sampah, tren 12 bulan) **tanpa klaim angka pengurangan emisi CO₂**.
7. **Keamanan Privasi Kartu QR & Login Google**:
   - Halaman Kartu QR menegaskan bahwa kode QR hanya memuat kode nasabah (`NSB-xxxx`) tanpa saldo maupun data pribadi sensitif; pemindaian kamera diberi peringatan otomatis bila tidak dijalankan di konteks aman (`HTTPS` atau `localhost`) dengan fallback input manual/scanner fisik.
   - Pendaftaran mandiri via Google hanya membuat akun ber-role `Nasabah` dengan email Google terverifikasi yang dikunci (`readonly` + sesi berlaku 15 menit); Petugas dapat dibuat tanpa password awal jika hanya login menggunakan Google.
8. **Pengaman Titik Peta Rumah (`<x-map-picker>`)**:
   - Jika koordinat awal sudah ada (mis. di Ubah Profil Nasabah), peta otomatis terkunci lebih dulu (*"Titik terkunci agar tidak berpindah tanpa sengaja"*) hingga pengguna menekan tombol **Ubah Titik** atau **Gunakan Lokasi Saya**.

---

## Lampiran C — Fitur yang Belum Ada di UI

Berdasarkan pemeriksaan menyeluruh terhadap `routes/web.php`, Controller, dan View Blade saat ini:

1. **Ekspor Dokumen ke File PDF / Excel / CSV (PBI-14 dicadangkan)**: Belum ada tombol unduh/ekspor PDF atau Excel pada halaman Laporan Rekap Bulanan, Dampak, maupun Riwayat Transaksi. Pencetakan saat ini mengandalkan dialog cetak browser (`window.print()`) pada halaman Bukti Setoran, Bukti Penarikan, dan Kartu QR.
2. **Hapus Permanen (*Hard Delete*)**: Tidak ada tombol hapus data pada modul mana pun (memang sengaja ditiadakan oleh aturan bisnis agar histori transaksi tetap utuh).
3. **Koreksi / Pembatalan Transaksi (`STR-` & `TRK-`)**: Belum ada fitur ubah, void, atau jurnal balik untuk transaksi setoran maupun penarikan yang sudah tersimpan.
4. **Ubah / Batalkan Pengajuan Penjemputan oleh Nasabah**: Setelah nasabah mengirim pengajuan penjemputan, belum ada tombol bagi nasabah untuk membatalkan atau mengedit pengajuan meskipun statusnya masih `Menunggu`.
5. **Lupa Password & Ganti Password Mandiri**:
   - Halaman Login belum memiliki tautan *"Lupa password?"* (reset password mandiri via email).
   - Admin, Petugas, maupun Nasabah belum memiliki halaman ganti password mandiri di UI (saat ini hanya Admin yang dapat me-reset password akun Petugas).
6. **Pendaftaran Mandiri dengan Email & Password Biasa**: Halaman publik tidak menyediakan form registrasi email+password mandiri; calon nasabah mendaftar mandiri melalui Google OAuth atau didaftarkan oleh Admin/Petugas.
7. **Penyeragaman Komponen `<x-map-picker>` di Seluruh Form Koordinat**:
   - Form Tambah & Ubah Nasabah oleh Admin/Petugas (`customers/_form.blade.php`) masih menggunakan dua kolom teks angka manual (`latitude` & `longitude`) tanpa peta interaktif.
   - Form Ajukan Penjemputan oleh Nasabah (`pickups/nasabah/create.blade.php`) sudah memakai peta Leaflet inline, namun belum memakai komponen `<x-map-picker>` (belum memiliki tombol *Gunakan Lokasi Saya* maupun pengaman kunci titik).
8. **Manajemen Akun Admin di UI**: Tidak ada menu untuk menambah, mengubah, atau me-reset password akun ber-role `admin` dari antarmuka web (dikelola melalui seeder/konfigurasi).
9. **Filter Tanggal & Jenis Sampah pada Tabel Riwayat + Pemilih Tanggal Rute Petugas**:
   - Halaman Riwayat Setoran dan Riwayat Penarikan (Admin/Petugas) baru memiliki pencarian teks `q`, belum memiliki filter rentang tanggal.
   - Halaman Riwayat Transaksi Nasabah baru memiliki filter jenis transaksi (`Semua`/`Setoran`/`Penarikan`), belum memiliki pencarian teks atau filter tanggal.
   - Halaman Peta Rute Saya milik Petugas (`/petugas/rute`) sudah mendukung query `?date=YYYY-MM-DD` di controller, namun belum memiliki input pemilih tanggal di tampilan Blade.
10. **Akses UI ke Detail Jenis Sampah (`admin.jenis-sampah.show`)**: Route `GET /admin/jenis-sampah/{wasteType}` dan view `waste-types/show.blade.php` tersedia, tetapi tabel Daftar Jenis & Harga Sampah belum menyertakan tombol `Detail` ke halaman tersebut.
11. **Notifikasi Real-Time / Email / WhatsApp**: Belum ada lonceng notifikasi di UI atau pengiriman pesan otomatis ketika pengajuan penjemputan dijadwalkan, ditolak, atau diselesaikan.

---

## Ringkasan Jumlah Halaman per Peran

| Peran | Jumlah Halaman UI | Keterangan |
| :--- | :---: | :--- |
| **1. Publik (`guest`)** | **2** | `Login` (`/login`) dan `Lengkapi Pendaftaran` (`/daftar/lengkapi`), ditambah endpoint pengalihan OAuth Google (`/auth/google`, `/auth/google/callback`) & redirect `/` |
| **2. Admin (`role:admin`)** | **23** | Dashboard (1), Nasabah + Kartu QR (5), Kelola Petugas (4), Jenis Sampah (4), Setoran (2), Penarikan (2), Penjemputan (2), Rute Penjemputan (1), Laporan Bulanan (1), Dampak (1) |
| **3. Petugas (`role:petugas`)** | **15** | Dashboard (1), Tugas Penjemputan & Peta Rute (3), Nasabah + Kartu QR (4), Jenis Sampah Aktif (1), Setoran (3), Penarikan (3) |
| **4. Nasabah (`role:nasabah`)** | **12** | Dashboard/Portal (1), Penjemputan (3), Riwayat & Bukti Transaksi (3), Tarik Saldo Online (1), Berita Sampah Indonesia (1), Kartu Saya (1), Lihat Profil (1), Ubah Profil (1) |
| **Total Halaman UI** | **52** | Dirender dari 42 file view Blade aktif (seluruhnya telah memakai `layouts.ui-guest`, `layouts.ui-staff`, atau `layouts.ui-nasabah`; 0 view aktif tersisa pada `layouts.app`) + partial pendamping |
