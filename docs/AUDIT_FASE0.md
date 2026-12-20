# FASE 0 - Project Audit

- Tanggal: 20 Desember 2026
- Lokasi project: `D:\sekolah-cerdas`
- Aplikasi web aktif: `D:\sekolah-cerdas\laravel`
- Sifat audit: read-only (tidak ada file/database yang diubah)

## 1. Kondisi project saat ini

Project berisi satu aplikasi web Laravel yang sudah berjalan di `http://127.0.0.1:8081` dengan database MySQL `sekolah_cerdas`.

Riwayat singkat:
- Awalnya aplikasi Node.js/Express + EJS.
- Dimigrasikan bertahap ke Laravel 12 (Blade) dan di-cutover pada 20 Desember 2026.
- Kode web Node lama sudah dihapus setelah diarsipkan di `backups/arsip-aplikasi/`.
- Utilitas Node (`scripts/`) dipertahankan untuk seed, demo, backup, dan pembersihan data.

Aplikasi saat ini adalah **Laravel + Blade**, belum **Laravel + Vue 3 + Inertia**.

## 2. Framework dan versi

| Komponen | Versi |
|---|---|
| Laravel | 12.77.0 |
| PHP | 8.2.12 (XAMPP, ZTS) |
| Composer | 2.11.4 |
| MySQL | 8.0.46 |
| Node.js | v26.13.1 |
| npm | 11.20.0 |

Driver PHP yang tersedia lewat `laravel-tools\php.ini`: openssl, pdo_mysql, mbstring, fileinfo, curl, zip, gd, intl.

## 3. Kondisi frontend

- 38 file Blade di `laravel/resources/views/`.
- CSS tunggal: `laravel/public/assets/styles.css` (dipakai bersama seluruh halaman).
- Aset gambar: `logo-sc.png`, `panduan-diagram.png`.
- **Tidak ada Vue 3**, **tidak ada Inertia.js**.
- `package.json` Laravel masih bawaan skeleton (Vite, Tailwind, axios, laravel-vite-plugin, concurrently).
- `node_modules` Laravel belum dipasang; `public/build` belum ada.
- Halaman memakai layout Blade tradisional (server-side rendering), bukan halaman Inertia.

Kesenjangan dengan target: frontend target adalah **Vue 3 (JavaScript) + Inertia.js + Vite**.

## 4. Kondisi backend

- 19 controller di `app/Http/Controllers` (standar Laravel, belum modular).
- 1 model Eloquent: `User` (memetakan tabel `users` legacy).
- 3 migration bawaan Laravel (users/cache/jobs), bukan skema aplikasi.
- Route terpusat di `routes/web.php`.
- Autentikasi: controller buatan sendiri (`AuthController`) dengan tabel `users` legacy dan kolom `role` enum.
- Otorisasi: middleware `role:admin|teacher|student` sederhana.
- Belum ada Policies, Gates, roles/permissions berbasis tabel.
- Audit log: helper `App\Support\Audit` menulis ke tabel `audit_logs`.
- Arsitektur: monolit Laravel biasa, **belum Modular Monolith**.

## 5. Kondisi database

Database: `sekolah_cerdas` (MySQL 8, InnoDB).

- 22 tabel, 36 foreign key, 74 index.
- Data utama:
  - `users` = 1.030 (2 admin, 16 guru, 1.012 siswa)
  - `grades` = 2.358
  - `student_registry` = 1.012
  - `classes` = 42, `academic_years` = 13
  - `teaching_assignments` = 102, `timetable` = 102
  - `assignments` = 74, `assignment_submissions` = 11
  - `attendance_records` = 1.043
  - `announcements` = 27, `audit_logs` = 397
- Tabel pendukung Laravel: `sessions`, `cache`, `cache_locks`.
- Tabel warisan Node: `user_sessions` (181 baris, tidak dipakai lagi).
- Skema lama belum memuat domain kepegawaian, organisasi, orang tua, keuangan, perpustakaan, sarpras, BK, ekstrakurikuler, dan multi-school.
- `levels` hanya 3 (SD, SMP, SMA); target mencakup PAUD, TK, SD, SMP, SMA, SMK.

## 6. Struktur file (ringkas)

```text
D:\sekolah-cerdas\
  laravel\            aplikasi web aktif (Laravel 12, Blade)
  laravel-tools\      php.ini lokal, composer.phar, pembungkus perintah, skrip uji paritas
  scripts\            utilitas Node (seed, demo 1000, backup, cleanup, uji)
  src\db\pool.js      koneksi DB untuk utilitas Node
  database\schema.sql skema lama (referensi)
  storage\uploads\    lampiran tugas
  backups\            backup SQL, arsip aplikasi Node, PDF contoh
  docs\               dokumen project
  node_modules\       dependency utilitas Node
  .env                konfigurasi database/kredensial (lokal, rahasia)
```

