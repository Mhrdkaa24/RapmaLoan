# RapmaLoan — Dokumentasi Backend

Backend aplikasi peminjaman alat **Rapma FM** berbasis **Laravel 12** (PHP 8.2+) dengan database **MySQL/MariaDB** dan autentikasi **JWT** (`firebase/php-jwt`).

Project ini berbentuk **monolith**: halaman frontend (Blade) dan backend berada di satu project Laravel yang sama. Semua endpoint data mengembalikan **JSON** dan berada di grup middleware `web`. Halaman katalog, detail alat, form pinjam, login, dan lupa password sudah tersedia sebagai Blade sederhana dan bisa dikembangkan/diganti tampilannya oleh tim frontend.

> Dokumen ini ditujukan untuk seluruh tim yang menjalankan project di laptop masing-masing.

---

## 1. Fitur Backend

| Fitur | Status | Akses |
|---|---|---|
| Autentikasi JWT (login, register, logout, auto-refresh token) | Selesai | Publik |
| Lupa password via link email | Selesai | Publik |
| Katalog & detail barang dari database | Selesai | Publik |
| Daftar semua barang (`GET /admin/barang`) | Selesai | Publik |
| CRUD barang | Selesai | JWT + `admin`/`developer` |
| CRUD kategori | Selesai | JWT + `admin`/`developer` |
| Pengajuan peminjaman + redirect WhatsApp admin | Selesai | JWT (semua role) |
| Manajemen peminjaman (lihat, ubah status, hapus) | Selesai | JWT + `admin`/`developer` |
| Manajemen user | Selesai | JWT + `admin`/`developer` |
| Profil sendiri (lihat, edit, ganti password) | Selesai | JWT (semua role) |

---

## 2. Kebutuhan Sistem

- **PHP >= 8.2** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json` (ekstensi `pdo_sqlite` diperlukan untuk menjalankan tes otomatis)
- **Composer 2**
- **MySQL / MariaDB** (disarankan lewat XAMPP/Laragon)
- **Node.js & NPM** opsional (hanya jika nanti mengelola aset lewat Vite; template Blade saat ini memakai Tailwind CDN)
- Tidak perlu membuat API terpisah; semua route ada di `routes/web.php`

---

## 3. Cara Menjalankan di Laptop Masing-masing

Setiap anggota tim menjalankan project secara lokal. `.env` **tidak ikut di-commit**, jadi wajib dibuat ulang di tiap laptop.

### 3.1 Ambil kode terbaru

```bash
git clone https://github.com/Mhrdkaa24/RapmaLoan.git
cd RapmaLoan
git checkout totti
git pull origin totti
```

> Branch pengembangan backend terbaru ada di **`totti`**. Jika project sudah pernah di-clone, cukup `git checkout totti` lalu `git pull origin totti`.

### 3.2 Install dependency

```bash
composer install
```

### 3.3 Buat file `.env`

Windows CMD:

```cmd
copy .env.example .env
```

PowerShell:

```powershell
Copy-Item .env.example .env
```

Lalu generate `APP_KEY`:

```bash
php artisan key:generate
```

### 3.4 Siapkan database MySQL

1. Jalankan MySQL (mis. dari XAMPP Control Panel).
2. Buat database bernama `rapmaloan` (mis. lewat phpMyAdmin atau perintah SQL):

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

> `migrate:fresh` **menghapus seluruh data** lalu membuat ulang tabel. Aman di laptop masing-masing, tapi jangan dijalankan pada database yang sudah berisi data penting. Jika database sudah ada dan hanya ada migration baru, cukup `php artisan migrate`.

### 3.6 Jalankan server

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Agar bisa diakses rekan satu tim lewat jaringan lokal (mis. frontend di laptop lain mengakses backend di laptop Anda):

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Lalu rekan Anda mengakses `http://<IP-LAN-laptop-Anda>:8000`. Pastikan firewall Windows mengizinkan port tersebut.

### 3.7 Akun demo hasil seeder

Semua akun memakai password **`password`**.

