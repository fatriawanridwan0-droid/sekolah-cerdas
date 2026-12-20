# Migrasi ke Laravel - Status & Cara Pakai

- Tanggal mulai: 20 Desember 2026
- Prinsip: **aplikasi Node.js tetap berjalan dan tidak diubah** sampai versi Laravel mencapai paritas penuh.
- Lokasi aplikasi Laravel: `D:\sekolah-cerdas\laravel`
- PHP: `C:\xampp\php\windowsXamppPhp\php.exe` (PHP 8.2.12, dipakai dengan `laravel-tools\php.ini` lokal)
- Laravel: 12.x

## Database

- Database utama: `sekolah_cerdas`.
- Sejak **cutover 20 Desember 2026**, Laravel memakai database utama tersebut.
- Database salinan `sekolah_cerdas_laravel` dipakai selama uji paritas dan sekarang tidak diperlukan oleh aplikasi.
- Aplikasi web Node.js lama sudah dihentikan dan kode webnya dihapus; arsip lengkap ada di `backups/arsip-aplikasi/node-app-archive-<stamp>.zip`.
- Utilitas Node di `scripts/` tetap ada dan memakai database utama.

## Perintah

Semua pembungkus ada di `D:\sekolah-cerdas\laravel-tools`:

| Keperluan | Perintah |
|---|---|
| Menjalankan server Laravel | `laravel-tools\serve.cmd` (http://127.0.0.1:8081) |
| Artisan | `laravel-tools\artisan.cmd <perintah>` |
| Composer | `laravel-tools\composer.cmd <perintah>` |
| PHP + konfigurasi lokal | `laravel-tools\php.cmd <file/perintah>` |

Server web Node.js lama (port 3000) sudah tidak dijalankan lagi.

## Status tahap

### Tahap 1 (selesai)
- Layout Blade sama dengan tampilan Node (CSS yang sama).
- Login/logout, sesi database, dan pembatasan role admin/guru/siswa.
- Dashboard admin/guru/siswa versi Laravel.
- Kompatibilitas password lama: hash bcrypt dari Node tetap bisa diverifikasi.

### Tahap 2 (selesai) - modul admin
- Pengguna: daftar, filter, paginasi, ekspor CSV, edit, aktif/nonaktif, reset password.
- Daftar induk: daftar, filter, paginasi, tambah, ekspor CSV.
- Kelas & mata pelajaran: tambah, edit, hapus dengan pengaman relasi.
- Penugasan guru, tahun ajaran (termasuk aktivasi), jadwal (tolak bentrok), pengumuman (tambah/edit/hapus), laporan sekolah.

### Tahap 3 (selesai) - modul guru & siswa
- Guru: absensi (simpan/perbarui), tugas, buku nilai (upsert tanpa duplikat), pengumpulan + penilaian.
- Siswa: tugas (kirim/kirim ulang dengan riwayat versi), nilai, laporan, rapor cetak/PDF.
- Unduhan lampiran dengan hak akses pemilik/guru/admin, termasuk file versi lama.

### Tahap 4 (selesai)
- Aktivasi siswa (`/register`), lupa password, reset password sekali pakai (token 30 menit), audit login/logout.
- Rate limiter berbasis cache database (berlaku multi-instance, bukan hanya memori satu proses).
- Perintah backup: `php artisan db:backup` (opsi `--keep=N`).
- Hapus tugas beserta pengumpulan dan lampirannya; hapus sesi absensi.
- Kenaikan kelas / rollover: halaman `/admin/promotion` dengan pratinjau, pemetaan kelas, penanda tinggal kelas, dan audit log.
- Email unik: `uq_users_email` di database; email `ADMIN001` dipisah dari akun `admin`.
- Modul PDF: rapor siswa (`/student/report/pdf`) dan rapor per siswa untuk admin (`/admin/users/{id}/report/pdf`) memakai dompdf; isi berbahasa sederhana dengan glosarium istilah teknis, tautan portal, dan logo gambar.
- Akses admin penuh: fitur "Masuk sebagai" (impersonation) dengan banner dan audit log, sehingga admin dapat membuka tampilan guru/siswa untuk diagnosis bug; guru dan siswa tetap terbatas pada fungsinya.

### Cutover (selesai 20 Desember 2026)
- Laravel diarahkan ke database utama `sekolah_cerdas`.
- Server Node (port 3000) dihentikan; kode web Node/EJS dihapus setelah diarsipkan ke `backups/arsip-aplikasi/node-app-archive-<stamp>.zip`.
- Smoke test pasca-cutover: login siswa/admin/guru, pembatasan role, dan logout (10/10 lulus).

### Belum dikerjakan
- Port skrip seed/demo (`seed.js`, `seed-demo-1000.js`) ke Artisan.
- SMTP untuk email reset password (menunggu kredensial).

## Perintah maintenance

| Keperluan | Perintah |
|---|---|
| Backup database | `php artisan db:backup` |
| Bersihkan artefak uji (pratinjau) | `php artisan db:cleanup-uji` |
| Bersihkan artefak uji (hapus) | `php artisan db:cleanup-uji --apply` (hati-hati, hanya bila disetujui) |

## Perintah uji paritas

```powershell
# server Laravel harus aktif di 8081
node laravel-tools\check-login.js
node laravel-tools\check-admin.js
node laravel-tools\check-app.js
node laravel-tools\check-auth.js
node laravel-tools\check-promotion.js
```

