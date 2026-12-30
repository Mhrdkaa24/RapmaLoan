# RapmaLoan — Sistem Peminjaman Alat Rapma FM

Aplikasi peminjaman alat **Rapma FM UMS 107.5 FM** berbasis **Laravel 12** (PHP 8.2+) dengan database **MySQL/MariaDB** dan autentikasi **JWT** (`firebase/php-jwt`).

Project ini berbentuk **monolith**: halaman frontend (Blade) dan backend berada di satu project Laravel yang sama. Endpoint data mengembalikan **JSON** dan berada di grup middleware `web`.

> Dokumen ini ditujukan untuk seluruh tim yang menjalankan project di laptop masing-masing.

---

## 1. Fitur Utama

| Fitur | Akses |
|---|---|
| Autentikasi JWT (login, register, logout, auto-refresh token) | Publik |
| Lupa password via link email | Publik |
| Beranda, katalog, dan detail barang dari database | Publik (admin/developer diarahkan ke panel) |
| Daftar semua barang (`GET /admin/barang`) | Publik |
| Pengajuan peminjaman multi-barang + redirect WhatsApp admin | Hanya `peminjam` |
| Pembatalan pengajuan `pending` (status `dibatalkan`, stok dikembalikan) | Hanya `peminjam` (pemilik) |
| Ajuan pengembalian dua arah dan perpanjangan peminjaman | Peminjam (ajukan) & admin/developer (konfirmasi) |
| Detail peminjaman peminjam + riwayat status (audit trail) | Pemilik peminjaman |
| Notifikasi in-app (status & pengingat keterlambatan) + tandai dibaca | Semua user login |
| CRUD barang (termasuk upload gambar), kategori, user | `admin` / `developer` |
| Manajemen peminjaman: filter status/tanggal/barang/terlambat, aksi cepat & massal, detail, hapus | `admin` / `developer` |
| Pengembalian: kondisi kembali per barang, catatan, update kondisi master, denda otomatis | `admin` / `developer` |
| Laporan peminjaman (halaman cetak/PDF), export CSV & Excel, export user CSV | `admin` / `developer` |
| Riwayat/mutasi stok otomatis + penyesuaian stok (opname) lewat edit barang | `admin` / `developer` |
| Dashboard statistik + grafik 6 bulan + barang terpopuler + peminjam teraktif | `admin` / `developer` |
| Akun Saya untuk pengelola (profil & ganti password) | `admin` / `developer` |
| Pengingat keterlambatan otomatis & kedaluwarsa pengajuan `pending` | Scheduler Laravel |

### Aturan akses penting

- Fitur pinjam hanya untuk role `peminjam` (middleware `jwt.web.role:peminjam`).
- `admin` dan `developer` tidak mengajukan peminjaman; mereka hanya mengelola pengajuan.
- Login peminjam di `/masuk`, login admin/developer di `/admin/masuk`.
- `admin`/`developer` diarahkan ke `/panel` dan menggunakan halaman Akun Saya di `/panel/akun`.
- Katalog tetap dapat dilihat `admin`/`developer` dalam mode read-only.

---

## 2. Kebutuhan Sistem

- **PHP >= 8.2** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` (`pdo_sqlite` diperlukan untuk tes otomatis)
- **Composer 2**
- **MySQL / MariaDB** (bisa lewat XAMPP/Laragon)
- **Node.js & NPM** (untuk build aset CSS/JS via Vite; opsional saat pengembangan karena ada fallback CDN)

---

## 3. Cara Menjalankan di Laptop Masing-masing

`.env` **tidak ikut di-commit**, jadi wajib dibuat ulang di tiap laptop.

### 3.1 Ambil kode terbaru

```bash
git clone https://github.com/Mhrdkaa24/RapmaLoan.git
cd RapmaLoan
git checkout totti
git pull origin totti
```

> Branch pengembangan backend terbaru ada di **`totti`**.

### 3.2 Install dependency

```bash
composer install
```

### 3.3 Buat file `.env`

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Lalu generate `APP_KEY`:

```bash
php artisan key:generate
```

### 3.4 Siapkan database MySQL

1. Jalankan MySQL (mis. dari XAMPP Control Panel).
2. Buat database bernama `rapmaloan`:

```sql
CREATE DATABASE rapmaloan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