| Nama | Email | Role |
|---|---|---|
| Admin Rapma FM | `admin@rapma.test` | `admin` |
| Developer Rapma FM | `developer@rapma.test` | `developer` |
| Peminjam Demo | `peminjam@rapma.test` | `peminjam` |

### 3.8 Menjalankan tes

```bash
php artisan test
```

Tes memakai SQLite in-memory (lihat `phpunit.xml`) sehingga **tidak menyentuh database `rapmaloan`** di laptop Anda. Jika muncul error `could not find driver` untuk sqlite, aktifkan ekstensi `pdo_sqlite` di `php.ini`.

---

## 4. Konfigurasi `.env` Penting

| Variabel | Default | Keterangan |
|---|---|---|
| `APP_KEY` | kosong | Wajib diisi lewat `php artisan key:generate`. Dipakai untuk enkripsi cookie dan fallback secret JWT. |
| `APP_URL` | `http://localhost` | Sesuaikan dengan alamat server, mis. `http://127.0.0.1:8000`. Dipakai untuk klaim `iss`/`aud` JWT. |
| `DB_CONNECTION` | `mysql` | Gunakan `mysql`. |
| `DB_HOST` | `127.0.0.1` | Host MySQL. |
| `DB_PORT` | `3306` | Port MySQL. |
| `DB_DATABASE` | `rapmaloan` | Nama database. |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / kosong | Kredensial MySQL di laptop masing-masing. |
| `JWT_SECRET` | kosong | Secret khusus JWT. Jika kosong, otomatis memakai `APP_KEY`. Cukup isi salah satu. |
| `JWT_TTL` | `60` | Masa berlaku access token (menit). |
| `JWT_REFRESH_TTL` | `20160` | Masa berlaku refresh token (menit ≈ 14 hari). |
| `JWT_LEEWAY` | `30` | Toleransi selisih waktu (detik) saat validasi token. |
| `RAPMA_ADMIN_WA` | `6281234567890` | Nomor WhatsApp admin tujuan redirect setelah pengajuan. Format `08...` otomatis diubah menjadi `628...`. **Ganti dengan nomor asli.** |
| `MAIL_MAILER` | `log` | Untuk pengembangan lokal, email lupa password ditulis ke `storage/logs/laravel.log`. Isi konfigurasi SMTP jika ingin email benar-benar terkirim. |

### Penting soal banyak laptop

- Setiap laptop punya `.env`, `APP_KEY`, dan `JWT_SECRET` sendiri. **Token JWT dari laptop A tidak berlaku di laptop B** bila secret berbeda. Ini normal.
- Setiap laptop memakai database lokalnya sendiri. Data yang dibuat di satu laptop tidak otomatis muncul di laptop lain.
- Jika tim ingin memakai satu database bersama, arahkan `DB_HOST` ke IP laptop yang menjalankan MySQL dan samakan `APP_KEY`/`JWT_SECRET` di semua `.env`, lalu pastikan user MySQL mengizinkan koneksi remote. Untuk pengembangan harian, database lokal terpisah lebih disarankan.
- Jangan pernah membagikan `.env` atau `APP_KEY` ke publik repository.

---

## 5. Autentikasi & Otorisasi

### 5.1 Alur JWT

- Login/daftar dilakukan lewat form web (`POST /masuk`, `POST /daftar`).
- Saat berhasil, server menerbitkan **access token** (60 menit) dan **refresh token** (14 hari) lalu menyimpannya di cookie **HttpOnly**: `access_token` dan `refresh_token`.
- Cookie dienkripsi Laravel, sehingga **tidak bisa dibaca nilainya lewat `document.cookie`/JavaScript**. Ini disengaja demi keamanan.
- Middleware global `JwtWebMiddleware` memverifikasi cookie di setiap request web:
  - access token valid → user dikenali (`Auth::user()` / `$request->user()`);
  - access token kedaluwarsa tapi refresh token valid → refresh token dirotasi (token lama di-blacklist) dan cookie baru dipasang otomatis;
  - tidak ada token valid → dianggap tamu.
- Logout (`POST /keluar`) mem-blacklist kedua token dan menghapus cookie.
- Selain cookie, access token juga bisa dikirim lewat header `Authorization: Bearer <access_token>`. Ini berguna untuk pengujian otomatis/Postman.
- Payload JWT memuat `sub` (id user), `role`, `type` (`access`/`refresh`), `jti`, `iat`, `nbf`, `exp`.