Catatan: **project belum memakai version control (Git)**. Ini risiko besar untuk pekerjaan berskala besar.

## 7. Dependency

Composer (langsung):
- `laravel/framework ^12.0`
- `laravel/tinker`
- `barryvdh/laravel-dompdf ^3.1`
- dev: `phpunit/phpunit`, `laravel/pint`, `laravel/sail`, `mockery/mockery`, `nunomaduro/collision`, `fakerphp/faker`, `laravel/pail`

npm (Laravel, belum terpasang): Vite 7, Tailwind 4, axios, laravel-vite-plugin, concurrently.

Belum ada: `inertiajs/inertia-laravel`, `@inertiajs/vue3`, `vue`.

## 8. Kode lama yang perlu dipertimbangkan

| Item | Status | Keputusan |
|---|---|---|
| Kode web Node/Express/EJS | Sudah dihapus, arsip di `backups/arsip-aplikasi` | Tidak dipakai lagi |
| `scripts/*.js` (seed, demo, backup, cleanup, uji) | Masih berfungsi | Dipertahankan sampai digantikan Artisan/Seeder |
| `database\schema.sql` | Skema lama | Referensi migrasi data |
| Tabel `user_sessions` | Tidak dipakai | Kandidat dibersihkan setelah persetujuan |
| Database salinan `sekolah_cerdas_laravel` | Tidak dipakai | Kandidat backup lalu dihapus setelah persetujuan |
| `docs-SECURITY-PRODUCTION.md`, `docs-TEST-PLAN.md` | Dokumentasi lama | Perlu ditinjau dan digabung ke dokumen baru |
| `src\db\pool.js` + node_modules | Dipakai utilitas | Dipertahankan |

## 9. Risiko migrasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Tanpa Git | Perubahan besar sulit dilacak/dipulihkan | Inisialisasi Git sebelum FASE 1 (butuh persetujuan) |
| Data berjalan (1.030 user, 2.358 nilai) | Kehilangan data bila skema diubah langsung | Bangun skema baru di database terpisah, migrasi data dengan uji |
| Ganti frontend ke Vue/Inertia | 38 halaman Blade harus diporting | Porting bertahap per modul, aplikasi lama tetap jalan |
| Ganti inti auth/otorisasi | Semua pengguna bisa terkunci | Dual-run, uji role, cutover setelah paritas |
| Skema target jauh lebih besar (~100 tabel) | Pekerjaan panjang, potensi desain keliru | Desain per domain, migration bertahap, uji tiap fase |
| MySQL test vs SQLite bawaan | Test tidak mencerminkan produksi | Uji memakai database MySQL khusus test |
| Instal dependency besar (Vue/Inertia) | Mengubah arsitektur frontend | Persetujuan + dokumentasi + backup |
| Port berbeda (8081) | Kebiasaan akses pengguna | Dokumentasi dan konfigurasi web server produksi |

## 10. Rencana implementasi (ringkas)

1. **FASE 0** (selesai): audit + dokumentasi ini.
2. **FASE 1**: fondasi arsitektur - Git, Inertia/Vue, struktur modul, sekolah master, account types, auth.
3. **FASE 2**: keamanan - roles, permissions, policies, super admin vs admin sekolah, audit.
4. **FASE 3**: organisasi & kepegawaian.
5. **FASE 4**: siswa & orang tua.
6. **FASE 5**: fondasi akademik.
7. **FASE 6**: operasi akademik (absensi, tugas, nilai, rapor).
8. **FASE 7**: modul pendukung (keuangan, sarpras, perpustakaan, BK, ekstrakurikuler, komunikasi).
9. **FASE 8**: reporting, kualitas, uji integrasi & keamanan, dokumentasi.

Rincian lengkap: `docs/RENCANA_IMPLEMENTASI.md`.

## Kesimpulan audit

- Yang sudah sesuai target: Laravel sebagai backend, MySQL, PHPUnit, Inertia belum ada, JavaScript (bukan TypeScript).
- Yang belum sesuai: Vue 3 + Inertia, Modular Monolith, skema domain baru, RBAC berbasis tabel, Policies, multi-school, cakupan jenjang PAUD/TK/SMK, automated testing sesungguhnya, version control.
- Rekomendasi: bangun sistem baru **berdampingan** di database `sekolah_cerdas_v2`, jangan mengubah database aplikasi yang sedang dipakai sampai paritas tercapai.
