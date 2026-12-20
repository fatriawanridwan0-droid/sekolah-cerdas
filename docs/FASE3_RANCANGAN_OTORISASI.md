# FASE 3 - Rancangan Fondasi Akun, Role, Profesi, Permission, dan Otorisasi

- Tanggal: 20 Desember 2026
- Status: **rancangan revisi - menunggu persetujuan**. Belum ada database/login yang diubah.
- Dasar: keputusan pemilik proyek (A. tujuan FASE 3), `docs/ARSITEKTUR.md`, `docs/STANDAR_PENGUJIAN.md`
- Prinsip: Laravel-native (Middleware, Gate, Policy, Model, Service), kompatibel dengan akun lama, tanpa database V2.
- Revisi 20/12/2026: akun super admin harus diperiksa lewat UI, profesi dikelola lewat UI, definisi data scope diperjelas, dan relasi orang tua-anak belum tercakup 8 tabel.

---

## 1. Audit sistem akun yang sekarang

### 1.1 Tabel `users` (13 kolom)

```text
id, identifier (unik), full_name, email (unik), password_hash,
role ENUM('admin','teacher','student'), class_id (FK classes, SET NULL),
is_active, must_change_password, last_login_at, created_by (FK users),
created_at, updated_at
index: identifier (unik), uq_users_email, idx_users_role_active(role,is_active), idx_users_class, fk_users_created_by
FK: class_id -> classes.id, created_by -> users.id
```

### 1.2 Distribusi role saat ini

| role | jumlah | aktif |
|---|---:|---:|
| admin | 2 | 2 |
| teacher | 16 | 16 |
| student | 1.015 | 1.015 |

Belum ada tabel `roles`, `permissions`, `professions`, atau `account_types` (dikonfirmasi lewat information_schema).

### 1.3 Pemeriksaan akses saat ini

| Lokasi | Pemeriksaan | Catatan |
|---|---|---|
| `routes/admin.php` | `middleware(['auth','role:admin'])` | seluruh prefix `/admin` |
| `routes/teacher.php` | `role:teacher` | seluruh prefix `/teacher` |
| `routes/student.php` | `role:student` | seluruh prefix `/student` |
| `routes/shared.php` | `auth` + otorisasi di controller | file, panduan, impersonation, ganti password |
| `app/Http/Middleware/EnsureRole.php` | `in_array($user->role, $roles, true)` | berbasis enum, bukan permission |
| `app/Http/Controllers/Auth/AuthController.php` | login, register, forgot/reset | memakai `users.role` dan `is_active` |
| `app/Http/Controllers/Shared/ImpersonationController.php` | `$admin->role !== 'admin'` | admin boleh "Masuk sebagai" akun lain |
| `resources/views/layouts/app.blade.php` | sidebar `role === 'admin' / 'teacher'` | tampilan menu per role |
| `routes/web.php` | redirect `/` berdasarkan role | admin → /admin, guru → /teacher, siswa → /student |

### 1.4 Relasi akun Admin, Guru, Siswa

- **Admin**: `users.role='admin'`, tanpa `class_id`. Mewakili administrator/IT.
- **Guru**: `users.role='teacher'`; keterkaitan mengajar lewat `teaching_assignments` (guru-kelas-mapel), wali kelas lewat `classes.homeroom_teacher_id`.
- **Siswa**: `users.role='student'` + `users.class_id`; data induk di `student_registry` (claimed_user_id).
- Tidak ada tabel profil, kepegawaian, atau orang tua.

### 1.5 Impersonation
Admin dapat "Masuk sebagai" akun guru/siswa, dengan banner dan audit log (`admin.impersonation_started/stopped`). Ini sudah mendukung pengujian UI lintas role tanpa mengetik password tambahan.

### 1.6 Halaman yang memakai pemeriksaan role
- 3 grup route besar (`/admin`, `/teacher`, `/student`).
- Sidebar layout (menu per role).
- Redirect halaman utama.
- Controller impersonation.
- Otorisasi data di controller guru/siswa (penugasan kelas, kepemilikan data) - bukan middleware role.

---

## 2. Rancangan struktur

### 2.1 Account Type (jenis identitas)

`account_types`: pegawai, siswa, orang tua/wali, eksternal.
`user_account_types` (many-to-many, `is_primary`).
Satu akun bisa punya lebih dari satu jenis (mis. pegawai yang juga orang tua).

### 2.2 Profession (profesi)

`professions` (configurable via UI): guru, guru_bk, kepala_sekolah, wakil_kepala_sekolah, tenaga_kependidikan, operator, bendahara, pustakawan, laboran, administrator_sistem, siswa, orang_tua, dll.
`user_professions`: user_id, profession_id, started_at, ended_at, is_active, notes.

