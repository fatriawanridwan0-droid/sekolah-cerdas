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
| FASE 3 - Akun & Otorisasi | BERJALAN (audit batch 2 selesai) | Batch 1 (8 tabel + seeder) selesai; audit Service/Scope/Gate menunggu persetujuan |
| FASE 4 - Database | BELUM | Additive migration |
| FASE 5 - Modul | BELUM | Modul per domain |
| FASE 6 - Pengujian | **SELESAI** | PHPUnit MySQL test DB: 85 test, 282 assertions lolos |
| TKT-20261224-001 - Turunan Profesi | **SELESAI** | 6 tabel + kolom profesi + enum parent + service nomor + popup & KK + 3 skrip uji DB 2.0 (17/17 lolos) |
| Rancangan 2.0 `si_sekolah` | **SELESAI (struktur DB + modul web dasar)** | 43 tabel, 11 trigger, 2 prosedur, 4 view, seed master; koneksi sekunder; halaman `/admin/si-sekolah` (ringkasan + kelola kode undangan, tagihan, pembayaran via `sp_validasi_pembayaran`); test `SiSekolahStructureTest` & `SiSekolahModuleTest` |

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

## FASE 3 - Akun & Otorisasi (rancangan revisi, menunggu persetujuan)

- Audit read-only: `users.role` enum (admin/teacher/student), 2 admin, 16 guru, 1.015 siswa, middleware `EnsureRole`, impersonation admin; tidak ada tabel role/permission.
- Rancangan lengkap: `docs/FASE3_RANCANGAN_OTORISASI.md` (Account Type, Role, Profession, Permission, Data Scope, matriks akses, 8 tabel baru aditif, migrasi kompatibel, rencana uji UI).
- Revisi 20/12: profesi dikelola lewat UI, definisi data scope diperjelas, dan relasi orang tua-anak dinyatakan belum tercakup 8 tabel (akses anak ditunda sampai verifikasi ada).
- **Inventaris seluruh akun** dibuat sebagai baseline: Excel 8 sheet di folder lokal `laporan/` (tidak di-commit karena berisi data pribadi). Validasi: **1.033 akun, 1.033 ID unik, jumlah per role cocok dengan database**.
  - 2 admin, 16 guru, 1.015 siswa.
  - 42 akun perlu diverifikasi: 30 tanpa `created_by`, 12 guru tanpa penugasan mengajar.
  - Kandidat Super Admin dari UI: `ADMIN001` (id 1) atau `admin` (id 15) - rekomendasi `ADMIN001` = super_admin, `admin` = admin_sekolah, menunggu konfirmasi.
- Tidak ada database, akun, login, atau middleware yang diubah pada tahap ini.

## FASE 3 - Implementasi batch 1 (SELESAI, 20/12/2026)

Persetujuan A4' diberikan. Yang dijalankan:

- **8 migration aditif** di `database/migrations/fase3/` (account_types, professions, roles, permissions, user_account_types, user_professions, role_permissions, user_roles). Tidak ada tabel lama diubah.
- **Seeder** `Fase3AuthSeeder` dijalankan 2x (idempoten): 4 account types, 12 profesi, 14 role, 6 permission, 13 role-permission, 1.033 user_account_types, 1.033 user_professions, 1.037 user_roles.
- **Pemetaan akun:** `ADMIN001` → `super_admin`; `admin` → `admin_sekolah`; 16 guru → `guru` (4 wali kelas juga `wali_kelas`); 1.015 siswa → `siswa`.
- **Verifikasi:**
  - 1.033 akun lama utuh, 1.033 identifier unik, distribusi role lama tetap (2 admin / 16 guru / 1.015 siswa).
  - Checksum **22 tabel lama identik** dengan sebelum migration (0 berubah).
  - Total tabel sekarang 31 = 22 lama + 8 baru + `migrations`.
  - 9 foreign key pada 8 tabel baru.
  - Login lama tetap 10/10 (pemeriksaan pendukung; UI tidak diubah).
- **Rollback:** `php artisan migrate:rollback --path=database/migrations/fase3 --force` (menghapus 8 tabel baru; data lama tidak tersentuh).
- **Catatan:** `migrations` dibuat Laravel. Migration bawaan di `database/migrations` **jangan dijalankan** karena akan bentrok dengan skema lama.

Belum dikerjakan (menunggu persetujuan baru): Service, Data Scope, Gate/Policy, UI Role/Permission, perubahan login/middleware.

## FASE 3 - Audit batch 2 (SELESAI, read-only)

- Dokumen: `docs/FASE3_AUDIT_BATCH2.md` (8 output: diagram, rancangan Service, Data Scope, Gate/Policy, daftar file, risiko, strategi uji, rekomendasi bertahap).
- Temuan penting:
  - F1 (Tinggi): admin mana pun bisa "Masuk sebagai" akun admin lain, termasuk Super Admin.
  - F2 (Tinggi): Admin Sekolah bisa menonaktifkan/mereset/mengedit akun Super Admin.
  - F2b (Sedang): tidak ada batas reset password akun sendiri.
  - F3: middleware hanya memakai `users.role` (RBAC belum ditegakkan) - sesuai rencana.
  - F5: `school` scope belum bisa menegakkan `school_id` (belum ada kolom).
- Tidak ada kode, middleware, UI, login, atau database yang diubah.
- Menunggu keputusan: langkah 2.1 (Service), 2.2 (Gate/Policy), dan perbaikan F1/F2/F2b.

## FASE 3 - RBAC lanjutan (21/12/2026)

