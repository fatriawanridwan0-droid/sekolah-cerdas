# Rencana Implementasi - Sekolah Cerdas SIMS (Revisi V1 Refactor)

- Tanggal: 20 Desember 2026
- Dasar: keputusan revisi pemilik proyek (satu proyek V1, satu database aktif, refactor bertahap)
- Prinsip: **REFACTOR, PRESERVE, IMPROVE**
- Pembanding kondisi awal: `docs/AUDIT_FASE0.md` (tidak diubah)
- Arsitektur: `docs/ARSITEKTUR.md`
- Evaluasi frontend: `docs/EVALUASI_FRONTEND.md`

## Status Persetujuan

| Kode | Tindakan | Status | Risiko |
|---|---|---|---|
| A1 | Git init + `.gitignore` + commit awal | **DISETUJUI & SELESAI** (`6da4bb0`) | Rendah |
| A2 | Frontend Vue 3 + Inertia | **BELUM** - evaluasi selesai, menunggu pilihan A/B/C | Sedang |
| A3' | Database uji terpisah (`sekolah_cerdas_test`, tanpa data pribadi) | **BELUM** - rencana diajukan di bawah | Rendah |
| A4' | Migration additive (roles/permissions, schools, dll.) | **BELUM** - setiap migration dijelaskan sebelum dijalankan | Sedang |
| A5 | Peralihan auth lama (kolom role) ke RBAC | **BELUM** - setelah uji kompatibilitas | Tinggi |
| A6 | Pembersihan tabel/DB warisan (`user_sessions`, salinan DB) | **BELUM** - backup dulu | Sedang |

Tidak ada `migrate:fresh`, `db:wipe`, `DROP`, `TRUNCATE`, atau rename/hapus kolom berisi data tanpa persetujuan.

---

## FASE 1 - Pengamanan dan Pemetaan (Tahap 1)

**Tujuan:** titik pemulihan aman (selesai) + peta lengkap aplikasi sebelum refactor.

### 1. Git (SELESAI)
- `git init` di `D:\sekolah-cerdas`, branch `main`.
- Git portable (MinGit 2.56.1) di `laravel-tools\git` - tidak mengubah sistem.
- `.gitignore` dibuat: `.env`, `backups/`, `storage/uploads/`, `node_modules`, `vendor`, composer cache, `*.bak-*`, build, pdf generated, dll.
- Commit awal `6da4bb0` "Snapshot awal V1 sebelum refactoring (FASE 0 audit selesai)" - 156 file, 0 file sensitif, working tree bersih.

### 2. Dokumentasi kondisi database
- Inventaris 22 tabel + jumlah baris + foreign key + index.
- Tujuan tiap tabel dan relasinya.
- Pemetaan ke domain target (lihat `docs/ARSITEKTUR.md` bagian 6).
- Catatan data pribadi (users, student_registry, uploads) dan perlakuan backup.
- Output: bagian database di `docs/PETA_APLIKASI.md`.

### 3. Peta kode
- 19 controller + 1 model + 38 view Blade + `routes/web.php` + middleware + helper.
- Untuk setiap controller: route, halaman, tabel yang dibaca/ditulis, fitur.
- Output: tabel lengkap di `docs/PETA_APLIKASI.md`.

### 4. Inventaris fitur yang sudah berjalan
- Auth (login/logout/ganti password/register/reset).
- Admin: pengguna, daftar induk, kelas, mapel, penugasan, tahun ajaran, jadwal, pengumuman, laporan, rapor, kenaikan kelas, ekspor CSV.
- Guru: absensi, tugas, nilai, pengumpulan.
- Siswa: tugas, nilai, laporan, rapor PDF.
- PDF rapor & panduan, impersonation, audit log.

### 5. Daftar fitur belum selesai
- Modul belum ada: keuangan, sarpras, perpustakaan, BK, ekstrakurikuler, notifikasi.
- Domain belum ada: organisasi, kepegawaian, orang tua, multi-school, PAUD/TK/SMK.
- RBAC berbasis tabel, Policies, test otomatis.
- Edit/hapus modul tugas/nilai/absensi/pengguna yang belum lengkap.
- Porting seed/demo ke Artisan.

### Exit criteria FASE 1
- `docs/PETA_APLIKASI.md` lengkap dan akurat.
- Daftar fitur berjalan + belum selesai disetujui.
- Tidak ada perubahan kode fitur pada fase ini.

---

## FASE 2 - Fondasi Arsitektur Laravel (Tahap 2)