Ketentuan:
- **Satu akun staff dapat memiliki beberapa profesi sekaligus** (contoh: guru + wali kelas + wakil kepala).
- Profesi **tidak dikunci di kode**: super admin dapat menambah, mengubah, dan menonaktifkan profesi lewat UI.
- Menambah profesi **tidak membuat akun baru**.
- **Profesi berbeda dari role**: profesi = jenis pekerjaan/keahlian; role = izin memakai aplikasi. Contoh: seseorang berprofesi `guru` tetapi role-nya `wali_kelas` pada kelas tertentu.

### 2.3 Role (akses aplikasi)

`roles`: code, name, description, level, data_scope, is_system.
Role awal:
`super_admin`, `admin_sekolah`, `kepala_sekolah`, `wakil_kepala_sekolah`, `guru`, `wali_kelas`, `guru_bk`, `tenaga_kependidikan`, `operator`, `bendahara`, `pustakawan`, `laboran`, `siswa`, `orang_tua`.

`user_roles`: user_id, role_id, assigned_by, assigned_at, expires_at (nullable), unik per user+role.
Role **bukan** profesi dan **bukan** jabatan. Role = izin memakai aplikasi; profesi = jenis kerja; jabatan = posisi organisasi (modul berikutnya).

Ketentuan tambahan:
- `super_admin`: kewenangan penuh seluruh sistem.
- `admin_sekolah`: akses ke **seluruh modul**, termasuk modul baru di masa depan, **tanpa dibatasi profesi atau penugasan**.
- Hanya `super_admin` yang boleh mengelola role, permission global, dan konfigurasi inti sistem.
- Role lain (kepala sekolah, wakil, guru, wali kelas, dll.) mengikuti permission dan data scope masing-masing.

### 2.4 Permission

`permissions`: code (`admin.users.view`, `admin.users.manage`, `teacher.attendance`, `student.own_data`, `system.roles.manage`, ...), name, module, is_super_only.
`role_permissions`: role_id, permission_id.

Aturan wajib:
- **Super Admin**: semua permission (Gate::before → selalu true).
- **Admin Sekolah**: semua permission modul, kecuali yang `is_super_only` (konfigurasi inti, kelola role, kelola sekolah, monitoring).
- **Staff**: hanya permission dari role/profesi/penugasan.
- **Siswa**: data sendiri.
- **Orang tua**: anak yang terverifikasi.

Akses modul baru otomatis: `PermissionService::allows($user, $ability)` memberi admin akses bila ability bukan `super_only` - jadi modul baru otomatis terbuka untuk admin dan super admin tanpa menambah permission satu per satu.

### 2.5 Data Scope

`roles.data_scope` enum: `all`, `school`, `assigned`, `own`, `children`, `position`.
Diterapkan lewat Policy/Query:

| Scope | Cara kerja | Sumber data | Status FASE 3 |
|---|---|---|---|
| `all` | Tanpa filter; semua sekolah dan data global | - | Aktif untuk super_admin |
| `school` | Difilter `school_id` milik pengguna | `users.school_id`/relasi sekolah (belum ada) | Disiapkan; sekarang satu sekolah sehingga semua data sekolahnya |
| `assigned` | Hanya kelas/mapel yang ditugaskan | `teaching_assignments`, `classes.homeroom_teacher_id` | Aktif untuk guru/wali kelas |
| `own` | Hanya baris milik sendiri (`student_id = user id`) | `assignment_submissions`, `grades`, `attendance_records` | Aktif untuk siswa |
| `children` | Hanya anak dengan relasi terverifikasi | `parent_student_relations` + `parent_verifications` (**belum ada**) | **Tidak diaktifkan**; akses ditolak sampai FASE 4 |
| `position` | Hanya data unit/penugasan yang tercatat | `employee_positions` (**belum ada di FASE 3**) | Fallback: permission role/profesi, bukan data kelas |

Catatan:
- `school` disiapkan untuk pengembangan berikutnya, tetapi **tidak** membuat sistem multi-tenant dan tidak mengubah arsitektur satu sekolah satu database.
- `position` baru dapat menegakkan batas data setelah modul organisasi/kepegawaian memiliki `employee_positions`; sebelum itu, scope turun ke permission role/profesi.
- Akses orang tua ke data anak **tidak boleh aktif** sebelum mekanisme relasi dan verifikasi jelas (lihat bagian 4a).

### 2.6 Diagram relasi

```text
users 1---N user_account_types N---1 account_types
users 1---N user_professions   N---1 professions
users 1---N user_roles        N---1 roles
roles 1---N role_permissions  N---1 permissions
users 1---1 user_profiles (disiapkan pada FASE 4)
```

