# FASE 3 Batch 2 - Audit Pra-Implementasi (Service, Data Scope, Gate/Policy)

- Tanggal: 20 Desember 2026
- Sifat: audit rancangan **read-only**. Tidak ada kode, middleware, UI, login, atau database yang diubah.
- Dasar: `docs/FASE3_RANCANGAN_OTORISASI.md`, `docs/STANDAR_PENGUJIAN.md`, hasil batch 1 (8 tabel + seeder).
- Tujuan: memastikan rancangan otorisasi aman, konsisten dengan Laravel, dan tidak merusak sistem berjalan.

---

## Ringkasan temuan

| Kode | Temuan | Tingkat | Status |
|---|---|---|---|
| F1 | Admin mana pun bisa "Masuk sebagai" akun admin lain, termasuk Super Admin | **Tinggi** | Perlu diperbaiki sebelum Gate diterapkan |
| F2 | Admin Sekolah bisa menonaktifkan, mereset password, atau mengedit akun Super Admin | **Tinggi** | Perlu Policy perlindungan akun Super Admin |
| F3 | `EnsureRole` hanya membaca `users.role`; tabel RBAC belum ditegakkan | Sedang | Sesuai rencana, dual-read pada batch berikutnya |
| F2b | Tidak ada batas self-action pada reset password admin | Sedang | Perlu aturan |
| F4 | `FileController` memakai `LIMIT 1` pada UNION pemilik file | Rendah | Perketat saat Policy file dibuat |
| F5 | `school` scope belum bisa menegakkan `school_id` (belum ada kolom) | Sedang | Disiapkan, bukan multi-tenant |
| F6 | Belum ada Policy; otorisasi tersebar di controller | Sedang | Target batch 2 |
| F7 | Role `orang_tua` ada tetapi akses anak belum punya sumber data | Sedang | Deny sampai FASE 4 |

Yang sudah baik:
- Guru benar-benar dibatasi penugasan (`assignedToTeacher`) untuk absensi, buku nilai, dan pembuatan tugas.
- Penilaian pengumpulan tugas dibatasi `a.teacher_id = user`.
- Siswa hanya mengakses `student_id = user id` / kelasnya sendiri.
- Unduhan file dibatasi pemilik siswa, guru pemilik tugas, atau admin.
- Penonaktifan akun dan reset password mencabut sesi pengguna.
- Login lama tetap berjalan (hash legacy didukung).

---

## Output 1 - Diagram alur autentikasi dan otorisasi

### Saat ini

```text
Request
  -> web middleware (cookie sesi, CSRF, enkripsi)
  -> auth (sudah login?)
  -> EnsureRole (users.role in admin/teacher/student)
  -> Controller
       -> cek data manual:
            assignedToTeacher()      (guru)
            student_id = user id     (siswa)
            teacher_id = user id     (nilai submission)
            file owner/teacher/admin (file)
            role !== admin (impersonation)
  -> Blade view
```

### Target (batch 2 dan sesudahnya)

```text
Request
  -> web (sesi, CSRF)
  -> auth
  -> [legacy role middleware tetap aktif selama transisi]
  -> EnsurePermission / Gate (permission code)
  -> Policy (resource + kepemilikan + data scope)
  -> Query scope (school / assigned / own / children / position)
  -> Controller (tipis) -> Action/Service
  -> Blade / Inertia view
```

Prinsip: backend tetap sumber kebenaran. UI hanya mencerminkan hasil otorisasi.

---

## Output 2 - Rancangan Service

Laravel-native, tanpa framework sendiri:

```text
App\Services\Access\
  PermissionService
    - isSuperAdmin(User): bool
    - isAdminSekolah(User): bool
    - roleCodes(User): Collection
    - permissions(User): Collection   (cache per request)
    - allows(User, string $ability): bool
    - isSuperOnly(string $ability): bool
    - dataScopes(User): array
  AccountAccessService
    - legacyRoleToRoleCodes(string $role): array
    - hasRoleCode(User, string $code): bool   (dual-read: pivot ATAU legacy)
```

Aturan `PermissionService::allows`:
1. `super_admin` → **selalu true** untuk ability apa pun, termasuk ability baru di masa depan.
2. `admin_sekolah` → true untuk semua ability **kecuali** yang `is_super_only` (system.roles.manage, system.settings.manage, system.schools.manage, dan permission baru yang ditandai super-only).
3. Role lain → hanya bila ada di `role_permissions`.
4. Tidak ada role/permission → **false (default deny)**.

Service tidak menyimpan state sesi; hanya membaca relasi user (dengan eager loading/cache per request).

---

## Output 3 - Rancangan Data Scope

