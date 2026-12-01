# Winly Web

Platform pendaftaran lomba berbasis Laravel 13 dengan autentikasi Google (Socialite), pembayaran, dan verifikasi penyelenggara.

## Struktur Peran

- **Peserta**: mendaftar lomba, pembayaran, bookmark, profil
- **Penyelenggara**: membuat dan mengelola lomba, verifikasi pendaftaran, export data peserta
- **Admin**: verifikasi akun penyelenggara, laporan keuangan

## Persyaratan Sistem

- PHP 8.3+
- Composer
- PostgreSQL (Neon DB disarankan)
- Node.js dan npm (untuk aset frontend, opsional)

## Instalasi

### 1. Clone repositori

```bash
git clone https://github.com/digtarifky/winly-web.git
cd winly-web
```

### 2. Install dependensi PHP

```bash
composer install
```

### 3. Salin file konfigurasi

```bash
cp .env.example .env
```

### 4. Konfigurasi database PostgreSQL Neon

Edit file `.env` dan sesuaikan dengan kredensial Neon Anda:

```
DB_CONNECTION=pgsql
DB_HOST=ep-weathered-thunder-bizf3eeo-pooler.c-5.ap-southeast-1.aws.neon.tech
DB_PORT=5432
DB_DATABASE=neondb
DB_USERNAME=neondb_owner
DB_PASSWORD=password_anda
DB_SSLMODE=require
```

### 5. Generate application key

```bash
php artisan key:generate
```

### 6. Jalankan migrasi database

```bash
php artisan migrate
```

### 7. Jalankan seeder data dummy

```bash
php artisan db:seed --class=DatabaseSeeder
```

Seeder membuat:
- User admin (`superadmin@winly.com`, password: `password`)
- User penyelenggara (`admin@winly.com`, password: `password`)
- User peserta (`peserta@winly.com`, password: `password`)
- 2 lomba contoh: PSN 2026 dan SHSO 2026 dengan bidang pendaftaran

### 8. Konfigurasi Google OAuth

Buat OAuth 2.0 Client ID di Google Cloud Console:

1. Buka Google Cloud Console
2. Buat project atau pilih project existing
3. Aktifkan Google People API
4. Buat OAuth 2.0 Client ID tipe Web application
5. Tambahkan Authorized redirect URI: `http://127.0.0.1:8000/auth/google/callback`
6. Salin Client ID dan Client Secret

Edit file `.env`:

```
GOOGLE_CLIENT_ID=client_id_anda
GOOGLE_CLIENT_SECRET=client_secret_anda
GOOGLE_CALLBACK_URL=http://127.0.0.1:8000/auth/google/callback
```

### 8. Jalankan server development

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`

## Alur Autentikasi

1. Pengguna mengklik tombol "Masuk / Daftar dengan Google"
2. Diarahkan ke Google OAuth
3. Jika pengguna sudah terdaftar, login langsung sesuai role
4. Jika pengguna baru, diminta memilih role (Peserta atau Penyelenggara)
5. Penyelenggara baru diarahkan ke halaman profil untuk lengkapi data dan unggah dokumen verifikasi

## Verifikasi Penyelenggara

Penyelenggara yang baru daftar melalui Google memiliki status `BELUM TERVERIFIKASI`. Mereka harus:

1. Lengkapi profil (nama penanggung jawab, WhatsApp, instansi, kategori)
2. Unggah dokumen KTP/KTM
3. Unggah dokumen legalitas organisasi

Admin memverifikasi akun melalui halaman admin. Setelah disetujui, status berubah menjadi `TERVERIFIKASI` dan penyelenggara dapat membuat serta mengelola lomba.

## Fitur Utama

- Login / Daftar dengan akun Google
- Pembatasan frekuensi login (rate limiting 5x per menit)
- Cookie sesi aman (HttpOnly, SameSite, enkripsi, masa aktif 60 menit)
- Role-based access control (Peserta, Penyelenggara, Admin)
- Manajemen lomba untuk penyelenggara
- Pendaftaran dan pembayaran peserta
- Verifikasi dokumen penyelenggara oleh admin
- Export data peserta ke Excel (opsional)

## Catatan Penting

- File upload (dokumen verifikasi, poster lomba) disimpan di `public/uploads/`
- Pastikan `APP_KEY` sudah di-generate sebelum menjalankan aplikasi
- Untuk production, ubah `APP_DEBUG=false` di file `.env`
- Google OAuth hanya berfungsi pada domain yang terdaftar di Google Cloud Console

## Lisensi

MIT License