### 5.2 Role

| Role | Kemampuan |
|---|---|
| `peminjam` | Login, lihat katalog, ajukan peminjaman, kelola profil sendiri |
| `admin` | Semua hak `peminjam` + CRUD barang, kategori, peminjaman, user |
| `developer` | Sama dengan `admin` |

Middleware yang dipakai di route:

| Middleware | Fungsi |
|---|---|
| `jwt.web.auth` | Wajib login (access token valid). Jika tidak, user **diarahkan (302)** ke `/masuk` (dengan `?lanjut={id}` bila route memiliki parameter `id`). |
| `jwt.web.role:admin,developer` | Wajib role `admin` atau `developer`. Jika role lain/kurang → **403 JSON** `{"message":"Akses ditolak. Fitur ini hanya untuk admin dan developer."}` |

### 5.3 CSRF (wajib untuk request non-GET)

Semua route berada di grup `web`, sehingga `POST`, `PUT`, `PATCH`, `DELETE` memerlukan **token CSRF**:

- Form HTML: sertakan `@csrf` (atau `<input type="hidden" name="_token" value="...">`).
- Fetch/AJAX: kirim header `X-CSRF-TOKEN` dari `<meta name="csrf-token" content="{{ csrf_token() }}">`, atau gunakan axios yang otomatis membaca cookie `XSRF-TOKEN`.

Tanpa token CSRF, request akan ditolak **419 Page Expired**.

Contoh fetch dari halaman Blade di project yang sama:

```html
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
async function simpanBarang(payload) {
    const res = await fetch('/admin/barang', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
    });

    const data = await res.json();
    if (!res.ok) {
        // 422 -> data.errors berisi error validasi per field
        console.error(data);
        return;
    }
    console.log(data);
}
</script>
```

> Catatan: gunakan `Accept: application/json` agar error validasi dikembalikan sebagai JSON (422), bukan redirect balik dengan session error.

---

## 6. Ringkasan Route

Dicetak dari `php artisan route:list --except-vendor` (35 route).

### 6.1 Halaman & Autentikasi

| Method | URL | Nama Route | Akses | Keterangan |
|---|---|---|---|---|
| GET | `/` | `beranda` | Publik | Beranda, 3 barang pertama |
| GET | `/katalog` | `katalog` | Publik | Katalog dari tabel `items`; query `?cari=` (nama/kode) dan `?kategori=` (nama kategori) |
| GET | `/alat/{id}` | `detail` | Publik | Detail satu barang |
| GET | `/masuk` | `masuk` | Publik | Halaman login (jika sudah login diarahkan ke beranda) |
| POST | `/masuk` | — | Publik | Proses login; set cookie JWT lalu redirect ke `/pinjam/{lanjut}` atau `/katalog` |
| GET | `/daftar` | `daftar` | Publik | Halaman register |
| POST | `/daftar` | — | Publik | Daftar akun `peminjam` baru, langsung login (cookie JWT) |
| POST | `/keluar` | `keluar` | Publik* | Blacklist token & hapus cookie, redirect ke beranda |
| GET | `/lupa-password` | `password.request` | Publik | Form lupa password |
| POST | `/lupa-password` | `password.email` | Publik | Kirim link reset ke email |
| GET | `/reset-password/{token}` | `password.reset` | Publik | Form password baru (`?email=`) |
| POST | `/reset-password` | `password.update` | Publik | Simpan password baru |

\* Logout tetap memerlukan CSRF.

### 6.2 Peminjaman (peminjam yang sudah login)

| Method | URL | Nama Route | Akses | Keterangan |
|---|---|---|---|---|
| GET | `/pinjam/{id}` | `pinjam` | JWT | Form pengajuan untuk barang `{id}`. 404 jika stok tersedia habis |
| POST | `/pinjam/{id}` | `pinjam.kirim` | JWT | Simpan pengajuan, kurangi stok, redirect ke WhatsApp admin |