---

## 3. Matriks akses

Keterangan: **P** = penuh/kelola, **L** = lihat, **T** = terbatas (data sendiri/kelas/anak), **-** = tidak boleh.

| Akun / Role | Admin | Guru | Siswa | Orang tua | Konfigurasi inti | Kelola role | Semua sekolah |
|---|---|---|---|---|---|---|---|
| Super Admin | P | P | P | P | P | P | P |
| Admin Sekolah | P | P | P | P | L (tanpa ubah) | - | - |
| Kepala Sekolah | L | L | L | - | - | - | - |
| Wakil Kepala | L | L/T | L | - | - | - | - |
| Guru | - | T (kelasnya) | - | - | - | - | - |
| Wali Kelas | - | T (kelas binaan) | L/T kelasnya | - | - | - | - |
| Guru BK | - | T (siswa binaan) | L/T | - | - | - | - |
| Tenaga Kependidikan | - | - | - | - | - | - | - |
| Operator | T (data input) | - | - | - | - | - | - |
| Bendahara | T (keuangan) | - | - | - | - | - | - |
| Pustakawan | T (perpus) | - | - | - | - | - | - |
| Laboran | T (lab) | - | - | - | - | - | - |
| Siswa | - | - | T (diri sendiri) | - | - | - | - |
| Orang Tua | - | - | - | T (anak terverifikasi) | - | - | - |

Catatan: Super Admin dan Admin punya akses seluruh modul; bedanya hanya pada kewenangan inti. Matriks detail per permission akan dibuat saat implementasi.

---

## 4. Perubahan database yang diperlukan (usulan, belum dijalankan)

**Batch 1 (FASE 3) - hanya tabel baru, tidak mengubah tabel lama:**

```sql
account_types (id, code unik, name, description, timestamps)
user_account_types (id, user_id FK, account_type_id FK, is_primary, unik(user_id,account_type_id))
professions (id, code unik, name, is_active, timestamps)
user_professions (id, user_id FK, profession_id FK, started_at, ended_at NULL, is_active, notes NULL, unik(user_id,profession_id,started_at))
roles (id, code unik, name, description NULL, level INT, data_scope ENUM('all','school','assigned','own','children','position'), is_system, timestamps)
permissions (id, code unik, name, module, description NULL, is_super_only BOOL, timestamps)
role_permissions (role_id FK, permission_id FK, primary(role_id,permission_id))
user_roles (id, user_id FK, role_id FK, assigned_by FK users NULL, assigned_at, expires_at NULL, unik(user_id, role_id))
```

Tidak ada kolom yang dihapus, diganti nama, atau diubah tipe. `users.role` tetap dipertahankan sebagai kompatibilitas.

**Tidak termasuk FASE 3:** `schools`, `school_id`, organisasi/kepegawaian, orang tua (FASE 4+).

### 4a. Relasi orang tua - anak

Delapan tabel di atas **belum** mencakup relasi orang tua-anak. Saat ini belum ada tabel `parents`, `parent_student_relations`, maupun `parent_verifications`.

Keputusan rancangan:
- FASE 3 **tidak mengaktifkan** akses data anak untuk role `orang_tua` (akses ditolak).
- FASE 4 (modul siswa & orang tua) menambahkan tabel relasi + verifikasi sebelum akses dibuka.
- Tidak ada tabel tambahan yang dibuat sekarang.

---

## 5. Rancangan migrasi yang kompatibel

1. Jalankan migration tabel baru (aditif, rollback = drop tabel baru).
2. Seeder idempoten:
   - roles dari daftar di atas;
   - permissions awal;
   - account types;
   - professions;
   - pemetaan akun lama: `admin` → `admin_sekolah`, `teacher` → `guru`, `student` → `siswa`;
   - satu akun ditetapkan `super_admin` (butuh keputusan, lihat bagian 9);
   - profesi: guru → `guru`, siswa → `siswa`, admin → `administrator_sistem`; guru yang menjadi wali kelas ditandai dari `classes.homeroom_teacher_id`.
3. **Dual-read**: `User::hasRoleCode($code)` memeriksa pivot `user_roles` ATAU pemetaan `users.role` lama. Login tidak berubah.
4. Middleware dan Policy baru diuji berdampingan dengan middleware lama; peralihan hanya setelah matriks akses lama dan baru cocok.
5. `users.role` tidak dihapus; penyederhanaan hanya setelah cutover dan persetujuan (FASE 4+).
6. Rollback: hapus data seed, drop tabel baru; akun lama tidak tersentuh.

---

## 6. Rencana implementasi

