# Implementation Progress - Sekolah Cerdas SIMS

Diperbarui setiap tahap selesai. Status: `BELUM` / `BERJALAN` / `SELESAI` / `MENUNGGU PERSETUJUAN`.

## Ringkasan

| Tahap | Status | Ringkasan |
|---|---|---|
| FASE 0 - Project Audit | **SELESAI** | Audit read-only; `docs/AUDIT_FASE0.md` (tidak diubah) |
| A1 - Git | **SELESAI** | Repo Git `main`, commit awal `6da4bb0` |
| A2 - Frontend | **DIPUTUSKAN: C (hybrid)** | Blade tetap; Vue hanya bila perlu. Evaluasi: `docs/EVALUASI_FRONTEND.md` |
| A3' - Database uji | **SELESAI (dibuat kosong)** | `sekolah_cerdas_test` 0 tabel; koneksi utama tidak diubah |
| A4' - Migration additive | MENUNGGU PERSETUJUAN | Per migration, dijelaskan dulu |
| FASE 1 - Pengamanan & Pemetaan | **SELESAI** | `docs/PETA_APLIKASI.md` |
| FASE 2 - Fondasi Arsitektur | **SELESAI** | Route per area, controller per area, Form Request; 3 commit |
| FASE 3 - Akun & Otorisasi | BERJALAN (rancangan selesai) | Rancangan: `docs/FASE3_RANCANGAN_OTORISASI.md`; menunggu 6 keputusan |
| FASE 4 - Database | BELUM | Additive migration |
| FASE 5 - Modul | BELUM | Modul per domain |
| FASE 6 - Pengujian | BELUM | PHPUnit MySQL test DB |

## A1 - Git (SELESAI, 20/12/2026)

- Git portable (MinGit 2.56.1) di `laravel-tools\git` (tidak masuk repo, tidak mengubah sistem).
- Repo di `D:\sekolah-cerdas`, branch `main`.
- Identitas lokal repo: `Sekolah Cerdas Dev <dev@sekolah.local>` (bisa diganti pemilik).
- `.gitignore` mengecualikan: `.env`, `backups/`, `storage/uploads/`, `node_modules`, `vendor`, composer cache, `*.bak-*`, build Vite, PDF generated, folder Git portable.
- Commit awal: `6da4bb0` - 156 file, 0 file sensitif, working tree bersih.
- Verifikasi: `.env`, `laravel/.env`, `backups`, `storage/uploads`, `node_modules`, `vendor`, `composer.phar`, `ui-preview` semuanya terabaikan.

## FASE 0 - Project Audit (SELESAI)

- Laravel 12.77, PHP 8.2.12, MySQL 8.0.46, Node 26.13.1, Composer 2.11.4.
- Frontend saat ini Blade + CSS (belum Vue/Inertia), tidak ada `node_modules` Laravel.
- Database `sekolah_cerdas`: 22 tabel, 1.030 user (2 admin, 16 guru, 1.012 siswa), 2.358 nilai, 42 kelas, 13 tahun ajaran, 36 FK, InnoDB.
- Belum ada Git (kini sudah), belum ada modular monolith, RBAC tabel, Policies, test nyata.
- Catatan lengkap: `docs/AUDIT_FASE0.md`.

## Keputusan arah (revisi)

- Tidak ada proyek/database V2.
- V1 tetap proyek utama dan database aktif.
- Refactor, preserve, improve - bukan rewrite.

## Kebijakan pengujian (revisi 20/12/2026)

- Database utama `sekolah_cerdas` adalah **pusat pengembangan**: data hasil pengembangan, percobaan fitur, data dummy, dan hasil uji UI yang berguna tetap disimpan.
- **Tidak ada cleanup database utama** sampai ada persetujuan eksplisit.
- Pengujian mengutamakan **UI (browser)**: login lewat halaman, menu, tombol, formulir, simpan/edit/hapus, lalu cek tampilan + database.
- Uji command/HTTP buatan hanya bukti pendukung dan harus dijelaskan alasannya.
- Data uji diberi penanda `UJI-*` / `[UJI-*]` dan tidak dihapus otomatis.
- `sekolah_cerdas_test` hanya untuk PHPUnit/uji otomatis (skema tanpa data pribadi), bukan pengganti uji alur pengguna.
- Standar lengkap: `docs/STANDAR_PENGUJIAN.md`.

## FASE 3 - Akun & Otorisasi (rancangan selesai, menunggu persetujuan)

- Audit read-only: `users.role` enum (admin/teacher/student), 2 admin, 16 guru, 1.015 siswa, middleware `EnsureRole`, impersonation admin; tidak ada tabel role/permission.
- Rancangan lengkap di `docs/FASE3_RANCANGAN_OTORISASI.md`: Account Type, Role, Profession, Permission, Data Scope, matriks akses, usulan 8 tabel baru (aditif), migrasi kompatibel, rencana implementasi, dan rencana uji UI.
- Tidak ada database, akun, atau login yang diubah pada tahap ini.
- Menunggu keputusan: akun super admin pertama, daftar role, profesi awal, data scope, izin A4' batch 1, dan cakupan UI kelola role.

## Pekerjaan berikutnya

1. Menunggu pemeriksaan pemilik proyek atas hasil FASE 2 (lihat di bawah).
2. Setelah disetujui: FASE 3 - RBAC kompatibel (migration additive roles/permissions/user_roles, Policy, super admin vs admin sekolah).
3. FASE 4 - database additive bertahap (schools, account types, profiles, `school_id` nullable-backfill).
4. FASE 6 - PHPUnit aplikasi memakai `sekolah_cerdas_test`.

## FASE 2 - Fondasi Arsitektur (SELESAI, 20/12/2026)

Dikerjakan per grup, dengan pemeriksaan setelah tiap grup:

1. **Grup 1 - routes per area** (`34c4d7a`): `routes/web.php` dipecah menjadi `auth.php`, `admin.php`, `teacher.php`, `student.php`, `shared.php` dan dimuat lewat `bootstrap/app.php` (`then`). `phpunit.xml` diarahkan ke `sekolah_cerdas_test` (MySQL). Test contoh diperbaiki + `DatabaseSafetyTest`.
2. **Grup 2 - controller per area** (`e823ac4`): 19 controller dipindah ke `Auth/`, `Admin/`, `Teacher/`, `Student/`, `Shared/`; namespace dan import route diperbarui.
3. **Grup 3 - Form Request** (`187053e`): `StoreUserRequest`, `UpdateUserRequest`, `ResetUserPasswordRequest` untuk `UserController`.

Hasil verifikasi tiap grup:
- `route:list` tetap **77 route**, method/URI/name identik dengan sebelum refactor.
- `check-pages`: 25/25; `check-login`: 10/10; `check-admin`: 23/23; `check-auth`: 7/7; `check-pdf`: 6/6; `check-impersonation`: 7/7.
- `php artisan test`: 3 test lulus di database `sekolah_cerdas_test`.

Masalah yang ditemukan & diperbaiki: PowerShell `Set-Content -Encoding UTF8` menambah BOM dan salah escape backslash pada namespace; BOM dibersihkan dan namespace diperbaiki sebelum commit.

Catatan: skrip paritas membuat artefak uji (akun/daftar induk/sesi/audit) di database utama, sama seperti kebijakan sebelumnya. Artefak tidak dihapus tanpa persetujuan.
