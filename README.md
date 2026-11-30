# Hotel Guest & Visitor Management System

Sistem Laravel untuk mengelola pengunjung harian dan tamu menginap: pendaftaran mandiri, kartu kunjungan digital, check-in/check-out, reservasi kamar, pencegahan double booking, RBAC, laporan XLSX/CSV/PDF, notifikasi email, dan dashboard operasional.

Blueprint arsitektur, relasi tabel, dan kebijakan keamanan ada di [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md).

## Kebutuhan

- PHP 8.4 atau lebih baru dengan ekstensi SQLite, OpenSSL, MBString, dan GD/Imagick.
- Composer 2.x.
- Node.js 20+ dan npm.
- Database SQLite sudah tersedia di `database/database.sqlite`. Untuk produksi, ubah konfigurasi `DB_*` di `.env` ke database server yang didukung Laravel.

## Instalasi

```bash
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
npm install
npm run build
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Catatan untuk direktori dengan pembatasan ACL

Pada Some folder OneDrive, `is_writable()` bisa bernilai `false` meskipun proses dapat menulis. Jika Composer menggagalkan script karena `bootstrap/cache` dianggap tidak writable, jalankan:

```bash
composer install --no-scripts
php artisan package:discover --ansi
```

Jika `package:discover` juga gagal, pastikan `bootstrap/cache/packages.php` dan `bootstrap/cache/services.php` tersedia, lalu jalankan perintah Artisan langsung.

## Akun demo

Seeder membuat akun dengan kata sandi `password`:

| Email | Peran |
| --- | --- |
| `superadmin@hotel.test` | `super_admin` |
| `admin@hotel.test` | `admin` |
| `resepsionis@hotel.test` | `receptionist` |
| `security@hotel.test` | `security` |
| `tamu@hotel.test` | `guest` |

Data demo lain: 5 tujuan kunjungan, 4 tipe kamar, 12 kamar, 6 tamu beserta reservasi, dan 5 pengunjung beserta kartu kunjungan digital.

## Alur utama

1. Pengunjung membuka `/visit`, mengisi formulir, lalu langsung menerima kartu kunjungan digital di `/visit/{token}`.
2. Security memverifikasi token kartu/nomor kunjungan di `/security`; resepsionis juga bisa check-in dari `/admin/visitors`.
3. Pengunjung check-out mandiri di `/visit/checkout` memakai token kartu atau nomor kunjungan. Token tidak dapat dipakai ulang.
4. Reservasi dibuat dari `/admin/reservations`; action layer mengunci kamar dan menolak bentrok tanggal.
5. Tamu melakukan check-in dan check-out dari `/admin/check-ins`, `/admin/check-outs`, atau portal tamu di `/portal`.
6. Laporan tersedia di `/admin/reports/visitors` dan `/admin/reports/guests`, dengan ekspor XLSX, CSV, dan PDF.

## Pengujian

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
```

Jika project bukan repository Git, gunakan `vendor/bin/pint --format agent`.

## Notifikasi

Email dikirim melalui mailer yang dikonfigurasi di `.env` (default lokal: `log`). WhatsApp hanya aktif bila `WHATSAPP_ENABLED=true`, `WHATSAPP_API_URL`, dan `WHATSAPP_API_TOKEN` diisi. Jika tidak dikonfigurasi, status notifikasi tercatat sebagai `skipped` — aplikasi tidak mengklaim pengiriman yang sebenarnya tidak terjadi.
