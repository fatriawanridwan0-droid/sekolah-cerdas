# Peta Aplikasi - Sekolah Cerdas V1

- Tanggal: 20 Desember 2026
- Sifat: read-only (tidak ada kode/database utama yang diubah)
- Tujuan: mengetahui apa yang sudah ada, apa yang belum selesai, dan apa yang perlu disesuaikan.
- Pembanding kondisi awal: `docs/AUDIT_FASE0.md`

## 1. Ringkasan

Aplikasi berjalan: Laravel 12.77 + PHP 8.2.12 + MySQL 8.0.46 + Blade + CSS.
Database: `sekolah_cerdas` (22 tabel). Frontend: Blade + JavaScript kecil (A2 = hybrid bertahap).
Database uji terpisah sudah dibuat **kosong**: `sekolah_cerdas_test` (0 tabel, koneksi utama tidak diubah).

## 2. Kondisi database

### 2.1 Inventaris tabel

| Tabel | Baris | Kolom | Index | FK | Fungsi |
|---|---:|---:|---:|---:|---|
| `users` | 1.030 | 13 | 6 | 2 | Akun login (admin/guru/siswa), kolom `role`, `class_id` untuk siswa |
| `classes` | 42 | 8 | 4 | 3 | Rombel per tahun ajaran, jenjang, wali kelas |
| `levels` | 3 | 3 | 2 | 0 | Jenjang SD/SMP/SMA |
| `subjects` | 21 | 5 | 3 | 1 | Mata pelajaran per jenjang |
| `academic_years` | 13 | 6 | 3 | 0 | Tahun ajaran + penanda aktif |
| `teaching_assignments` | 102 | 5 | 4 | 3 | Penugasan guru-kelas-mapel |
| `timetable` | 102 | 6 | 3 | 1 | Jadwal per penugasan |
| `assignments` | 74 | 11 | 4 | 3 | Tugas/PR |
| `assignment_submissions` | 11 | 11 | 4 | 3 | Pengumpulan tugas (unik per tugas+siswa) |
| `assignment_submission_versions` | 1 | 12 | 4 | 3 | Riwayat versi pengumpulan |
| `grades` | 2.358 | 12 | 5 | 4 | Nilai komponen penilaian |
| `attendance_sessions` | 34 | 8 | 5 | 3 | Sesi absensi per kelas/mapel/guru/tanggal |
| `attendance_records` | 1.043 | 9 | 4 | 3 | Kehadiran per siswa |
| `announcements` | 27 | 7 | 4 | 2 | Pengumuman sekolah/kelas |
| `student_registry` | 1.012 | 9 | 5 | 3 | Daftar induk untuk aktivasi akun siswa |
| `audit_logs` | 397 | 8 | 3 | 1 | Jejak audit aksi penting |
| `password_reset_tokens` | 18 | 6 | 4 | 1 | Token reset password |
| `sessions` | 22 | 6 | 3 | 0 | Sesi login Laravel (database) |
| `cache` | 2 | 3 | 1 | 0 | Cache Laravel (rate limiter) |
| `cache_locks` | 0 | 3 | 1 | 0 | Lock cache Laravel |
| `user_sessions` | 181 | 3 | 1 | 0 | **Warisan Node/Express**, tidak dipakai |
| `app_settings` | 0 | 3 | 1 | 0 | Belum dipakai |

Total: 36 foreign key, semua InnoDB.

### 2.2 Pemetaan foreign key utama

```text
users.class_id -> classes.id (SET NULL)
users.created_by -> users.id (SET NULL)
classes.level_id -> levels.id
classes.academic_year_id -> academic_years.id
classes.homeroom_teacher_id -> users.id (SET NULL)
subjects.level_id -> levels.id (SET NULL)
teaching_assignments.{teacher_id,class_id,subject_id} -> users/classes/subjects (CASCADE)
timetable.teaching_assignment_id -> teaching_assignments.id (CASCADE)
assignments.{class_id,subject_id,teacher_id} -> classes/subjects/users
assignment_submissions.assignment_id -> assignments.id (CASCADE)
assignment_submissions.student_id -> users.id (CASCADE)
assignment_submission_versions.submission_id -> assignment_submissions.id (CASCADE)
grades.{class_id,subject_id,student_id,teacher_id} -> classes/subjects/users
attendance_sessions.{class_id,subject_id,teacher_id} -> classes/subjects/users
attendance_records.{session_id,student_id} -> attendance_sessions/users
student_registry.{class_id,claimed_user_id,created_by} -> classes/users
announcements.{class_id,created_by} -> classes/users
audit_logs.actor_id -> users.id (SET NULL)
password_reset_tokens.user_id -> users.id (CASCADE)
```

### 2.3 Pemetaan ke domain target