3. Sesuaikan koneksi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rapmaloan
DB_USERNAME=root
DB_PASSWORD=
```

### 3.5 Migrasi dan isi data awal

```bash
php artisan migrate:fresh --seed
```

Perintah ini membuat semua tabel sekaligus mengisi data awal:

- 3 akun user demo
- 6 kategori (`Audio`, `Komunikasi`, `Dokumentasi`, `Acara`, `Kabel`, `Lainnya`)
- 21 barang dengan kode `RAPMA-001` sampai `RAPMA-021`

> `migrate:fresh` **menghapus seluruh data** lalu membuat ulang tabel. Jika database sudah ada dan hanya ada migration baru, cukup `php artisan migrate`.

### 3.6 Build aset (disarankan)

```bash
npm install
npm run build
```

Jika `public/build/manifest.json` belum ada, layout otomatis memakai fallback Tailwind CDN agar pengembangan tetap berjalan. Untuk produksi, selalu jalankan `npm run build`.

### 3.7 Jalankan server

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Agar bisa diakses lewat jaringan lokal:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### 3.8 Akun demo hasil seeder

Semua akun memakai password **`password`**.

| Nama | Email | Role | Login |
|---|---|---|---|
| Admin Rapma FM | `admin@rapma.test` | `admin` | `/admin/masuk` |
| Developer Rapma FM | `developer@rapma.test` | `developer` | `/admin/masuk` |
| Peminjam Demo | `peminjam@rapma.test` | `peminjam` | `/masuk` |

### 3.9 Menjalankan tes

```bash
php artisan test
```

Tes memakai SQLite in-memory (lihat `phpunit.xml`) sehingga **tidak menyentuh database `rapmaloan`**. Jika muncul error `could not find driver` untuk sqlite, aktifkan ekstensi `pdo_sqlite` di `php.ini`.

### 3.10 Menjalankan scheduler (pengingat & kedaluwarsa)

Dua tugas otomatis tersedia:

- `php artisan loans:send-overdue-reminders` — mengirim notifikasi pengingat untuk peminjaman terlambat (maksimal sekali sehari per peminjaman).
- `php artisan loans:expire-pending` — membatalkan otomatis pengajuan `pending` yang melewati batas waktu dan mengembalikan stok.

Keduanya sudah dijadwalkan di `routes/console.php`. Untuk menjalankannya otomatis, tambahkan cron di server:

```cron
* * * * * cd /path/to/rapmaLoan && php artisan schedule:run >> /dev/null 2>&1
```

Di Windows Task Scheduler, buat tugas per menit yang menjalankan:

```powershell
php artisan schedule:run
```

Bisa juga menjalankan manual:

```bash
php artisan loans:send-overdue-reminders
php artisan loans:expire-pending --days=3
```

---

## 4. Konfigurasi `.env` Penting

| Variabel | Default | Keterangan |
|---|---|---|
| `APP_KEY` | kosong | Wajib diisi lewat `php artisan key:generate`. |
| `APP_URL` | `http://localhost` | Sesuaikan alamat server, mis. `http://127.0.0.1:8000`. |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | Untuk produksi gunakan `production` / `false`. |
| `DB_CONNECTION` | `mysql` | Gunakan `mysql`. |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Koneksi MySQL. |
| `DB_DATABASE` | `rapmaloan` | Nama database. |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / kosong | Kredensial MySQL. |
| `JWT_SECRET` | kosong | Secret khusus JWT. Jika kosong, memakai `APP_KEY`. |
| `JWT_TTL` | `60` | Masa berlaku access token (menit). |
| `JWT_REFRESH_TTL` | `20160` | Masa berlaku refresh token (menit / 14 hari). |
| `JWT_LEEWAY` | `30` | Toleransi selisih waktu validasi token (detik). |
| `RAPMA_ADMIN_WA` | `6281234567890` | Nomor WhatsApp admin tujuan redirect pengajuan. Format `08...` otomatis diubah ke `628...`. **Ganti dengan nomor asli.** |
| `RAPMA_DENDA_PER_HARI` | `5000` | Nominal denda keterlambatan per hari (Rupiah). |
| `RAPMA_PENDING_EXPIRED_DAYS` | `3` | Umur maksimal pengajuan `pending` sebelum dibatalkan otomatis. |
| `MAIL_MAILER` | `log` | Untuk lokal, email ditulis ke `storage/logs/laravel.log`. Isi SMTP untuk pengiriman nyata. |

