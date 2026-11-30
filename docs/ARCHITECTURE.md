# Blueprint Sistem Manajemen Tamu & Pengunjung Hotel

## 1. Arsitektur Umum

Aplikasi dibangun sebagai satu Laravel monolith dengan pemisahan domain yang jelas:

- **Domain Visitor**: pendaftaran mandiri, kartu kunjungan digital, verifikasi, check-out, monitoring.
- **Domain Guest**: data tamu menginap, reservasi, check-in, check-out, tagihan.
- **Domain Room**: tipe kamar, fasilitas, foto, status, ketersediaan.
- **Domain Access Control**: pengguna, peran, permission, audit aktivitas.
- **Domain Reporting**: filter laporan, ekspor XLSX/CSV/PDF.
- **Domain Notification**: email (aktif), WhatsApp (antarmuka siap integrasi, tidak mengklaim terkirim).

Alur permintaan: `Route -> Middleware (auth/role/throttle) -> FormRequest -> Policy/Gate -> Action -> Model -> View/Redirect`.

Logika bisnis yang memiliki efek samping (membuat kunjungan, cegah double booking, check-in, check-out) diekstrak ke action class agar dapat diuji secara terpisah dan dipakai ulang dari panel admin maupun portal mandiri.

## 2. Peran & Kewenangan

| Peran | Kode | Akses utama |
| --- | --- | --- |
| Super Admin | `super_admin` | Semua modul, pengguna, permission, konfigurasi, audit |
| Admin | `admin` | Operasional penuh tamu, pengunjung, kamar, reservasi, laporan |
| Resepsionis | `receptionist` | Pendaftaran, check-in/out, monitoring, reservasi |
| Security | `security` | Monitoring tamu aktif, verifikasi kunjungan, log keluar-masuk |
| Visitor | `visitor` | Kartu kunjungan dan check-out mandiri |
| Guest | `guest` | Reservasi sendiri, identitas, bukti check-in/out |

`Super Admin` melewati seluruh pemeriksaan permission. Permission disimpan di tabel `permissions` dan dipetakan ke peran melalui `role_permissions`. Middleware `role` dan `permission` ditambahkan di `bootstrap/app.php`.

## 3. Strategi Keamanan

- Autentikasi Laravel standar dengan hashing password (Bcrypt).
- CSRF aktif pada semua form web; validasi server-side melalui Form Request.
- Query Eloquent berparameter; tidak ada konkatenasi SQL dengan input pengguna.
- Blade escape otomatis; konten kaya tidak dirender dengan `{!! !!}` kecuali sudah sanitasi.
- Upload disimpan di `storage/app/private` dengan validasi MIME, ukuran, dan nama generated; file sensitif (foto identitas, wajah, tanda tangan) hanya bisa diakses oleh peran staf melalui rute `admin.files.download` yang memvalidasi prefix `private/` dan menolak traversal.
- Nomor identitas tamu dienkripsi (cast `encrypted`) dan disembunyikan dari serialisasi.
- Token kartu kunjungan berupa string acak 64 karakter; disimpan juga hash SHA-256 untuk pencarian aman, tidak dapat dipakai ulang setelah check-out.
- Rate limiting untuk login, pendaftaran pengunjung, dan verifikasi kunjungan.
- Audit log mencatat aksi admin/resepsionis beserta actor, IP, dan user agent.
- Prinsip data minimization: data pribadi hanya dikumpulkan untuk keperluan kunjungan/menginap dan aksesnya dibatasi.

## 4. Diagram Relasi (ringkas)

```
users ──< activity_logs
users ──< notifications (morph)
users ──< hotel_guests (created_by)

hotel_guests ──< reservations ──< reservation_guests
reservations ──< check_ins
reservations ──< check_outs
reservations ──< payments
room_types ──< rooms ──< reservations
rooms ──< room_images
rooms >─< room_facilities

visitor_purposes ──< visitors ──< visitor_passes
visitors ──< visitor_logs
visitors ──< notifications (morph)
users ──< visitors (host_user_id)
```

