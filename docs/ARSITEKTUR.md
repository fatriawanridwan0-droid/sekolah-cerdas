# Arsitektur Target - Sekolah Cerdas SIMS

- Status: rancangan resmi FASE 0
- Baseline: Laravel + Vue 3 (JavaScript) + Inertia.js + Vite + MySQL + Eloquent
- Gaya arsitektur: Modular Monolith

## 1. Prinsip

1. **Satu backend Laravel** sebagai pusat business logic. Tidak ada backend terpisah.
2. **Modular Monolith**: kode dipisah per domain bisnis, tetapi tetap satu aplikasi dan satu database.
3. **School-scoped data**: setiap data operasional memiliki batas sekolah (`school_id`) yang jelas.
4. **Satu orang, satu akun**: satu orang dapat memiliki banyak peran/penugasan tanpa membuat akun login ganda.
5. **Otorisasi di backend**: Policy, Gate, middleware, dan query wajib menegakkan batas akses; menyembunyikan menu bukan pengamanan.
6. **Riwayat tidak dihapus**: data akademik, kepegawaian, dan transaksi penting memakai soft delete/riwayat.
7. **Tidak ada UI palsu**: setiap menu/tombol terhubung ke fungsi nyata; modul yang belum selesai ditandai jujur.

## 2. Teknologi

| Lapisan | Pilihan |
|---|---|
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | Vue 3, JavaScript (bukan TypeScript) |
| Integrasi | Inertia.js |
| Build | Vite |
| Styling | CSS system yang konsisten (desain Sekolah Cerdas) |
| Database | MySQL 8, InnoDB, utf8mb4 |
| ORM | Laravel Eloquent |
| Auth | Laravel authentication |
| Authorization | RBAC + Policies + Gates |
| Test | PHPUnit (MySQL test database) |

## 3. Struktur Modular Monolith

```text
laravel/
  app/
    Modules/
      Core/
      Organization/
      HumanResources/
      Students/
      Parents/
      Academics/
      Attendance/
      Assessment/
      Finance/
      Facilities/
      Library/
      Counseling/
      Communication/
      Reporting/
    Support/            helper lintas modul
    Providers/          service provider modul
  resources/
    js/
      app.js
      Pages/<Module>/<Page>.vue
      Components/
      Layouts/
      Stores/
    css/app.css
  routes/
    web.php             entry route
    modules/*.php       route per modul (dimuat service provider)
  database/
    migrations/
    seeders/
    factories/
  tests/
    Feature/<Module>/
    Unit/<Module>/
```

Setiap modul dapat berisi:

```text
Modules/<Nama>/
  Models/
  Http/
    Controllers/
    Requests/
    Middleware/
    Resources/
  Policies/
  Services/
  Actions/
  DTOs/
  Queries/
  Events/
  Listeners/
  Rules/
  Providers/
  routes.php
  database/migrations/
  database/seeders/
```

Aturan:
- Controller hanya menerima request, memanggil Action/Service, mengembalikan response (Inertia/JSON).
- Validasi di Form Request.
- Otorisasi di Policy/Gate.
- Business logic di Action/Service.
- Query kompleks di Query object.
- Proses berat di Job.

## 4. Frontend

```text
resources/js/
  app.js                      createInertiaApp
  Pages/
    Auth/Login.vue
    Dashboard/Admin.vue
    Organization/UnitIndex.vue
    ...
  Components/
    AppTable.vue
    AppModal.vue
    FormField.vue
    Pagination.vue
    FlashMessage.vue
  Layouts/
    AppLayout.vue
    GuestLayout.vue
```

- Navigasi berdasarkan role (menu dihitung dari permission yang diberikan backend).
- Setiap tabel: pencarian, filter, pagination, empty state.
- Setiap form: validasi server + state loading/error/success.
- Konfirmasi untuk aksi penting (hapus, nonaktifkan, cutover).
- CSS memakai sistem desain yang sudah ada (`styles.css`) agar konsisten.

## 5. Identitas, Kepegawaian, dan Organisasi

Pemisahan tabel (tidak digabung):

1. `account_types` - jenis akun (pegawai, siswa, orang tua, eksternal).
2. `employment_statuses` - PNS, PPPK, GTY, GTT, tenaga kependidikan, kontrak, honorer, dll (configurable).
3. `professions` - guru, dokter, pustakawan, bendahara, dll.
4. `organizational_units` - unit/organisasi sekolah (hierarkis, configurable).
5. `positions` - jabatan (kepala sekolah, wakil, wali kelas, kaprodi).
6. `functional_position_levels` - jabatan fungsional.
7. `rank_grades` - pangkat/golongan.
8. `employee_positions` - penugasan pegawai (mulai, selesai, aktif, riwayat).
9. `roles` + `permissions` - peran aplikasi.
10. `user_roles` - penghubung akun dan role.

Satu pegawai dapat memiliki beberapa penugasan sekaligus (guru matematika + wali kelas + wakil kepala). Setiap penugasan menyimpan tanggal mulai, tanggal selesai, status aktif, dan riwayat.

## 6. Model Pengguna dan Role

`users` adalah akun login (satu orang satu akun). Profil dan hubungan lain disimpan terpisah (`user_profiles`, `students`, `employees`, `parents`).

Role aplikasi awal:
- `super_admin`
- `admin_sekolah`
- `kepala_sekolah`
- `wakil_kepala_sekolah`
- `guru`
- `wali_kelas`
- `guru_bk`
- `tenaga_kependidikan`
- `operator`
- `bendahara`
- `pustakawan`
- `laboran`
- `siswa`
- `orang_tua`

