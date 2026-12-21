# RBAC satu sekolah per instalasi

Status: **kode siap ditinjau, belum dijalankan di MySQL** (lihat "Verifikasi"). Tidak ada tabel `tenants` / `tenant_id`; setiap sekolah punya server dan database sendiri dengan kode yang sama.

## Yang ditambahkan

| Berkas | Fungsi |
|---|---|
| `laravel/database/migrations/2026_12_21_000001_create_legacy_baseline_schema.php` | Membuat 18 tabel legacy dari `database/sql/legacy_schema.sql`. Idempoten (`IF NOT EXISTS`), aman di produksi, dan membuat instalasi dari nol bisa dengan `artisan migrate` |
| `0001_01_01_000000_create_users_table.php` (diubah) | Tidak lagi membuat `users`/`password_reset_tokens` bawaan Laravel yang bertabrakan dengan skema legacy; hanya `sessions` |
| `2026_12_21_000002_create_rbac_tables.php` | `roles`, `permissions`, `role_permissions`, `user_roles` (scope per kelas), `school_profile` |
| `database/seeders/RbacSeeder.php` | Peran, izin, profil sekolah, dan pemetaan akun lama |
| `app/Services/PermissionService.php` | Logika izin + data scope |
| `app/Http/Middleware/EnsurePermission.php` | Alias `permission:` untuk route |
| `app/Policies/ClassAccessPolicy.php` | Contoh data scope per kelas (absensi, lihat kelas) |
| `app/Console/Commands/RbacAssignRole.php` | `php artisan rbac:assign <identifier> <peran> [--class=ID]` |
| `2026_12_21_000003_create_professions_and_user_permissions.php` | `professions`, `user_professions`, `user_permissions` |
| `Admin/ProfessionController`, `Admin/RoleController`, `Admin/UserAccessController` + view di `resources/views/admin/` | Halaman Profesi, Role & Izin, dan tab Akses pengguna |
| `tests/Feature/RbacTest.php` | 16 uji pada database `sekolah_cerdas_test` |

`users.role` (ENUM lama) dan middleware `role:` **tidak diubah**, jadi semua route lama tetap bekerja. RBAC baru berjalan berdampingan dan dipakai bertahap.

## Profesi, role buatan sendiri, dan hak khusus per pengguna

Tiga fitur pengaturan (menu samping muncul sesuai izin):

| Halaman | Siapa | Fungsi |
|---|---|---|
| `/admin/professions` | izin `admin.professions.manage` (admin sekolah dan super admin) | Tambah, ubah, nonaktifkan, hapus profesi buatan sendiri. Profesi hanya pencatatan, **tidak memberi izin**. Profesi bawaan: guru, guru BK, tenaga kependidikan, operator, bendahara, pustakawan, laboran, administrator sistem, siswa |
| `/admin/roles` | izin `system.roles.manage` (**hanya super admin**) | Buat role sendiri (nama, cakupan data, level) dan centang izinnya. Role bawaan hanya izin dan keterangannya yang dapat diubah. `super_admin` dan `admin_sekolah` dikunci. Izin super-only tidak muncul dan ditolak di server |
| `/admin/users/{id}/access` (tombol **Akses** di daftar pengguna) | izin `admin.users.access.manage` | Tab per pengguna: **Profesi** (banyak profesi, mulai/selesai, riwayat), **Role** (beri/cabut, batasi ke kelas, kedaluwarsa), **Hak khusus** (izin tambahan di luar role, kedaluwarsa, catatan) |

Pengaman: tidak bisa mengubah role/hak akses akun sendiri; akun `super_admin` hanya dapat diubah super admin dan `admin_sekolah` hanya oleh super admin/admin sekolah (berlaku juga untuk ubah data, nonaktifkan, dan reset password di modul Pengguna); `super_admin`/`admin_sekolah` hanya dapat diberikan super admin; hak khusus hanya untuk izin yang dimiliki pemberi dan bukan super-only; super admin aktif terakhir tidak dapat dicabut; membuat akun administrator hanya oleh super admin/admin sekolah; semua perubahan masuk audit log. Pencabutan role bersifat nonaktif (baris tetap ada) sehingga ada riwayat.

**Route admin dialihkan dari `role:admin` ke izin per modul** (`permission:admin.subjects.manage`, dst.). Dengan itu role buatan sendiri dan hak khusus benar-benar membuka modul yang bersangkutan, dan menu samping menyesuaikan (guru yang diberi izin admin melihat bagian "Akses Tambahan"). Akun admin lama yang belum dipetakan tetap diperlakukan sebagai `admin_sekolah`, dan bila tabel RBAC belum dimigrasi admin lama tetap lolos agar tidak terkunci.

**Route guru dan siswa dialihkan dari `role:teacher` / `role:student` ke izin per fitur** (`permission:teacher.attendance.manage`, `permission:student.grades.view`, dst.): `/teacher` → `teacher.dashboard.view`; absensi → `teacher.attendance.manage`; tugas guru → `teacher.assignments.manage`; buku nilai → `teacher.gradebook.manage`; pengumpulan tugas → `teacher.submissions.grade`; `/student` → `student.dashboard.view`; daftar, kumpul, dan riwayat tugas siswa → `student.assignments.submit`; nilai → `student.grades.view`; rapor (tampil, cetak, PDF) → `student.report.view`. Role buatan sendiri dan hak khusus kini membuka fitur ini; guru/siswa lama tanpa `user_roles` tetap memakai peran bawaannya lewat `users.role`. Bila tabel RBAC belum dimigrasi, Gate jatuh ke perilaku lama (`admin.*` untuk role admin, `teacher.*` untuk teacher, `student.*` untuk student).