### 6.3 Profil (semua user login)

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `/profil` | JWT | Lihat profil sendiri + `loans_count` |
| PUT/PATCH | `/profil` | JWT | Edit nama, email, no_hp, dan/atau ganti password |

### 6.4 Barang

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `/admin/barang` | **Publik** | Daftar semua barang + kategori. Query `?cari=` (nama/kode). Meski berawalan `/admin`, endpoint ini terbuka untuk umum. |
| POST | `/admin/barang` | JWT + admin/developer | Tambah barang |
| GET | `/admin/barang/{item}` | JWT + admin/developer | Detail satu barang + kategori |
| PUT/PATCH | `/admin/barang/{item}` | JWT + admin/developer | Edit barang (bisa sebagian field) |
| DELETE | `/admin/barang/{item}` | JWT + admin/developer | Hapus barang |

### 6.5 Kategori

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `/admin/kategori` | JWT + admin/developer | Daftar kategori + `items_count`. Query `?cari=` (nama kategori) |
| POST | `/admin/kategori` | JWT + admin/developer | Tambah kategori |
| GET | `/admin/kategori/{category}` | JWT + admin/developer | Detail kategori + `items_count` + daftar `items` |
| PUT/PATCH | `/admin/kategori/{category}` | JWT + admin/developer | Edit kategori (bisa sebagian field) |
| DELETE | `/admin/kategori/{category}` | JWT + admin/developer | Hapus kategori (ditolak jika masih dipakai barang) |

### 6.6 Peminjaman (manajemen)

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `/admin/peminjaman` | JWT + admin/developer | Semua peminjaman + `user` + `details.item`. Query `?status=` dan `?cari=` (nama/email peminjam) |
| GET | `/admin/peminjaman/{loan}` | JWT + admin/developer | Detail satu peminjaman |
| PUT/PATCH | `/admin/peminjaman/{loan}` | JWT + admin/developer | Ubah `status`, `catatan_admin`, `tanggal_kembali_aktual`; stok menyesuaikan otomatis |
| DELETE | `/admin/peminjaman/{loan}` | JWT + admin/developer | Hapus peminjaman; stok dikembalikan bila masih ditahan |

### 6.7 User (manajemen)

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `/admin/user` | JWT + admin/developer | Semua user + `loans_count`. Query `?role=` dan `?cari=` (nama/email/no_hp) |
| POST | `/admin/user` | JWT + admin/developer | Tambah user (termasuk penentuan role) |
| GET | `/admin/user/{user}` | JWT + admin/developer | Detail user + `loans_count` |
| PUT/PATCH | `/admin/user/{user}` | JWT + admin/developer | Edit user, role, dan reset password |
| DELETE | `/admin/user/{user}` | JWT + admin/developer | Hapus user (dengan aturan pengaman) |

---

## 7. Detail Kontrak Data

Format sukses umum:

```json
{
  "message": "Barang berhasil ditambahkan.",
  "data": { }
}
```

Untuk endpoint daftar:

```json
{
  "data": [ ]
}
```

Format error validasi (HTTP 422) mengikuti bawaan Laravel:

```json
{
  "message": "Kode barang sudah digunakan.",
  "errors": {
    "kode_barang": ["Kode barang sudah digunakan."]
  }
}
```

### 7.1 Barang (`Item`)

Kolom tabel `items`: `id`, `category_id`, `kode_barang`, `nama_barang`, `ikon`, `deskripsi`, `stok_total`, `stok_tersedia`, `kondisi`, `lokasi_penyimpanan`, `created_at`, `updated_at`.

| Field | Wajib saat tambah | Aturan |
|---|---|---|
| `category_id` | Ya | Integer, harus ada di tabel `categories` |
| `kode_barang` | Ya | String maks 50, **unik** |
| `nama_barang` | Ya | String maks 150 |
| `ikon` | Tidak | String maks 10 (mis. emoji) |
| `deskripsi` | Tidak | Teks |
| `stok_total` | Ya | Integer ≥ 0 |
| `stok_tersedia` | Ya | Integer ≥ 0 dan **tidak boleh melebihi `stok_total`** |
| `kondisi` | Ya | Salah satu: `baik`, `rusak_ringan`, `rusak_berat` |
| `lokasi_penyimpanan` | Tidak | String maks 255 |