| Scope | Sumber | Penegakan backend | Catatan |
|---|---|---|---|
| all | role super_admin | tanpa filter | satu-satunya yang lintas sekolah |
| school | role admin_sekolah | `where school_id = user.school_id` bila kolom ada | sekarang satu sekolah → semua data sekolah |
| assigned | teaching_assignments, classes.homeroom_teacher_id | `whereIn class_id` pada query guru | wali kelas memakai kelas binaan |
| own | user id | `where student_id = user.id` | siswa |
| children | parent_student_relations (belum ada) | **deny** | dibuka FASE 4 setelah verifikasi |
| position | employee_positions (belum ada) | **deny** untuk data kelas | fallback permission role |

Implementasi:
- Query scope pada model: `scopeVisibleTo($query, User $user)`.
- Policy untuk akses satu resource (cek relasi + kepemilikan).
- Default deny: bila scope tidak dapat ditentukan, tolak.
- Multi-role: scope terlebar yang sah dipakai; `children`/`position` tidak memperlebar selama sumber datanya belum ada.

Risiko akses lintas pengguna yang teridentifikasi:
- Impersonation (F1) - admin dapat menjadi akun lain.
- Kelola akun admin lain (F2) - reset/toggle/edit tanpa Policy perlindungan.
- Endpoint baru yang lupa memanggil Policy.
- `LIMIT 1` pada kepemilikan file (F4).

---

## Output 4 - Rancangan Gate dan Policy

```php
// AppServiceProvider::boot()
Gate::before(function (User $user, string $ability) {
    if ($user->isSuperAdmin()) return true;
    if ($user->isAdminSekolah() && ! $user->isSuperOnlyAbility($ability)) return true;
    return null;
});
```

Policy minimal:

| Policy | Kemampuan | Aturan |
|---|---|---|
| `UserPolicy` | viewAny, update, toggle, resetPassword, impersonate | Super Admin: semua. Admin Sekolah: semua kecuali akun Super Admin. Tidak boleh mengubah dirinya sendiri untuk toggle/reset. Guru/siswa: hanya profil sendiri (lihat). |
| `SchoolPolicy` | view, update, manage | hanya Super Admin (konfigurasi inti) |
| `ClassPolicy` | view, manage | Admin/Super semua; guru hanya kelas ditugaskan; siswa kelasnya (lihat) |
| `SubjectPolicy` | view, manage | Admin/Super; guru mapel yang diampu |
| `AssignmentPolicy` | view, create, update, delete | guru pemilik / admin |
| `GradePolicy` | view, create, update | guru pemilik nilai / admin; siswa lihat milik sendiri |
| `AttendancePolicy` | view, save, delete | guru penugasan / admin |
| `FilePolicy` | download | pemilik siswa, guru pemilik tugas, admin |

Prinsip:
- Middleware `permission:` hanya untuk gerbang modul.
- Policy untuk keputusan per resource.
- Tidak ada pengecekan otorisasi di Blade saja.
- Impersonation: hanya Super Admin, tidak boleh menargetkan Super Admin lain, selalu diaudit.

---

## Output 5 - Daftar file yang nantinya dibuat/diubah

**Dibuat (batch 2 implementasi):**
- `app/Services/Access/PermissionService.php`
- `app/Services/Access/AccountAccessService.php`
- `app/Support/DataScope.php` (enum)
- `app/Policies/UserPolicy.php`, `SchoolPolicy.php`, `ClassPolicy.php`, `SubjectPolicy.php`, `AssignmentPolicy.php`, `GradePolicy.php`, `AttendancePolicy.php`, `FilePolicy.php`
- `app/Http/Middleware/EnsurePermission.php`
- `tests/Unit/Access/PermissionServiceTest.php`
- `tests/Feature/Access/*` (policy, scope, impersonation)

**Diubah:**
- `app/Models/User.php` (relasi roles, professions, account types; method bantu)
- `app/Providers/AppServiceProvider.php` (Gate::before/define)
- `bootstrap/app.php` (alias middleware `permission`)
- `routes/*.php` hanya saat wiring per modul (bukan di audit ini)

**Tidak diubah pada batch 2:** login, password, middleware role lama, UI, database (tabel sudah ada).

---

## Output 6 - Risiko kompatibilitas dan keamanan

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Super Admin terkunci | Tidak bisa mengelola sistem | Gate::before selalu true; perlindungan akun super admin; uji login |
| Admin menyamar jadi Super Admin (F1) | Eskalasi kewenangan | Hanya Super Admin boleh impersonate; target super admin dilarang; audit + banner |
| Admin menonaktifkan Super Admin (F2) | Lockout/takeover | UserPolicy: admin tidak boleh mengelola akun super admin |
| Reset password akun sendiri (F2b) | Sesi sendiri tercabut tak sengaja | Tolak reset untuk akun sendiri; arahkan ke ganti password |
| Dual-read memperlebar akses | Akun lama mendapat akses baru tak sengaja | Bandingkan matriks akses lama vs baru sebelum wiring; uji setiap role |
| Policy terlewat pada endpoint | IDOR | Semua route resource memakai Policy; feature test per endpoint |
| Scope `school` tanpa school_id | Tidak ada isolasi saat multi-school | Tambahkan school_id di FASE 4; jangan aktifkan multi-school sebelum itu |
| Profesi/role tertukar | Hak akses salah | Konsep terpisah; role untuk akses, profesi untuk identitas kerja |
| Orang tua mendapat data anak tanpa verifikasi | Kebocoran data pribadi | Deny sampai tabel relasi + verifikasi ada |
| Cache permission basi setelah diubah | Akses lama bertahan | Forget cache setelah perubahan role/permission; audit log wajib |