| Domain target | Tabel yang sudah ada | Yang belum ada |
|---|---|---|
| Core | users, app_settings | schools, school_profiles, account_types, user_profiles |
| Authorization | (kolom `users.role`) | roles, permissions, role_permissions, user_roles |
| Organization | - | semua |
| Human Resources | (guru di users) | semua |
| Students | users (siswa), student_registry | students, profiles, enrollments, status, mutasi, dokumen |
| Parents | - | semua |
| Academics | levels, academic_years, subjects, classes, teaching_assignments, timetable | terms, curricula, classrooms, homeroom_assignments, materials |
| Assessment | assignments, submissions (+versi), grades | assessments, components, report_cards |
| Attendance | attendance_sessions, attendance_records | attendance_reasons |
| Communication | announcements | notifications, events |
| Finance/Facilities/Library/Counseling/Extracurricular | - | semua |
| Audit | audit_logs | activity_logs, login_histories, document_access_logs |
| Infrastruktur | sessions, cache, cache_locks, password_reset_tokens | - |

## 3. Peta kode

### 3.1 Controller (19 file)

| Controller | Route/area | Fungsi |
|---|---|---|
| `AdminController` | `/admin` | Dashboard statistik |
| `AuthController` | `/login`, `/register`, `/forgot-password`, `/reset-password` | Auth + aktivasi + reset |
| `AccountController` | `/account/change-password` | Ganti password |
| `UserController` | `/admin/users*` | Daftar/filter/CSV/edit/toggle/reset password |
| `RosterController` | `/admin/roster*` | Daftar induk, tambah, CSV |
| `SchoolClassController` | `/admin/classes*` | Kelas: daftar/tambah/edit/hapus |
| `SubjectController` | `/admin/subjects*` | Mapel: daftar/tambah/edit/hapus |
| `TeachingAssignmentController` | `/admin/teaching-assignments` | Penugasan guru |
| `AcademicYearController` | `/admin/academic-years*` | Tahun ajaran + aktivasi |
| `PromotionController` | `/admin/promotion*` | Kenaikan kelas, rollover, tinggal kelas |
| `TimetableController` | `/admin/timetable` | Jadwal + tolak bentrok |
| `AnnouncementController` | `/admin/announcements*` | Pengumuman CRUD |
| `ReportController` | `/admin/reports`, `/admin/users/{id}/report(/pdf)` | Laporan + rapor |
| `TeacherController` | `/teacher*` | Dashboard, absensi, tugas, nilai, pengumpulan |
| `StudentController` | `/student*` | Dashboard, tugas, submit, riwayat, nilai, laporan, rapor |
| `FileController` | `/files/{filename}` | Unduh lampiran ber-otorisasi |
| `GuideController` | `/guide/pdf` | Panduan aplikasi PDF |
| `ImpersonationController` | `/impersonate*` | "Masuk sebagai" admin |
| `Controller` | - | Base controller |

### 3.2 Model
- `app/Models/User.php` (satu-satunya model Eloquent, memetakan `users` legacy).

### 3.3 View (38 file Blade)

| Area | Jumlah | File |
|---|---:|---|
| Admin | 15 | dashboard, users (index/edit), roster, classes (index/edit), subjects (index/edit), teaching-assignments, academic-years, promotion, timetable, announcements (index/edit), reports |
| Auth | 5 | login, register, forgot, reset, change-password |
| Guru | 5 | dashboard, attendance, assignments, gradebook, submissions |
| Siswa | 5 | dashboard, assignments, grades, report, submission-history |
| Rapor/PDF | 2 | reports/student-report, reports/student-report-pdf |
| Panduan | 1 | docs/panduan-pdf |
| Error | 2 | 403, 404 |
| Layout/partial | 2 | layouts/app, partials/pagination |
| Lain | 1 | welcome |

### 3.4 Middleware, provider, support
- Middleware: `EnsureRole` (alias `role`).
- Provider: `AppServiceProvider` (rate limiter `auth`).
- Support: `Audit`, `Csv`, `LegacyPassword`, `helpers` (format tanggal).

### 3.5 Route
- Semua route di `routes/web.php` (auth, admin, guru, siswa, file, panduan, impersonation).

### 3.6 Test
- `tests/TestCase.php`, `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php` (bawaan, belum menguji aplikasi).
- `phpunit.xml` masih memakai SQLite in-memory.
- Skrip paritas HTTP di `laravel-tools`: `check-login.js`, `check-admin.js`, `check-app.js`, `check-auth.js`, `check-promotion.js`, `check-pdf.js`, `check-impersonation.js`.

## 4. Fitur yang sudah berjalan

- Auth: login, logout, ganti password, aktivasi siswa, lupa/reset password, rate limit, audit login.
- Role akses: admin, guru, siswa; admin "Masuk sebagai" akun lain.
- Admin: dashboard, pengguna (filter/paginasi/CSV/edit/toggle/reset), daftar induk (filter/paginasi/CSV/tambah), kelas, mapel, penugasan, tahun ajaran, kenaikan kelas/rollover, jadwal, pengumuman, laporan, rapor HTML/PDF.
- Guru: dashboard, absensi (simpan/update/hapus), tugas (buat/hapus), buku nilai (upsert), pengumpulan (nilai), pengumuman di dashboard.
- Siswa: dashboard, tugas (kirim/ulang + riwayat versi + lampiran), nilai, laporan, rapor cetak/PDF.
- File lampiran ber-otorisasi (termasuk versi lama).
- PDF: rapor siswa/admin + panduan aplikasi.
- Audit log aksi penting.