Saat `PUT/PATCH`, semua field bersifat `sometimes` (field yang tidak dikirim tidak diubah). Pengecekan stok memakai nilai akhir (gabungan data lama dan baru).

Contoh `POST /admin/barang`:

```json
{
  "category_id": 1,
  "kode_barang": "RAPMA-022",
  "nama_barang": "Speaker Aktif",
  "ikon": "🔊",
  "deskripsi": "Speaker aktif 15 inci.",
  "stok_total": 3,
  "stok_tersedia": 3,
  "kondisi": "baik",
  "lokasi_penyimpanan": "Gudang"
}
```

Respons `201`:

```json
{
  "message": "Barang berhasil ditambahkan.",
  "data": {
    "id": 22,
    "category_id": 1,
    "kode_barang": "RAPMA-022",
    "nama_barang": "Speaker Aktif",
    "stok_total": 3,
    "stok_tersedia": 3,
    "kondisi": "baik",
    "category": { "id": 1, "nama_kategori": "Audio", "deskripsi": "..." }
  }
}
```

Aturan hapus: barang yang sudah memiliki riwayat di `loan_details` **tidak bisa dihapus** → HTTP 422:

```json
{
  "message": "Barang tidak dapat dihapus karena sudah memiliki riwayat peminjaman."
}
```

### 7.2 Kategori (`Category`)

Kolom: `id`, `nama_kategori`, `deskripsi`, `created_at`, `updated_at`.

| Field | Wajib saat tambah | Aturan |
|---|---|---|
| `nama_kategori` | Ya | String maks 100, **unik** |
| `deskripsi` | Tidak | Teks |

- `GET /admin/kategori` menyertakan `items_count`.
- `GET /admin/kategori/{id}` menyertakan `items_count` dan array `items`.
- Hapus kategori yang masih dipakai barang → HTTP 422 `Kategori tidak dapat dihapus karena masih digunakan oleh barang.`

### 7.3 Pengajuan Peminjaman (alur peminjam)

Alur halaman:

1. `GET /katalog` → pilih barang → `GET /alat/{id}` → klik **Pinjam**.
2. `GET /pinjam/{id}` → jika belum login diarahkan ke `/masuk?lanjut={id}` (setelah login/daftar otomatis kembali ke form).
3. Isi form lalu `POST /pinjam/{id}`:

| Field | Wajib | Aturan |
|---|---|---|
| `mulai` | Ya | Tanggal, tidak boleh sebelum hari ini (`after_or_equal:today`) |
| `selesai` | Ya | Tanggal, tidak boleh sebelum `mulai` |
| `jumlah` | Ya | Integer ≥ 1 dan ≤ `stok_tersedia` barang |
| `keperluan` | Ya | String maks 500 |

Yang terjadi saat berhasil (`302` redirect ke `https://wa.me/{RAPMA_ADMIN_WA}?text=...`):

1. Baris `loans` dibuat: `user_id`, `tanggal_pinjam` = `mulai`, `tanggal_kembali_rencana` = `selesai`, `status` = `pending`, `keperluan`.
2. Baris `loan_details` dibuat: `item_id`, `jumlah_pinjam` = `jumlah`, `kondisi_awal` = kondisi barang saat itu.
3. `items.stok_tersedia` dikurangi sebesar `jumlah` (dalam transaksi database dengan `lockForUpdate`).
4. Pesan WhatsApp berisi nama, email, no HP peminjam, daftar barang (`Nama (kode) xJumlah`), tanggal pinjam/kembali, keperluan, dan status. Nomor `08...` otomatis dinormalisasi menjadi `628...`.

Catatan:
- Karena respons berupa redirect ke WhatsApp, **peminjam tidak menerima JSON** dari endpoint ini. Jika frontend ingin menampilkan konfirmasi dulu, gunakan redirect yang ada atau minta penyesuaian endpoint.
- Jika `jumlah` melebihi stok saat transaksi, validasi gagal dengan error pada field `jumlah`.

### 7.4 Manajemen Peminjaman (admin/developer)

