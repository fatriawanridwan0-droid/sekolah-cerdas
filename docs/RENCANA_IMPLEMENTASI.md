# Rencana Implementasi - Sekolah Cerdas SIMS

- Tanggal: 20 Desember 2026
- Berdasarkan: `docs/AUDIT_FASE0.md` dan `docs/ARSITEKTUR.md`
- Target: Laravel + Vue 3 (JavaScript) + Inertia.js + Vite + MySQL, Modular Monolith

## Prinsip pengerjaan

1. Aplikasi yang berjalan (`sekolah_cerdas`, port 8081) tidak diubah sampai sistem baru siap.
2. Sistem baru dibangun di database terpisah `sekolah_cerdas_v2`.
3. Setiap fase harus punya migration, backend, authorization, frontend, validasi, audit, dan automated test sebelum dinyatakan selesai.
4. Progress dicatat di `docs/IMPLEMENTATION_PROGRESS.md`.
5. Tindakan berisiko menunggu persetujuan (lihat bagian Approval Gates).

## Approval Gates

| # | Tindakan | Alasan | Risiko | Status |
|---|---|---|---|---|
| A1 | `git init` + commit awal | Belum ada version control | Rendah (hanya menambah `.git`) | Menunggu persetujuan |
| A2 | Pasang `inertiajs/inertia-laravel`, `@inertiajs/vue3`, `vue`, jalankan `npm install` | Frontend target wajib Vue+Inertia | Sedang (mengubah frontend) | Menunggu persetujuan |
| A3 | Buat database `sekolah_cerdas_v2` dan `sekolah_cerdas_test` | Bangun sistem baru tanpa menyentuh data berjalan | Rendah-sedang (database baru) | Menunggu persetujuan |
| A4 | Migration skema domain baru di `v2` | Skema target ~100 tabel | Sedang (di DB terpisah, bukan produksi) | Menunggu persetujuan |
| A5 | Ganti sistem auth/role di aplikasi baru | Kewenangan inti | Tinggi bila di aplikasi berjalan; rendah di v2 | Menunggu persetujuan |
| A6 | Cutover ke database utama + pensiunkan aplikasi lama | Perubahan produksi | Tinggi | Nanti, setelah paritas |

Tanpa persetujuan A1-A4, pekerjaan yang dapat dilakukan hanya dokumentasi dan analisis (read-only).

---

## FASE 1 - Architecture Foundation

**Tujuan:** fondasi Laravel + Vue/Inertia + modular + sekolah + account types + auth berjalan.

Tugas:
1. `git init` dan commit awal (A1).
2. Pasang Inertia + Vue 3 + Vite, konfigurasi `resources/js/app.js`, `vite.config.js` (A2).
3. Buat struktur `app/Modules/*` + service provider per modul.
4. Buat database `sekolah_cerdas_v2` dan konfigurasi `.env.v2` / koneksi `v2` (A3).
5. Migration Core: `schools`, `school_profiles`, `school_settings`, `account_types`, `user_account_types`, `users`, `user_profiles`.
6. Seeder: satu sekolah demo, account types (pegawai, siswa, orang tua, eksternal), super admin, admin sekolah.
7. Auth: login/logout/change password memakai `users` baru, session database, rate limit.
8. Layout Vue dasar (`AppLayout`, `GuestLayout`), halaman login, dashboard placeholder yang terhubung.
9. Test: login sukses/gagal, role redirect, CSRF, rate limit.

**Exit criteria:** `npm run build` sukses; login berfungsi; test FASE 1 lulus; tidak ada dummy UI.

## FASE 2 - Security Foundation

**Tujuan:** RBAC, Policies, Gates, batas super admin vs admin sekolah, audit.

Tugas:
1. Migration `roles`, `permissions`, `role_permissions`, `user_roles`.
2. Seeder role awal + permission dasar.
3. `RolePolicy`, `UserPolicy`, `SchoolPolicy`; Gate `manage-global`, `manage-school`, `access-all-modules`.
4. Middleware `EnsureRole`, `EnsureSchoolScope`; global scope `school_id`.
5. `audit_logs`, `login_histories`; helper audit.
6. Vue: halaman kelola role/permission (khusus super admin), halaman pengguna dengan aksi sesuai policy.
7. Test matriks akses: super admin, admin sekolah, guru, siswa; lintas sekolah ditolak.

**Exit criteria:** matriks akses teruji; admin sekolah tidak bisa mengelola role global; super admin penuh.

## FASE 3 - Organization & HR