### Penting soal banyak laptop

- Setiap laptop punya `.env`, `APP_KEY`, dan `JWT_SECRET` sendiri. Token dari laptop A tidak berlaku di laptop B bila secret berbeda.
- Setiap laptop memakai database lokalnya sendiri.
- Jangan pernah membagikan `.env` atau `APP_KEY` ke publik repository.

---

## 5. Autentikasi & Otorisasi

### 5.1 Alur JWT

- Login/daftar lewat form web (`POST /masuk`, `POST /daftar`; admin di `POST /admin/masuk`).
- Saat berhasil, server menerbitkan **access token** (60 menit) dan **refresh token** (14 hari) di cookie **HttpOnly**: `access_token` dan `refresh_token`.
- Middleware global `JwtWebMiddleware` memverifikasi cookie di setiap request:
  - access token valid → user dikenali;
  - access token kedaluwarsa tapi refresh token valid → refresh token dirotasi dan cookie baru dipasang otomatis;
  - tidak ada token valid → dianggap tamu.
- Logout (`POST /keluar`) mem-blacklist token dan menghapus cookie.
- Access token juga bisa dikirim lewat header `Authorization: Bearer <access_token>` untuk pengujian/Postman.

### 5.2 Role

| Role | Kemampuan |
|---|---|
| `peminjam` | Login, lihat katalog, ajukan/batalkan peminjaman, ajukan pengembalian & perpanjangan, kelola profil & notifikasi |
| `admin` | Kelola barang, kategori, peminjaman, user, laporan, Akun Saya |
| `developer` | Sama dengan `admin` |

---

## 6. Daftar Route Penting

### Publik
- `GET /` — beranda (admin/developer diarahkan ke `/panel`)
- `GET /katalog`, `GET /alat/{id}` — katalog & detail
- `GET /masuk`, `POST /masuk`, `GET /daftar`, `POST /daftar`
- `GET /admin/masuk`, `POST /admin/masuk`
- `GET /lupa-password`, `POST /lupa-password`, `GET /reset-password/{token}`, `POST /reset-password`
- `GET /admin/barang` — JSON daftar barang

### Peminjam (JWT role `peminjam`)
- `GET /pinjam/{id}`, `POST /pinjam/{id}`
- `GET /profil/peminjaman/{loan}`
- `POST /profil/peminjaman/{loan}/batal`
- `POST /profil/peminjaman/{loan}/kembalikan`
- `POST /profil/peminjaman/{loan}/perpanjang`

### Semua user login
- `GET /profil`, `PUT|PATCH /profil`
- `GET /notifikasi`, `POST /notifikasi/{id}/baca`, `POST /notifikasi/baca-semua`
- `POST /keluar`