## 5. Fitur yang belum selesai / belum ada

1. Domain belum ada: organisasi, kepegawaian, orang tua, keuangan, sarpras, perpustakaan, BK, ekstrakurikuler, notifikasi, event.
2. RBAC berbasis tabel, Policies/Gates, dan pemisahan resmi super admin vs admin sekolah (saat ini masih `role` enum + middleware).
3. Multi-school (`schools`, `school_id`).
4. Jenjang PAUD/TK/SMK (sekarang hanya SD/SMP/SMA).
5. Edit/hapus modul tugas/nilai/absensi/pengguna belum lengkap (sebagian baru bisa tambah/hapus terbatas).
6. Portal orang tua.
7. Automated test aplikasi (PHPUnit) dan database uji yang terisi skema.
8. Hybrid Vue (A2=C) belum disiapkan; belum ada `npm install`/Vite untuk aplikasi.
9. Porting seed/demo Node ke Artisan.
10. SMTP reset password belum aktif.
11. Ekspor laporan masih terbatas (CSV pengguna/daftar induk).

## 6. Catatan duplikasi / warisan

- `user_sessions` (Node) tidak dipakai lagi; `sessions` (Laravel) yang aktif. Jangan dihapus tanpa persetujuan.
- Database salinan `sekolah_cerdas_laravel` masih ada sebagai rollback; jangan dihapus tanpa persetujuan.
- `app_settings` kosong, bisa jadi cikal bakal `school_settings` (perlu persetujuan migration).
- Dua akun admin pernah berbagi email; sudah diperbaiki (email ADMIN001 dipisah, unique index terpasang).
- `docs-AUDIT_FASE0.md` dan laporan lama tetap sebagai catatan sejarah.

## 7. Rekomendasi Struktur Laravel Target

Mengikuti konvensi Laravel (bukan framework baru di dalam Laravel):

```text
app/
  Http/
    Controllers/
      Auth/            AuthController, AccountController
      Admin/           AdminController, UserController, RosterController,
                       SchoolClassController, SubjectController, TeachingAssignmentController,
                       AcademicYearController, PromotionController, TimetableController,
                       AnnouncementController, ReportController
      Teacher/         TeacherController
      Student/         StudentController
      Shared/          FileController, GuideController, ImpersonationController
    Requests/
      Admin/  Teacher/  Student/  Auth/
    Middleware/        EnsureRole
  Models/              User + model domain bertahap
  Policies/            UserPolicy, SchoolPolicy, ... (FASE 3)
  Services/            business logic yang dipakai ulang
  Actions/             aksi satu tujuan (bila perlu)
  Support/             Audit, Csv, LegacyPassword, helpers
  Providers/           AppServiceProvider
routes/
  web.php              entry
  auth.php             login/register/reset
  admin.php            /admin
  teacher.php          /teacher
  student.php          /student
  shared.php           /files, /guide, /impersonate
resources/views/       Blade tetap (A2 = C), dikelompokkan per area
resources/js/          JavaScript; Vue hanya bila dibutuhkan
database/migrations/   migration additive bertahap
tests/Feature/         test per area
tests/Unit/
```

Prinsip: gunakan fitur Laravel (Route, Policy, Gate, Form Request, Eloquent, Service Container) dan kelompokkan per domain dengan folder/namespace - tanpa membuat sistem modul/route/provider sendiri.

## 8. Tahapan perbaikan (usulan)

1. **Pemetaan (FASE 1, selesai)** - dokumen ini.
2. **Struktur rendah risiko (FASE 2)** - pecah `routes/web.php` per area, kelompokkan controller per folder, tambah Form Request untuk controller terbesar, tetap Blade. Test paritas dijalankan setelah tiap langkah.
3. **RBAC kompatibel (FASE 3)** - tabel roles/permissions/user_roles additive, Policies, super admin vs admin, login lama tetap jalan (A5 setelah uji).
4. **Database bertahap (FASE 4)** - schools/account types/profiles, lalu `school_id` nullable-backfill, lalu domain kepegawaian/siswa/orang tua (A4' per batch).
5. **Modul baru (FASE 5)** - satu per satu lengkap dengan test.
6. **Pengujian menyeluruh (FASE 6)** - PHPUnit dengan `sekolah_cerdas_test` (setelah skema dimuat, dengan persetujuan).

## 9. Butuh persetujuan berikutnya

- Memuat skema ke `sekolah_cerdas_test` + mengatur `phpunit.xml` (mengubah konfigurasi test, bukan koneksi utama).
- FASE 2: memecah route & mengelompokkan controller (memindahkan file, tanpa mengubah perilaku).
- A4': batch migration pertama (roles/permissions) setelah rancangan disetujui.