Field yang bisa diubah lewat `PUT/PATCH /admin/peminjaman/{loan}`:

| Field | Aturan |
|---|---|
| `status` | `pending`, `disetujui`, `selesai`, `ditolak` |
| `catatan_admin` | Teks atau `null` |
| `tanggal_kembali_aktual` | Tanggal/waktu atau `null` |

Aturan stok & tanggal:

| Perubahan status | Efek stok |
|---|---|
| `pending`/`disetujui` → `pending`/`disetujui` | Stok tetap ditahan |
| `pending`/`disetujui` → `selesai`/`ditolak` | Stok dikembalikan (dibatasi maksimal `stok_total`) |
| `selesai`/`ditolak` → `pending`/`disetujui` | Dicek dulu ketersediaan stok; jika tidak cukup → 422 pada field `status`, stok tidak berubah |

- Jika status diubah menjadi `selesai` dan `tanggal_kembali_aktual` tidak dikirim serta belum pernah terisi, sistem otomatis mengisinya dengan waktu sekarang.
- `DELETE /admin/peminjaman/{loan}` mengembalikan stok jika status masih `pending`/`disetujui`, lalu menghapus `loans` beserta `loan_details` (cascade).

Contoh respons satu peminjaman:

```json
{
  "data": {
    "id": 1,
    "user_id": 3,
    "tanggal_pinjam": "2026-12-29T00:00:00.000000Z",
    "tanggal_kembali_rencana": "2026-12-31T00:00:00.000000Z",
    "tanggal_kembali_aktual": null,
    "status": "pending",
    "keperluan": "Acara kampus",
    "catatan_admin": null,
    "user": { "id": 3, "name": "Peminjam Demo", "email": "peminjam@rapma.test", "no_hp": "081200000003" },
    "details": [
      {
        "id": 1,
        "loan_id": 1,
        "item_id": 3,
        "jumlah_pinjam": 2,
        "kondisi_awal": "baik",
        "item": { "id": 3, "kode_barang": "RAPMA-003", "nama_barang": "Speaker" }
      }
    ]
  }
}
```

### 7.5 Manajemen User (admin/developer)

Field di tabel `users`: `id`, `name`, `email`, `no_hp`, `role`, `password` (hidden), `email_verified_at`, `remember_token` (hidden), `created_at`, `updated_at`.

`POST /admin/user`:

| Field | Wajib | Aturan |
|---|---|---|
| `name` | Ya | String maks 255 |
| `email` | Ya | Email valid, maks 255, **unik** |
| `no_hp` | Tidak | String maks 20 |
| `password` | Ya | String minimal 8 karakter |
| `role` | Tidak | `developer`, `admin`, `peminjam` (default `peminjam`) |

`PUT/PATCH /admin/user/{user}`: field bersifat `sometimes`. `password` hanya diproses jika dikirim (min 8). Field `password` tidak pernah muncul di respons JSON.

Aturan pengaman:

- User tidak dapat mengubah role akun sendiri → 422 pada field `role` (`Anda tidak dapat mengubah role akun sendiri.`).
- `developer` terakhir tidak dapat diturunkan role-nya → 422 pada field `role`.
- User tidak dapat menghapus akun sendiri → 422 `Anda tidak dapat menghapus akun sendiri.`
- `developer` terakhir tidak dapat dihapus → 422 `Developer terakhir tidak dapat dihapus.`
- User yang punya riwayat peminjaman tidak dapat dihapus → 422 `User tidak dapat dihapus karena memiliki riwayat peminjaman.` (mencegah riwayat `loans` ikut terhapus cascade).

### 7.6 Profil Sendiri (semua user login)

`GET /profil` → data user yang sedang login beserta `loans_count`.

`PUT/PATCH /profil`:

| Field | Aturan |
|---|---|
| `name` | Terkadang wajib, string maks 255 |
| `email` | Terkadang wajib, email valid, unik (kecuali email sendiri) |
| `no_hp` | Terkadang, string maks 20 atau null |
| `password_lama` | Wajib jika mengganti password |
| `password` | Password baru minimal 8 karakter; wajib disertai `password_confirmation` |
| `password_confirmation` | Harus sama dengan `password` |