### Panel admin/developer (`/panel`)
- `GET /panel` — dashboard
- `GET /panel/barang`, `/panel/barang/tambah`, `/panel/barang/{item}/edit`
- `GET /panel/kategori`, `/panel/kategori/tambah`, `/panel/kategori/{category}/edit`
- `GET /panel/peminjaman`, `GET /panel/peminjaman/{loan}`, `GET /panel/peminjaman/laporan`, `GET /panel/peminjaman/export` (`format=csv|excel`)
- `GET /panel/stok/riwayat` — riwayat mutasi stok (filter barang, tipe, tanggal)
- `GET /panel/user`, `GET /panel/user/export`, `GET /panel/user/{user}`, `/tambah`, `/edit`
- `GET /panel/akun`, `PUT|PATCH /panel/akun`

### JSON admin/developer (`/admin`, prefix `admin.`)
- CRUD barang: `POST /admin/barang`, `GET|PUT|PATCH|DELETE /admin/barang/{item}`
- CRUD kategori: `/admin/kategori`
- CRUD peminjaman: `GET /admin/peminjaman`, `GET|PUT|PATCH|DELETE /admin/peminjaman/{loan}`
- CRUD user: `/admin/user`

---

## 7. Status Peminjaman & Stok

Status yang digunakan: `pending`, `disetujui`, `selesai`, `ditolak`, `dibatalkan`.

- `pending` dan `disetujui` **menahan stok** (`stok_tersedia` berkurang).
- `selesai`, `ditolak`, dan `dibatalkan` **melepas stok**.
- Pembatalan oleh peminjam hanya untuk status `pending` dan mengisi `dibatalkan_pada`.
- Pengajuan `pending` dapat dibatalkan otomatis oleh scheduler (`loans:expire-pending`).
- Setiap perubahan status dicatat di tabel `loan_status_histories` (audit trail: dari, ke, user, catatan, waktu).
- Saat status menjadi `selesai`: `tanggal_kembali_aktual` terisi otomatis bila kosong, denda dihitung dari keterlambatan (`RAPMA_DENDA_PER_HARI`), dan kondisi master barang diperbarui mengikuti kondisi terburuk yang dilaporkan.

---

## 8. Persetujuan & Pengembalian

1. Peminjam mengajukan peminjaman (bisa multi-barang) → status `pending`, redirect ke WhatsApp admin.
2. Admin menyetujui (`disetujui`) atau menolak (`ditolak`) dari halaman panel.
3. Peminjam dapat mengajukan **pengembalian** dan/atau **perpanjangan** dari detail peminjaman.
4. Admin memeriksa kondisi tiap barang, mengisi `kondisi_kembali` dan catatan, lalu mengubah status menjadi `selesai`.
5. Untuk menyetujui perpanjangan, admin mengubah **Tanggal Kembali Rencana** di form detail peminjaman lalu menyimpan.

---

## 9. Laporan & Export

- **Cetak/PDF**: `/panel/peminjaman/laporan` (gunakan menu Cetak → Simpan sebagai PDF di browser). Mendukung filter yang sama dengan daftar peminjaman.
- **CSV**: `/panel/peminjaman/export` (memuat kondisi kembali, catatan barang, denda, pembatalan).
- **Excel (SpreadsheetML)**: `/panel/peminjaman/export?format=excel`.
- **User CSV**: `/panel/user/export` (mengikuti filter cari/role).

---

## 10. Upload Gambar Barang

- Field `gambar` menerima JPG, JPEG, PNG, atau WEBP maksimal 2 MB.
- File disimpan di `public/uploads/barang/` dan diakses lewat `asset('uploads/...')`.
- Pastikan folder `public/uploads` dapat ditulis oleh proses web server di produksi.

---

## 11. Keamanan & Akun