Tugas:
1. Migration organisasi: `organizational_units`, `positions`, `professions`, `position_professions`, `position_levels`, `position_hierarchies`, `organizational_members`, `employee_positions`.
2. Migration kepegawaian: `employees`, `employment_statuses`, `employee_employments`, `employee_education`, `employee_certifications`, `functional_position_levels`, `employee_functional_positions`, `rank_grades`, `employee_rank_histories`, `employee_documents`, `employee_contracts`, `employee_work_histories`.
3. Seeder master: status kepegawaian (PNS, PPPK, GTY, GTT, tendik, kontrak, honorer), profesi, pangkat/golongan.
4. CRUD organisasi + hierarki (configurable, tanpa hardcode).
5. CRUD pegawai: profil, status kepegawaian, riwayat, penugasan ganda, dokumen.
6. Vue pages + form + tabel + filter.
7. Policies: admin sekolah mengelola sekolahnya; super admin semua.
8. Test: satu pegawai punya 3 penugasan; pangkat terpisah dari jabatan; riwayat tersimpan.

## FASE 4 - Student & Parent

Tugas:
1. Migration siswa: `students`, `student_profiles`, `student_statuses`, `student_status_histories`, `student_enrollments`, `student_documents`, `student_achievements`, `student_violations`, `student_transfers`.
2. Migration orang tua: `parents`, `parent_profiles`, `guardian_types`, `parent_student_relations`, `parent_permissions`, `parent_verifications`, `emergency_contacts`.
3. Impor data lama dari `student_registry` + `users` (idempoten, tervalidasi).
4. CRUD siswa (status, mutasi, dokumen) dan orang tua (relasi, verifikasi).
5. Vue pages + Policy akses (siswa milik sendiri, orang tua hanya anak terverifikasi).
6. Test relasi keluarga, mutasi, pembatasan akses.

## FASE 5 - Academic Foundation

Tugas:
1. Migration jenjang/tingkat: `school_levels` (PAUD, TK, SD, SMP, SMA, SMK), `school_level_grades`, `school_level_settings`.
2. `academic_years`, `academic_terms`, `curricula`, `subjects`, `curriculum_subjects`.
3. `classrooms`, `classroom_students`, `classroom_teachers`, `homeroom_assignments`, `teaching_assignments`, `class_schedules`, `lesson_materials`.
4. Migrasi data kelas/mapel/tahun ajaran lama.
5. Vue pages admin akademik; Policy berbasis sekolah/penugasan.
6. Test: rombel, wali kelas, guru mapel, jadwal bentrok ditolak.

## FASE 6 - Academic Operations

Tugas:
1. `assignments`, `assignment_submissions` (riwayat versi).
2. `assessments`, `assessment_components`, `student_grades`, `report_cards`, `report_card_details`.
3. `attendance_sessions`, `attendance_records`, `attendance_reasons`.
4. Vue pages guru/siswa; akses sesuai penugasan/kelas.
5. PDF rapor (dompdf) + validasi.
6. Test end-to-end absensi, nilai, tugas, rapor.

## FASE 7 - Supporting Modules

Tugas per modul (dikerjakan bertahap, masing-masing dengan test):
- Keuangan: `fee_types`, `student_invoices`, `payments`, `payment_details`.
- Sarpras: `assets`, `asset_categories`, `asset_assignments`, `asset_maintenance`.
- Perpustakaan: `books`, `book_copies`, `book_loans`, `book_returns`.
- BK: `counseling_cases`, `counseling_sessions`, `counseling_notes` (akses khusus).
- Ekstrakurikuler: `extracurriculars`, `extracurricular_members`.
- Komunikasi: `announcements`, `notifications`, `school_events`.

## FASE 8 - Reporting & Quality

1. Dashboard sesuai role (data nyata).
2. Laporan akademik/keuangan/kepegawaian + ekspor CSV/PDF.
3. Audit viewer, login history, document access log.
4. Uji integrasi, uji keamanan (akses lintas sekolah, CSRF, upload, rate limit).
5. Optimasi query (index, pagination, eager loading).
6. Dokumentasi akhir + panduan pengguna.
7. Persiapan cutover (persetujuan A6).

---

## Strategi Pengujian

- PHPUnit Feature test per modul dengan database `sekolah_cerdas_test` (MySQL, bukan SQLite).
- Setiap fitur: minimal test sukses, gagal validasi, dan akses ditolak.
- Uji lintas sekolah pada modul school-scoped.
- Uji role matrix untuk setiap halaman kritis.
- Skrip paritas HTTP lama hanya sebagai pembanding sementara.

## Pelacakan Progress

Diperbarui setiap fase di `docs/IMPLEMENTATION_PROGRESS.md`:
- Status fase.
- File/migration yang dibuat.
- Dependency yang ditambahkan.
- Testing dan hasil.
- Risiko dan sisa pekerjaan.