`role` sengaja diabaikan di endpoint profil; hanya bisa diubah lewat `/admin/user/{id}`.

Contoh ganti password:

```json
{
  "password_lama": "password",
  "password": "passwordbaru123",
  "password_confirmation": "passwordbaru123"
}
```

Jika `password_lama` salah → 422 pada field `password_lama`.

### 7.7 Lupa Password

1. `POST /lupa-password` dengan `{ "email": "user@email.com" }`.
2. Respons selalu sama (redirect balik + pesan sukses), baik email terdaftar maupun tidak, demi keamanan.
3. Jika terdaftar, email berisi link `GET /reset-password/{token}?email=...` berlaku **60 menit**.
4. `POST /reset-password` dengan `token`, `email`, `password`, `password_confirmation` (min 8).
5. Token yang salah/kedaluwarsa → error pada field `email`: `Link reset password tidak valid atau sudah kedaluwarsa.`
6. Berhasil → redirect ke `/masuk` dengan pesan `Password berhasil diubah. Silakan masuk dengan password baru.`

Karena `.env` default memakai `MAIL_MAILER=log`, di lingkungan lokal link reset **tidak dikirim ke inbox** melainkan tertulis di:

```
storage/logs/laravel.log
```

Cari baris subject `Atur Ulang Password - Rapma FM` untuk menemukan link reset. Untuk pengiriman nyata, isi konfigurasi SMTP di `.env` (mis. `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`).

---

## 8. Aturan Bisnis Penting

- Daftar publik (`POST /daftar`) selalu membuat role `peminjam`; role lain hanya lewat manajemen user.
- Hapus barang ditolak bila ada `loan_details`; hapus kategori ditolak bila ada `items`; hapus user ditolak bila ada `loans`.
- Stok `items.stok_tersedia` hanya berubah karena: pengajuan peminjaman (berkurang), perubahan status peminjaman, penghapusan peminjaman, dan edit barang oleh admin.
- Status peminjaman yang "menahan stok": `pending` dan `disetujui`. Status yang "melepas stok": `selesai` dan `ditolak`.
- Semua operasi yang mengubah stok peminjaman dibungkus transaksi database dan penguncian baris (`lockForUpdate`).
- Password selalu di-hash (cast `hashed` pada model `User`).

---

## 9. Struktur File Backend

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php             # login, register, logout (JWT cookie)
│   │   ├── PasswordResetController.php    # lupa & reset password
│   │   ├── ProfileController.php          # profil user sendiri
│   │   ├── UserController.php             # CRUD user (admin/developer)
│   │   ├── ItemController.php             # CRUD barang
│   │   ├── CategoryController.php         # CRUD kategori
│   │   └── LoanController.php             # pengajuan & manajemen peminjaman
│   └── Middleware/
│       ├── JwtWebMiddleware.php           # verifikasi cookie/Bearer + auto-refresh
│       ├── JwtWebAuthMiddleware.php       # wajib login (alias jwt.web.auth)
│       └── JwtWebRoleMiddleware.php       # cek role (alias jwt.web.role)
├── Models/
│   ├── User.php
│   ├── Category.php
│   ├── Item.php
│   ├── loan.php                           # tabel loans
│   └── loan_detail.php                    # tabel loan_details
├── Notifications/ResetPasswordNotification.php
├── Services/JwtService.php                # terbitkan/verifikasi/blacklist JWT
└── Support/JwtCookie.php                  # pemasangan & penghapusan cookie token