| Langkah | Isi | Butuh persetujuan |
|---|---|---|
| 3.1 | Rancangan ini (audit + desain) | - |
| 3.2 | Migration batch 1 + model (Role, Permission, Profession, AccountType) | A4' ya |
| 3.3 | Seeder role/permission/profesi + pemetaan akun lama (idempoten) | ya (data) |
| 3.4 | `PermissionService`, `DataScope`, method di `User` (hasRole, hasPermission, isSuperAdmin, isAdminSekolah) | - |
| 3.5 | Gates + Policies untuk modul yang ada (admin, teacher, student, file) dengan fallback role lama | ya (auth inti) |
| 3.6 | UI Super Admin: kelola role, permission, profesi, account type (Blade) | ya |
| 3.7 | Alihkan middleware ke permission dengan dual-read; jalankan matriks akses | ya (auth inti) |
| 3.8 | Uji UI menyeluruh (lihat bagian 7) + dokumentasi | - |

FASE 4 dan modul baru tidak dimulai sebelum FASE 3 disetujui selesai.

---

## 7. Rencana pengujian (mengikuti STANDAR_PENGUJIAN.md)

Uji utama lewat browser:

1. **Login lama tetap berjalan**: admin, guru, siswa (tanpa mengubah password).
2. **Super admin**: membuka seluruh menu; halaman kelola role tampil.
3. **Admin sekolah**: seluruh modul terbuka, tetapi menu kelola role/konfigurasi inti ditolak (403).
4. **Guru**: hanya halaman guru dan kelasnya; `/admin` dan `/student` ditolak.
5. **Siswa**: hanya data sendiri; `/admin` dan `/teacher` ditolak.
6. **Impersonation**: super admin "Masuk sebagai" guru/siswa, melihat tampilan yang sama, kembali ke admin.
7. **Kelola role via UI**: buat role uji `UJI-ROLE-*`, beri permission, tugaskan ke akun uji, verifikasi akses, lalu periksa database.
8. **Validasi**: kode role duplikat ditolak; role yang masih dipakai tidak bisa dihapus; permission `super_only` tidak bisa diberikan ke admin biasa.
9. **Reload**: penugasan role/profesi tetap tampil setelah halaman dimuat ulang.
10. **Error handling**: akses tanpa izin → 403 dengan halaman yang benar, bukan 500.
11. **Data uji**: akun/role berpenanda `UJI-`, tidak dihapus otomatis, dicatat di progress.

Bukti: screenshot, console log, status network, dan pemeriksaan database setelah aksi.

---

## 8. Risiko dan mitigasi

| Risiko | Mitigasi |
|---|---|
| Akun lama terkunci | dual-read, login tidak diubah, uji semua role sebelum peralihan |
| Super admin vs admin membingungkan | matriks akses + Gate `super_only` eksplisit |
| Permission ganda/konflik | satu sumber `PermissionService`, audit log perubahan role |
| Data uji bercampur | penanda `UJI-*` dan laporan |
| Migration mengganggu data | hanya tabel baru; rollback drop tabel baru |
| Admin kehilangan akses ke modul baru | aturan otomatis: admin dapat semua permission non-super-only |

---

## 9. Keputusan yang diminta

1. **Akun Super Admin pertama** - hasil pemeriksaan UI `/admin/users?role=admin` (2 akun):

   | User ID | Nomor induk | Nama | Email | Role lama |
   |---:|---|---|---|---|
   | 15 | `admin` | Administrator | admin@demo.sekolah.local | admin |
   | 1 | `ADMIN001` | Administrator Demo | admin001@demo.sekolah.local | admin |

   Rekomendasi: `ADMIN001` (id 1) menjadi `super_admin`, `admin` (id 15) menjadi `admin_sekolah`. Alasan: ADMIN001 adalah akun demo utama yang dipakai saat ini. Mohon konfirmasi.
2. **Daftar role awal** di bagian 2.3 - setuju?
3. **Profesi awal** di bagian 2.2 - tambah/kurangi?
4. **Data scope** `all/school/assigned/own/children/position` beserta definisi di bagian 2.5 - setuju?
5. **A4' batch 1**: disetujui prinsipnya - 8 tabel baru, tanpa mengubah tabel lama, `users.role` tetap, koneksi utama tidak diubah, seeder idempoten, rollback drop tabel baru, tanpa reset/cleanup data.
6. **UI kelola role/permission**: disetujui - Blade, hanya super admin, setiap perubahan permission diaudit.
7. **Relasi orang tua-anak**: tidak termasuk 8 tabel; akses anak ditunda ke FASE 4 - setuju?

Setelah keputusan ini disetujui, implementasi dimulai dari langkah 3.2.