1. Tambah autoload `App\Modules\` di `composer.json` lalu `composer dump-autoload`.
2. Buat struktur `app/Modules` + service provider per modul.
3. Pindahkan modul **Core** lebih dulu: `User` model, `AuthController`, `AccountController`, `ImpersonationController`, helper `Audit`/`Csv`/`LegacyPassword` ke `Modules/Core` (atau tetap di `Support` bila lintas modul).
4. Pindahkan route Core ke `routes/modules/core.php`.
5. Form Request untuk validasi yang masih menumpuk di controller (bertahap).
6. Policy/Gate ditambahkan saat RBAC (FASE 3), bukan menduplikasi middleware.
7. Test: seluruh skrip paritas lama harus tetap lulus setelah pemindahan.

**Exit criteria:** aplikasi tetap identik dari sisi pengguna; test lama lulus; baru setelah itu modul berikutnya (Academics) diekstrak.

## FASE 3 - Akun dan Otorisasi (Tahap 3)

1. Migration additive: `roles`, `permissions`, `role_permissions`, `user_roles`.
2. Seeder: role dari data lama (`admin` → `admin_sekolah` + `super_admin` untuk akun yang ditunjuk, `teacher` → `guru`, `student` → `siswa`).
3. Kompatibilitas: login lama tetap memakai `users.role` sampai semua akun teruji.
4. Policies/Gates; matriks akses super admin vs admin.
5. Uji kompatibilitas login semua tipe akun lama sebelum peralihan.
6. UI kelola role/permission (super admin) dengan persetujuan.

**Exit criteria:** tidak ada akun lama yang gagal login; matriks akses teruji; super admin vs admin dibedakan di backend.

## FASE 4 - Penyempurnaan Database (Tahap 4)

Urutan:
1. `schools`, `school_profiles` + backfill sekolah default.
2. `account_types`, `user_account_types`, `user_profiles`.
3. `school_id` nullable pada tabel operasional → backfill → validasi → baru pertimbangkan NOT NULL.
4. Domain kepegawaian, organisasi, siswa, orang tua, akademik, keuangan, dll. bertahap.
5. Setiap migration: audit dampak, rollback, validasi sebelum/sesudah, persetujuan bila menyentuh data.

## FASE 5 - Pengembangan Modul (Tahap 5)

Setiap modul dikerjakan lengkap (backend + frontend + validasi + otorisasi + audit + test) sebelum dianggap selesai. Halaman lama tidak dihapus hanya karena arsitektur berubah.

## FASE 6 - Pengujian (Tahap 6)

- PHPUnit di database uji terpisah.
- Uji kompatibilitas akun lama.
- Uji data lama tetap terbaca.
- Uji regresi fitur lama.
- Uji RBAC baru.
- Uji modul baru tidak merusak modul lama.

---

## Rencana Database Uji (A3')

Usulan (menunggu persetujuan):
- Buat database kosong `sekolah_cerdas_test` (tanpa data pribadi).
- Muat skema dari `database/schema.sql` + tabel Laravel (`sessions`, `cache`, `cache_locks`) + tabel baru dari migration.
- Konfigurasi PHPUnit (`phpunit.xml`) memakai database ini, bukan SQLite, karena skema memakai fitur MySQL.
- Setiap test memakai `RefreshDatabase`/transaksi sehingga data uji tidak menumpuk.
- Tidak menyentuh `sekolah_cerdas`.

## Dampak File (rencana)

| Area | File | Tindakan |
|---|---|---|
| Controller | 19 file di `app/Http/Controllers` | Pemindahan bertahap per modul |
| Model | `app/Models/User.php` | Pindah ke Core, relasi ditambah |
| Route | `routes/web.php` | Dipecah per modul |
| View | 38 file Blade | Tetap dulu; dipindah per modul setelah route stabil |
| Support | `app/Support/{Audit,Csv,LegacyPassword,helpers}.php` | Dipertahankan/dipindah |
| Provider | `app/Providers/AppServiceProvider.php` | Rate limiter, binding modul |
| Konfigurasi | `composer.json`, `bootstrap/app.php`, `config/*` | Autoload modul, middleware alias |
| Database | `database/migrations/*` | Migration baru bertahap |
| Test | `tests/Feature`, `tests/Unit`, `phpunit.xml` | Test nyata + MySQL test DB |

## Dampak Tabel (rencana)

- **Dipertahankan:** users, classes, levels, subjects, academic_years, teaching_assignments, timetable, assignments, assignment_submissions, assignment_submission_versions, grades, attendance_sessions, attendance_records, announcements, student_registry, audit_logs, password_reset_tokens, sessions, cache, cache_locks, app_settings.
- **Perlu keputusan:** user_sessions (legacy), database salinan `sekolah_cerdas_laravel`.
- **Tabel baru bertahap:** roles, permissions, role_permissions, user_roles, schools, school_profiles, account_types, user_account_types, user_profiles, organizational_units, positions, professions, employees, employment_statuses, rank_grades, employee_positions, students, parents, parent_student_relations, academic_terms, curricula, classrooms, classroom_students, homeroom_assignments, assessments, report_cards, fee_types, student_invoices, payments, assets, books, extracurriculars, counseling_cases, notifications, school_events, login_histories, activity_logs, document_access_logs.

## Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Refactor memutus route/view lama | Aplikasi rusak | Per modul, test paritas setelah tiap pemindahan, commit Git |
| Migration menyentuh data | Data hilang | Backup, rollback, validasi, persetujuan |
| RBAC memblokir akun lama | Tidak bisa login | Kompatibilitas role lama + uji sebelum peralihan |
| Tabel/logika duplikat | Kebingungan | Audit dulu, jangan buat tabel baru jika sudah ada padanannya |
| Test DB mengganggu data V1 | Data tercemar | Database uji terpisah, tanpa data pribadi |
| Frontend rewrite | 38 halaman rusak | Tunggu evaluasi; hybrid bertahap |
| Tanpa version control sebelumnya | Tidak bisa rollback | Git sudah aktif |

## Standar Pengujian

Standar resmi: `docs/STANDAR_PENGUJIAN.md`.
- **UI-first**: bukti utama dari browser (login, menu, tombol, formulir, simpan/edit/hapus, reload, error handling).
- Database utama `sekolah_cerdas` adalah pusat pengembangan; data dummy berpenanda dipertahankan, tidak dibersihkan tanpa persetujuan.
- `sekolah_cerdas_test` hanya untuk PHPUnit/uji otomatis, bukan pengganti uji alur pengguna.
- Command/HTTP request buatan hanya bukti pendukung dan harus dijelaskan alasannya.
- Setiap fitur diperiksa: UI, tombol, validasi, backend, database, reload, error.

## Pelacakan

Semua progres dicatat di `docs/IMPLEMENTATION_PROGRESS.md` dan di-commit ke Git setiap tahap selesai.