bootstrap/app.php                          # registrasi middleware & alias
config/jwt.php                             # konfigurasi JWT
config/rapma.php                           # RAPMA_ADMIN_WA
routes/web.php                             # seluruh route aplikasi
database/migrations/                       # skema tabel
database/seeders/                          # UserSeeder, CategorySeeder, ItemSeeder
resources/views/                           # halaman Blade (beranda, katalog, detail, pinjam, auth/*)
tests/Feature/                             # tes otomatis
```

Tabel database: `users`, `categories`, `items`, `loans`, `loan_details`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

---

## 10. Pengujian

```bash
php artisan test
```

Cakupan tes saat ini (47 tes, 338 assertion):

- `tests/Feature/AuthTest.php` — login, register, logout, refresh token, akses JWT
- `tests/Feature/ItemManagementTest.php` — CRUD & hak akses barang
- `tests/Feature/CategoryManagementTest.php` — CRUD & hak akses kategori
- `tests/Feature/LoanManagementTest.php` — katalog, pengajuan, WhatsApp, stok, status
- `tests/Feature/UserManagementTest.php` — CRUD user, aturan pengaman, profil
- `tests/Feature/PasswordResetTest.php` — lupa & reset password
- `tests/Feature/ExampleTest.php` — halaman beranda

Cek gaya kode (opsional):

```bash
vendor\bin\pint --test
```

---

## 11. Troubleshooting

| Masalah | Penyebab & solusi |
|---|---|
| `could not find driver` / koneksi DB gagal | Ekstensi `pdo_mysql` belum aktif atau MySQL belum jalan. Aktifkan di `php.ini`, pastikan XAMPP MySQL berjalan, cek `DB_*` di `.env`. |
| `SQLSTATE[HY000] [1049] Unknown database 'rapmaloan'` | Database belum dibuat. Jalankan `CREATE DATABASE rapmaloan;` lalu `php artisan migrate:fresh --seed`. |
| `MissingAppKeyException` | Jalankan `php artisan key:generate`. |
| Token JWT tiba-tiba tidak valid setelah ganti `.env` | `APP_KEY`/`JWT_SECRET` berubah sehingga token lama gagal diverifikasi. Login ulang. |
| Login selalu kembali ke halaman masuk | Pastikan `APP_KEY` dan `JWT_SECRET` konsisten dan tidak ada `php artisan config:cache` dengan config lama. Jalankan `php artisan config:clear`. |
| `419 Page Expired` | Token CSRF tidak dikirim. Sertakan `@csrf` di form atau header `X-CSRF-TOKEN` di fetch. |
| Email lupa password tidak masuk inbox | `MAIL_MAILER=log`. Lihat link di `storage/logs/laravel.log` atau atur SMTP. |
| `php artisan test` gagal sqlite | Aktifkan ekstensi `pdo_sqlite` di `php.ini`. |
| Tabel/kolom tidak ditemukan | Jalankan `php artisan migrate` (atau `migrate:fresh --seed` untuk reset total). |
| Perubahan kode tidak terbaca | Jalankan `php artisan optimize:clear`. |
| Akses dari laptop lain gagal | Jalankan server dengan `--host=0.0.0.0`, gunakan IP LAN laptop server, dan izinkan port 8000 di firewall Windows. |

---

## 12. Catatan untuk Tim Frontend

- **Tetap di dalam aplikasi Laravel yang sama** (Blade + Tailwind CDN) adalah cara termudah: cookie JWT, CSRF, session, dan redirect berjalan otomatis.
- Gunakan `@csrf` pada form dan meta CSRF untuk fetch/AJAX.
- Kirim `Accept: application/json` dan `Content-Type: application/json` saat memanggil endpoint JSON. Tangani status: `200/201` sukses, `302` redirect (auth/guest/WhatsApp), `403` role tidak diizinkan, `404` data tidak ditemukan, `419` CSRF, `422` validasi (`errors` per field).
- Untuk request non-GET, jika belum login, middleware mengembalikan **redirect 302 ke `/masuk`** (bukan 401 JSON). Frontend dapat mendeteksi `response.redirected` atau memeriksa `response.url`.
- `GET /admin/barang` boleh dipanggil tanpa login (publik) meski URL-nya berawalan `/admin`.
- Halaman yang sudah ada dan bisa dijadikan acuan tampilan: `resources/views/beranda.blade.php`, `katalog.blade.php`, `detail.blade.php`, `pinjam.blade.php`, `partials/kartu.blade.php`, `partials/badge.blade.php`, `auth/login.blade.php`, `auth/register.blade.php`, `auth/forgot-password.blade.php`, `auth/reset-password.blade.php`.
- Halaman admin (dashboard barang/kategori/peminjaman/user) belum dibuat di Blade; endpoint JSON-nya sudah siap dipakai.