Role tidak boleh disamakan dengan jabatan/penugasan.

## 7. Kewenangan Super Admin vs Admin Sekolah

| Aspek | Super Admin | Admin Sekolah |
|---|---|---|
| Cakupan | Seluruh sistem/semua sekolah | Satu sekolah |
| Konfigurasi inti | Ya | Tidak |
| Kelola role & permission | Ya | Tidak |
| Kelola sekolah | Ya | Tidak |
| Modul sekolah | Semua | Semua modul sekolah |
| Data operasional | Semua | Semua di sekolahnya |
| Query database | Tanpa batas sekolah | Selalu dibatasi `school_id` |

Implementasi:
- `RolePolicy`, `UserPolicy`, `SchoolPolicy`, `GlobalSettingPolicy`.
- Gate `manage-global`, `manage-school`, `access-all-modules`.
- Middleware `EnsureRole`, `EnsureSchoolScope`.
- Global scope pada model school-scoped: otomatis `where school_id = auth user school` kecuali super admin.

## 8. Database

### Prinsip desain
- Normalisasi 3NF untuk master data; denormalisasi terkontrol hanya untuk kebutuhan laporan.
- Primary key: `id` BIGINT UNSIGNED AUTO_INCREMENT.
- Foreign key dengan aturan ON DELETE/ON UPDATE eksplisit.
- Unique constraint pada kunci bisnis (NISN, NIP, kode, email akun, dsb).
- Index pada kolom filter/join yang sering dipakai.
- Soft delete untuk data yang harus dipertahankan.
- Histori untuk mutasi, nilai, kepegawaian, dan transaksi.

### Domain target
A. Core: users, user_profiles, account_types, user_account_types, schools, school_profiles, school_settings.
B. Authorization: roles, permissions, role_permissions, user_roles.
C. Organization: organizational_units, positions, professions, position_professions, position_levels, position_hierarchies, organizational_members, employee_positions.
D. Human Resources: employees, employment_statuses, employee_employments, employee_education, employee_certifications, functional_position_levels, employee_functional_positions, rank_grades, employee_rank_histories, employee_documents, employee_contracts, employee_work_histories.
E. Student: students, student_profiles, student_statuses, student_status_histories, student_enrollments, student_documents, student_achievements, student_violations, student_transfers.
F. Parent: parents, parent_profiles, guardian_types, parent_student_relations, parent_permissions, parent_verifications, emergency_contacts.
G. Academic: school_levels, school_level_grades, school_level_settings, academic_years, academic_terms, curricula, subjects, curriculum_subjects, classrooms, classroom_students, classroom_teachers, homeroom_assignments, teaching_assignments, class_schedules, lesson_materials, assignments, assignment_submissions, assessments, assessment_components, student_grades, report_cards, report_card_details.
H. Modul tambahan: attendance, counseling, finance, assets, library, extracurricular, announcements/notifications/events.
I. Audit: audit_logs, activity_logs, login_histories, document_access_logs.

Urutan migration mengikuti dependensi:
`schools` → `users`/`account_types` → `roles`/`permissions` → organisasi → kepegawaian → siswa → orang tua → akademik → operasional → audit.

## 9. Keamanan

- Authentication Laravel, session database, regenerasi session setelah login.
- CSRF pada semua form (Inertia/Blade).
- Rate limit login/reset/register.
- Password hasshing bcrypt/argon2; kompatibilitas hash lama saat migrasi.
- Policies untuk setiap resource.
- Form Request untuk validasi.
- Database transaction untuk operasi multi-tabel.
- Audit log untuk aksi sensitif; login history terpisah.
- Data kesehatan/konseling/dokumen pribadi: akses khusus (Policy + permission + log akses dokumen).
- File upload: validasi mime/ukuran, penyimpanan privat, akses melalui route ber-otorisasi.
- Tidak ada kredensial di source code/log.

## 10. Multi-School

- `schools` sebagai root data.
- Semua tabel operasional memiliki `school_id` (langsung atau lewat relasi induk yang jelas).
- Global scope memfilter berdasarkan sekolah user; super admin dapat memilih sekolah.
- Konfigurasi sekolah di `school_settings` (bukan hardcode).

## 11. Strategi Migrasi (penting)

Aplikasi yang sekarang berjalan **tidak diubah** sampai sistem baru siap:

1. Aplikasi lama tetap memakai database `sekolah_cerdas` (port 8081).
2. Sistem baru dibangun di `sekolah_cerdas_v2` (database terpisah) dengan skema target.
3. Data lama dimigrasikan dengan seeder/importer yang idempoten dan diverifikasi (jumlah baris + sampel).
4. Uji paritas fungsional per modul.
5. Cutover hanya setelah paritas dan persetujuan: arahkan aplikasi baru ke database utama, arsipkan yang lama.

Tidak ada `migrate:fresh`, `db:wipe`, `DROP DATABASE`, atau `TRUNCATE` pada database berisi data tanpa persetujuan eksplisit.

## 12. Strategi Pengujian

- PHPUnit Feature test per modul (HTTP + database MySQL test).
- Unit test untuk service/action.
- Uji otorisasi: setiap role dicoba akses diizinkan/ditolak.
- Uji multi-school: user sekolah A tidak bisa membaca data sekolah B.
- Uji validasi form dan CSRF.
- Uji integrasi alur utama (login, siswa masuk kelas, nilai, rapor).
- Database test terpisah (`sekolah_cerdas_test`) agar data operasional tidak tersentuh.
- Skrip paritas HTTP lama boleh dipakai sementara sebagai pembanding.