Entitas `visitors` dan `hotel_guests` sengaja dipisah karena alur bisnis, data, dan masa retensi berbeda.

## 5. Tabel Database

| Tabel | Fungsi | Constraint penting |
| --- | --- | --- |
| `users` | Akun semua peran | unique email, role, is_active, soft deletes |
| `permissions`, `role_permissions` | RBAC | unique name, unique (role, permission_id) |
| `visitor_purposes` | Kategori kunjungan | unique slug |
| `hotel_guests` | Identitas tamu menginap | identity_number encrypted, FK created_by |
| `visitors` | Kunjungan pengunjung | unique visit_number, index status/visit_date |
| `visitor_passes` | Token & kartu kunjungan digital | unique visitor_id, token_hash, token |
| `visitor_logs` | Audit keluar-masuk | FK visitor, event |
| `room_types` | Tipe kamar | unique slug |
| `rooms` | Kamar hotel | unique room_number, FK room_type |
| `room_facilities`, `room_facility_room` | Fasilitas kamar | unique pivot |
| `room_images` | Foto kamar | FK room |
| `reservations` | Reservasi menginap | unique reservation_number, FK guest/room, index status+dates |
| `reservation_guests` | Tamu tambahan reservasi | unique (reservation_id, hotel_guest_id) |
| `check_ins`, `check_outs` | Riwayat check-in/out | unique reservation_id |
| `payments` | Pembayaran reservasi | FK reservation |
| `notifications` | Outbox notifikasi | morph notifiable, status channel |
| `activity_logs` | Audit admin | FK actor, index created_at |
| `hotel_settings` | Konfigurasi hotel | unique key |

Double booking dicegah di layer aplikasi dengan transaksi dan `lockForUpdate()` pada kamar, ditambah query overlap:

```
existing.check_in_date < new.check_out_date
AND existing.check_out_date > new.check_in_date
AND status NOT IN (cancelled, checked_out)
```

## 6. Alur Kunci

### Kunjungan pengunjung
Pendaftaran -> status `pending` -> check-in resepsionis/security -> `checked_in` + kartu aktif -> verifikasi token/nomor kunjungan -> check-out -> `checked_out` + token nonaktif + durasi dihitung.

### Reservasi tamu
Buat reservasi (`pending`/`confirmed`) -> cek ketersediaan -> check-in -> reservasi `checked_in`, kamar `occupied` -> check-out -> reservasi `checked_out`, kamar `cleaning` -> admin mengubah kamar ke `available`.

## 7. Frontend

Blade + Tailwind CSS v4 (CSS-first `@theme`) dengan komponen reusable. JavaScript: Alpine untuk interaksi ringan, Chart.js untuk grafik dashboard, SignaturePad untuk tanda tangan, dan Camera API untuk foto wajah. Verifikasi kunjungan memakai input token kartu atau nomor kunjungan.

Palet warna didefinisikan di `resources/css/app.css`: slate gelap sebagai primary, gold `#C6A56B` sebagai aksen, background `#F8FAFC`.

## 8. Notifikasi

`NotificationService` mencatat setiap notifikasi ke tabel `notifications` dan mengirim email bila alamat tersedia. Channel WhatsApp hanya akan mengirim bila `services.whatsapp.api_url`, `api_token`, dan `enabled` dikonfigurasi; jika tidak, status dicatat sebagai `skipped` dengan alasan jelas. Tidak ada klaim pengiriman palsu.

## 9. Pengujian

Pest feature tests mencakup: autentikasi & RBAC, validasi pendaftaran, token kartu unik dan tidak dapat dipakai ulang, check-out + durasi, pencegahan double booking, transisi status check-in/out, ekspor mengikuti filter, dan kerahasiaan data sensitif.