- Middleware `permission:` diterapkan pada grup route admin/guru/siswa (berdampingan dengan middleware role lama selama transisi).
- Registri permission diperluas: **62 permission**, **104 pemetaan role-permission** (`Fase3PermissionMatrixSeeder`, idempoten).
- UI Super Admin dibuat: `/admin/roles` (daftar/tambah/edit permission), `/admin/professions` (tambah/edit/nonaktifkan/hapus terkontrol). Tautan hanya tampil bila `@can` mengizinkan.
- `Gate::before` disederhanakan: keputusan permission resmi sepenuhnya dari `PermissionService`; ability tidak dikenal dan typo method Policy ditolak.
- Skema RBAC dimuat ke `sekolah_cerdas_test` agar feature test memakai tabel asli; database utama tetap 31 tabel dan 1.033 akun.
- Hasil uji: **PHPUnit 56 lulus (160 assertion)**; HTTP: `check-pages` 28/28, `check-login` 10/10, `check-admin` 23/23, `check-pdf` 6/6, `check-impersonation` 7/7.
- Commit: `9b34ba9`.
- Catatan: uji interaksi UI di browser belum dapat dilakukan pada sesi ini karena tool browser tidak tersedia; UI diverifikasi lewat HTML hasil render dan skrip HTTP.

## FASE 3 - Izin per fitur di route guru & siswa (21/12/2026)

- Route guru dan siswa tidak lagi hanya memakai gerbang modul (`teacher.access` / `student.access`); setiap route kini punya izin fiturnya sendiri dari registri 62 permission. `role:` legacy dan gerbang modul tetap berdampingan selama transisi.
- Middleware `permission:` menerima beberapa izin dipisah koma = cukup salah satu (`attendance.create,attendance.update`, `grades.create,grades.update`).
- Peta izin route:
  - Guru: `/teacher` -> `teacher.access`; `GET /teacher/attendance/{classId}` -> `attendance.view`; `POST /teacher/attendance/{classId}` -> `attendance.create,attendance.update`; `POST /teacher/attendance/{classId}/delete` -> `attendance.delete`; `GET /teacher/assignments` -> `assignments.view`; `POST /teacher/assignments` -> `assignments.create`; `POST /teacher/assignments/{id}/delete` -> `assignments.delete`; `GET /teacher/gradebook` -> `grades.view`; `POST /teacher/gradebook` -> `grades.create,grades.update`; `GET /teacher/submissions` dan `POST /teacher/submissions/{id}/grade` -> `submissions.grade`.
  - Siswa: `/student` -> `student.access`; `GET /student/assignments` dan `GET /student/assignments/{id}/history` -> `assignments.view`; `POST /student/assignments/{id}/submit` -> `assignments.submit`; `GET /student/grades` -> `grades.view`; `GET /student/report` dan `GET /student/report/print` -> `report_cards.view`; `GET /student/report/pdf` -> `report_cards.export_pdf`.
- Tes baru `tests/Feature/Access/TeacherStudentRoutePermissionTest.php` (6 tes) dan mock `TeacherPolicyWiringTest` disesuaikan ke izin per fitur.
- Hasil uji di lingkungan uji (PHP 8.4 + MariaDB 11.4, skema `database/schema.sql` + migrasi fase3): **PHPUnit 71 lulus (206 assertion)**.
- Catatan: uji dijalankan di MariaDB, bukan MySQL 8 produksi; belum diuji di MySQL 8.

## FASE 3 - Role terbatas untuk pembatasan per pengguna (21/12/2026)

- Menambah 5 role terbatas baru lewat seeder `Fase3LimitedRolesSeeder` (idempoten). **Role bawaan tidak ditambah izin otomatis**; role lama (guru, wali_kelas, guru_bk, siswa) tidak disentuh.
- Seeder hanya membuat role bila belum ada. Izin awal diberikan sekali saat role dibuat; sesudah itu diatur **manual** oleh Super Admin lewat `/admin/roles` → Edit. Menjalankan ulang seeder tidak menimpa perubahan manual.
- Penugasan role ke pengguna tetap **manual per pengguna** lewat `/admin/users/{id}/edit` (hanya Super Admin, izin `system.roles.manage`).
- Daftar role terbatas dan izin awalnya:

| Role | Nama | data_scope | Izin awal |
|---|---|---|---|
| `guru_absensi` | Guru Absensi | assigned | `teacher.access`, `attendance.view`, `attendance.create`, `attendance.update` |
| `guru_tugas` | Guru Tugas | assigned | `teacher.access`, `assignments.view/create/update/delete`, `submissions.grade` |
| `guru_nilai` | Guru Nilai | assigned | `teacher.access`, `grades.view/create/update` |
| `siswa_tugas` | Siswa Tugas | own | `student.access`, `assignments.view`, `assignments.submit` |
| `siswa_rapor` | Siswa Rapor | own | `student.access`, `grades.view`, `report_cards.view`, `report_cards.export_pdf` |

- Cara pasang: `php artisan db:seed --class=Fase3LimitedRolesSeeder --force` (setelah `Fase3PermissionMatrixSeeder`), lalu atur centang izin di `/admin/roles` dan tetapkan role ke pengguna di `/admin/users/{id}/edit`.
- Tes baru `tests/Feature/Access/LimitedRolesTest.php` (6 tes): seeder tidak menambah izin ke role bawaan, perubahan manual tidak ditimpa saat seeder dijalankan ulang, guru_absensi/guru_tugas/guru_nilai terpisah aksesnya, siswa_tugas/siswa_rapor terpisah aksesnya, Super Admin bisa mengubah izin role terbatas lewat `/admin/roles/{id}/edit`.
- Hasil uji di lingkungan uji (PHP 8.4 + MariaDB 11.4): **PHPUnit 77 lulus (239 assertion)**.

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