Kompatibilitas: login, hash password, sesi, dan data akun lama tidak diubah pada rancangan ini. Semua perubahan bersifat additive dan diuji sebelum penegakan.

---

## Output 7 - Strategi pengujian

Mengikuti `docs/STANDAR_PENGUJIAN.md` (UI-first):

1. **Uji UI regresi**: login admin/guru/siswa tetap berjalan (password tidak diketik agent; pengguna login sendiri).
2. **Super Admin**: semua menu terbuka, termasuk halaman kelola role; akses lintas modul.
3. **Admin Sekolah**: semua modul operasional terbuka; halaman role/konfigurasi inti ditolak (403) dengan halaman error yang benar.
4. **Impersonation**: Super Admin masuk sebagai guru/siswa; tampilan sama; kembali; admin biasa tidak boleh impersonate.
5. **Perlindungan akun**: Admin Sekolah tidak bisa menonaktifkan/mereset Super Admin.
6. **Data scope**: guru membuka kelas yang bukan tugasnya → 403; siswa membuka data siswa lain → 403; file lintas pemilik → 403.
7. **Kelola role (UI)**: buat role uji `UJI-ROLE-*`, beri permission, tugaskan, verifikasi akses, ubah, lalu cek audit log.
8. **Validasi & error**: kode role duplikat, role dipakai tidak bisa dihapus, permission super-only tidak bisa diberikan ke admin.
9. **Reload**: perubahan role/permission tetap berlaku setelah reload.
10. **Bukti**: screenshot, console log, status HTTP, dan cek database.

Uji command (`check-*.js`, PHPUnit) hanya bukti pendukung dengan alasan jelas.

---

## Output 8 - Rekomendasi implementasi bertahap

| Langkah | Isi | Risiko | Butuh persetujuan |
|---|---|---|---|
| 2.1 | `PermissionService` + `DataScope` + unit test (belum dipakai) | Tidak ada (belum di-wire) | Ya |
| 2.2 | Gate::before + Policies + feature test (belum menegakkan) | Rendah | Ya |
| 2.3 | Perlindungan akun Super Admin + impersonation (Policy) | Sedang - menyentuh perilaku admin | Ya, setelah uji |
| 2.4 | Wire ke modul file (paling terbatas) | Rendah | Ya |
| 2.5 | Wire ke modul admin pengguna | Sedang | Ya |
| 2.6 | Wire ke modul guru/siswa (assigned/own) | Sedang | Ya |
| 2.7 | UI kelola role/permission untuk Super Admin | Sedang (Blade) | Ya |
| 2.8 | Rapat akhir matriks akses + uji UI penuh | - | Ya |

Tidak disarankan menghapus `EnsureRole` atau `users.role` pada FASE 3.

---

## Pemeriksaan wajib (ringkas)

1. **Super Admin**: Gate::before (selalu true) + uji ability baru. Status: rancangan OK, **belum ada implementasi**; risiko akun super admin dikelola admin lain (F2) harus diperbaiki.
2. **Admin Sekolah**: dynamic non-super-only + school scope. Status: rancangan OK; multi-school belum punya `school_id` (F5).
3. **Role & profesi**: batch 1 terverifikasi - 1.033 akun punya profesi, 1.037 role (4 wali kelas punya guru + wali_kelas), tidak ada konflik.
4. **Data Scope**: guru/siswa/file sudah dibatasi di backend; belum ada `school_id`; orang tua ditutup.
5. **Gate/Policy**: belum ada Policy; middleware enum; **celah impersonation dan pengelolaan akun admin ditemukan** (F1/F2).
6. **Kompatibilitas**: tidak ada login/data/UI/middleware/migration yang diubah pada audit ini.

## Keputusan yang diminta

1. Setujui langkah 2.1 (Service + DataScope + unit test, belum di-wire)?
2. Setujui langkah 2.2 (Gate + Policy + feature test, belum menegakkan)?
3. Setujui perbaikan F1/F2/F2b (impersonation hanya Super Admin, perlindungan akun Super Admin, tolak reset akun sendiri) sebagai bagian batch 2?
