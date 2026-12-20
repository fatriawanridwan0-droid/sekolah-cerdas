# Sekolah Cerdas - Sistem Informasi Sekolah Multi-Jenjang

Sistem informasi sekolah untuk jenjang SD, SMP, dan SMA: pengguna & role, daftar induk siswa, kelas, mata pelajaran, penugasan guru, jadwal, absensi, tugas, nilai, pengumuman, laporan, dan rapor cetak.

## Arsitektur saat ini

| Bagian | Lokasi | Teknologi |
|---|---|---|
| Aplikasi web utama | `laravel/` | Laravel 12, PHP 8.2, Blade, MySQL 8 |
| Tampilan | `laravel/resources/views/` | Blade (HTML + CSS yang sama seperti desain awal) |
| Aset tampilan | `laravel/public/assets/styles.css` | CSS |
| Database | `sekolah_cerdas` | MySQL 8 |
| Utilitas database | `scripts/` | Node.js (seed, demo 1.000 siswa, backup, cleanup, uji paritas) |
| Konfigurasi PHP lokal | `laravel-tools/` | PHP dari XAMPP + `php.ini` lokal + Composer |

Aplikasi web versi Node.js lama sudah **dipensiunkan pada 20 Desember 2026** setelah cutover ke Laravel. Kode lamanya diarsipkan di `backups/node-app-archive-<stamp>.zip`. Utilitas Node di `scripts/` tetap dipertahankan karena masih dipakai untuk seed, backup, dan pembersihan data.

## Menjalankan aplikasi

```powershell
# Server Laravel (port 8081)
laravel-tools\serve.cmd

# Alternatif perintah Laravel
laravel-tools\artisan.cmd --version
laravel-tools\composer.cmd --version
```

Aplikasi berjalan di `http://127.0.0.1:8081`. Untuk produksi, arahkan web server (Apache/Nginx) ke `laravel/public` dan gunakan HTTPS.

## Utilitas database (Node)

```powershell
npm run db:seed          # data dasar (level, admin, guru, siswa contoh)
npm run db:seed-demo     # 1.000 siswa demo / 30 kelas + contoh akademik
npm run db:backup        # backup database ke backups/
npm run db:cleanup-uji   # pratinjau pembersihan artefak uji (--apply untuk menghapus)
npm run check:scripts    # cek sintaks seluruh skrip utilitas
```

Padanan perintah di Laravel:

```powershell
laravel-tools\artisan.cmd db:backup
laravel-tools\artisan.cmd db:cleanup-uji          # pratinjau
laravel-tools\artisan.cmd db:cleanup-uji --apply  # hapus (hati-hati)
```

## Uji paritas Laravel

Server Laravel harus aktif.

```powershell
node laravel-tools\check-login.js
node laravel-tools\check-admin.js
node laravel-tools\check-app.js
node laravel-tools\check-auth.js
node laravel-tools\check-promotion.js
```

## Keamanan dasar

- Role-based access control `admin`, `teacher`, `student`.
- Password bcrypt (hash lama dari Node tetap kompatibel saat verifikasi).
- Sesi tersimpan di database; sesi dicabut saat akun dinonaktifkan atau password direset.
- CSRF token (Blade `@csrf`), rate limit autentikasi berbasis cache database.
- Upload dibatasi jenis dan ukuran; file diakses lewat route ber-otorisasi.
- Audit log untuk aksi admin, guru, dan autentikasi.

## Catatan

- Modul PDF rapor: `/student/report/pdf` dan `/admin/users/{id}/report/pdf` (dompdf, dengan logo, tautan, dan glosarium istilah).
- Admin dapat **Masuk sebagai** akun guru/siswa (impersonation) untuk diagnosis bug; setiap perpindahan tercatat di audit log.
- Panduan aplikasi PDF: `/guide/pdf` di aplikasi atau `php artisan docs:pdf` (tersimpan di `docs/`).
- Arsip kode aplikasi lama: `backups\arsip-aplikasi\`.
- Dokumentasi migrasi dan status tahap: `MIGRASI_LARAVEL.md`.
- Laporan pekerjaan sebelumnya: `LAPORAN_DEMO_1000_DAN_GAP_FUNGSI.md`, `LAPORAN_PERBAIKAN_KEAMANAN_DAN_CLEANUP.md`.
- Jangan memakai data siswa sebenarnya sebelum uji penerimaan sekolah, backup/restore teruji, dan uji keamanan dilakukan.