- **Verifikasi email**: pendaftaran mengirim link verifikasi ke email pengguna (`/email/verifikasi`), tetapi verifikasi tidak menjadi syarat untuk mengajukan peminjaman. Mengubah email akan mereset status verifikasi dan mengirim ulang link.
- **Kebijakan password**: minimal 10 karakter, mengandung huruf besar & kecil, angka, simbol, serta tidak memakai password umum. Berlaku saat daftar, reset password, ganti password, dan manajemen user.
- **Rate limit & lockout**: route login/daftar/lupa/reset dibatasi throttle; 5 percobaan login gagal untuk kombinasi email + IP mengunci sementara selama 15 menit (dapat diatur lewat `RAPMA_LOGIN_MAX_ATTEMPTS` dan `RAPMA_LOGIN_LOCK_SECONDS`).
- **Sesi & perangkat**: setiap login tercatat di tabel `auth_sessions`; pengguna dapat melihat dan mencabut sesi lain (`/keamanan/sesi`). Refresh token berotasi dan reuse terdeteksi akan mencabut sesi. Logout memasukkan token ke `revoked_tokens` (persisten) dan cache.
- **Pencabutan otomatis**: perubahan password/email/role/status oleh admin atau pengguna sendiri menaikkan `auth_version` dan mencabut semua sesi lama, lalu mengirim notifikasi keamanan via email.
- **Akun nonaktif & wajib ganti password**: admin dapat menonaktifkan user; user dapat menonaktifkan akun sendiri dengan konfirmasi password. Akun yang dibuat admin/demo memiliki `must_change_password` sehingga wajib mengganti password di `/ganti-password` sebelum mengakses fitur lain.
- **Audit log**: login sukses/gagal/dikunci, logout, perubahan akun, pencabutan sesi, CRUD data, export/laporan, dan akses ditolak tercatat di `activity_logs` dan dapat dilihat admin di `/panel/log-aktivitas`.
- **Hardening**: middleware menambahkan header keamanan (CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS saat HTTPS). Di produksi aktifkan `RAPMA_FORCE_HTTPS=true` dan `SESSION_SECURE_COOKIE=true`.

---

## 12. Kesiapan Produksi

Checklist sebelum deploy:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain.
- Arahkan document root web server ke folder `public/`.
- Pastikan `storage/` dan `bootstrap/cache/` writable, serta `public/uploads/` writable untuk gambar barang.
- Jalankan scheduler (`php artisan schedule:run` per menit via cron/Task Scheduler).
- Salin `.env.production.example` menjadi `.env` lalu sesuaikan `APP_URL`, kredensial database, SMTP, `JWT_SECRET`, dan `APP_KEY` (`php artisan key:generate`).
- Konfigurasikan SMTP (`MAIL_*`) agar email verifikasi, reset password, dan notifikasi keamanan benar-benar terkirim.
- Gunakan HTTPS di produksi (`RAPMA_FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`).
- Jalankan `php artisan migrate --force` setelah update (termasuk tabel `auth_sessions`, `revoked_tokens`, `activity_logs`, dan kolom keamanan pada `users`).

CI sederhana tersedia di `.github/workflows/tests.yml` untuk menjalankan tes otomatis di setiap push/PR.

---

## 13. Struktur Singkat

```
app/
  Console/Commands/      ExpirePendingLoans, SendOverdueReminders
  Http/Controllers/      Auth, Profile, Item, Category, Loan, User, Notification, PasswordReset, EmailVerification, Session, ForcePassword
  Http/Middleware/       JwtWeb*, SecurityHeaders, ForceHttps, EnsurePasswordChanged
  Models/                Item, Category, User, loan, loan_detail, LoanStatusHistory, AuthSession, ActivityLog, RevokedToken
  Notifications/         LoanStatusNotification, LoanOverdueNotification, AccountSecurityNotification
  Services/              JwtService, LoanService, LoginService, LoginThrottle
  Support/               PasswordPolicy, ActivityLogger, JwtCookie
database/
  migrations/            skema utama + migrasi status dibatalkan, tracking, riwayat, notifikasi, gambar
  seeders/               data demo
resources/views/         Blade (beranda, katalog, detail, pinjam, profil, panel, notifikasi)
routes/web.php           seluruh route web & JSON
routes/console.php       jadwal scheduler
tests/Feature/           tes fitur (loan, auth, frontend integration, fitur lanjutan)
```