Seeder kini hanya **menambah** role, izin, dan profesi yang belum ada; role/izin yang sudah ada dan sudah diubah lewat halaman Role & Izin tidak ditimpa saat seeder dijalankan ulang.

## Aturan izin

- `super_admin`: semua izin. Untuk akun pengembang/vendor; berikan manual.
- `admin_sekolah`: semua izin **kecuali** `is_super_only` (`system.roles.manage`, `system.settings.manage`, `system.impersonate`). Modul baru otomatis terbuka tanpa mendaftarkan izin satu per satu.
- Peran lain: hanya izin di `role_permissions`.
- Akun nonaktif, peran nonaktif, atau peran kedaluwarsa tidak memberi izin.
- Data scope: `all` > `school` > `assigned` > `own` > `children`. `orang_tua` (scope `children`) sengaja **nonaktif** sampai relasi orang tua-anak dan verifikasinya ada.
- `wali_kelas` dapat dibatasi ke satu kelas lewat `user_roles.scope_type='class'` + `scope_id`.

## Cara memasang (urutan)

```bash
php artisan db:backup                         # selalu backup dulu
php artisan migrate                           # tabel RBAC; tabel legacy tidak diubah
php artisan db:seed --class=RbacSeeder        # peran/izin + pemetaan akun lama
php artisan rbac:assign <identifier-pengembang> super_admin
```

Pemetaan otomatis untuk akun yang belum punya peran RBAC:

- `admin` lama → **`super_admin`** (pusat kontrol). Ini hanya terjadi pada pemetaan awal, selama belum ada `super_admin`; menjalankan ulang seeder tidak menaikkan admin baru menjadi super admin.
- `teacher` → `guru`, `student` → `siswa`.
- Wali kelas pada tahun ajaran aktif → `wali_kelas` (berscope kelas).

Akun baru dibuat tanpa menunggu langkah admin tambahan: `UserController::store` (panel admin) dan `AuthController::register` (aktivasi mandiri siswa) memanggil `PermissionService::syncLegacyRole()`, sehingga peran bawaan langsung terisi (`admin` baru → `admin_sekolah`, bukan super admin). Bila tabel RBAC belum dimigrasi, pembuatan akun tetap berhasil dan hanya dicatat di log.

Instalasi sekolah baru: buat database kosong, `php artisan migrate --seed`.

## Pemakaian

```php
// Route (berdampingan dengan role:)
Route::middleware(['auth', 'permission:admin.users.manage'])->...

// Controller: izin + data scope
Gate::authorize('class.attendance.manage', [$classId, $subjectId]);

// Blade / kode
$user->can('teacher.gradebook.manage');
$user->hasRole('kepala_sekolah');
```

`TeacherController` belum diubah; ia masih memakai `assignedToTeacher()`. Mengganti ke `Gate::authorize(...)` bisa dilakukan per method setelah uji.

## Keputusan yang perlu dikonfirmasi

1. **Impersonation.** `ImpersonationController` kini memakai izin `system.impersonate` (super-only), bukan `users.role === 'admin'`. Dua admin lama yang menjadi `super_admin` tetap bisa "Masuk sebagai"; `admin_sekolah` biasa tidak bisa. Sebelum seeder dijalankan, admin lama masih lolos (mengikuti perilaku lama); setelah seeder, hanya `super_admin` yang lolos.
2. **Super admin = pusat kontrol.** Dua akun admin yang ada dipetakan ke `super_admin`. Admin sekolah biasa dibuat kemudian lewat panel admin atau `rbac:assign`.
3. **Peran lain dari FASE 3** (guru_bk, tenaga_kependidikan, operator, bendahara, pustakawan, laboran) belum di-seed; tinggal ditambah di `RbacSeeder`.

## Belum dikerjakan

- Jenis akun (`account_types`).
- Tabel `parents` / `student_parents` dengan verifikasi.
- Saran role otomatis dari profesi (profesi sengaja hanya pencatatan).
- Izin penolakan eksplisit per pengguna (saat ini hanya menambah izin).
- `laravel/.env.example` masih bawaan Laravel (SQLite); samakan dengan `.env` produksi (MySQL) dan `DB_DATABASE`/`DB_USERNAME`.

## Verifikasi

Sandbox tempat ini tidak punya MySQL maupun `vendor/`, jadi yang sudah dicek hanya `php -l` (sintaks bersih) dan pemecah SQL baseline (26 perintah: 18 `CREATE TABLE`, 3 `SET`, dan 5 untuk blok FK dinamis). **Migrasi, seeder, dan `RbacTest` belum pernah dijalankan.** Jalankan dulu di `sekolah_cerdas_test`:

```bash
php artisan test --filter=RbacTest
```

Lalu uji `migrate` + `db:seed --class=RbacSeeder` pada salinan database produksi sebelum ke produksi.
