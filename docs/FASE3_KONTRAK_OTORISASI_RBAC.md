# FASE 3 Tahap 2.5 - Kontrak Otorisasi RBAC

- Tanggal: 20 Desember 2026
- Status: **rancangan final - menunggu persetujuan**. Tidak ada kode yang diubah.
- Dasar: audit 2.4, `docs/FASE3_RANCANGAN_OTORISASI.md`, `docs/FASE3_AUDIT_BATCH2.md`
- Commit terakhir saat audit: `250a245`

---

## BAGIAN 1 - Standar Ability

### 1.1 Format

```text
<resource>.<action>          permission modul/tindakan   (users.view, grades.update)
<area>.access                 gerbang modul              (admin.access, teacher.access, student.access)
system.<area>.<action>        khusus Super Admin        (system.roles.manage)
```

Aturan:
- Huruf kecil, `snake_case`, resource bentuk jamak konsisten (`users`, `classes`, `grades`).
- Action dari daftar tertutup: `view`, `create`, `update`, `delete`, `export`, `download`, `submit`, `grade`, `reset_password`, `assign`, `approve`, `promote`, `configure`.
- Action baru harus ditinjau, bukan dikarang di route.
- Satu ability = satu kemampuan. Tidak ada wildcard (`*`) selain untuk Super Admin.
- Prefix `system.` **selalu** Super Admin saja.
- Permission operasional **tidak pernah** menyiratkan permission sistem. Pencocokan bersifat eksak, bukan `startsWith`/`contains` (kecuali prefix `system.` yang memang dipesan).

### 1.2 Tiga kelompok

| Kelompok | Contoh | Siapa |
|---|---|---|
| Permission modul | `admin.access`, `teacher.access`, `student.access` | Gerbang masuk modul |
| Permission tindakan | `users.view`, `grades.update`, `attendance.create` | Diberikan ke role |
| Permission sistem | `system.roles.manage`, `system.settings.manage`, `system.schools.manage` | **Super Admin saja** |

### 1.3 Registri permission

- Sumber kebenaran: tabel `permissions` (kolom `code`, `module`, `is_super_only`).
- Kode baru **wajib didaftarkan** saat modul dibuat (seeder/config), bukan otomatis dari string URL.
- Admin Sekolah otomatis mendapat permission baru karena aturan "semua yang bukan super-only" - tanpa perlu assign satu per satu.
- Ability yang tidak terdaftar = **ditolak** (default deny).

---

## BAGIAN 2 - Gate dan Policy

### 2.1 Registrasi Policy eksplisit

Saat ini hanya `UserPolicy` yang otomatis ditemukan Laravel (karena ada `App\Models\User`). Policy lain menerima `object` generik dan **belum terdaftar**.

Keputusan yang direkomendasikan:
- Daftarkan eksplisit di `AppServiceProvider` (atau `AuthServiceProvider` khusus):
  ```php
  Gate::policy(User::class, UserPolicy::class);
  ```
- Policy dipakai untuk resource/model yang sesuai (mis. `User`).
- Untuk aksi non-model (kelas, mapel, sesi absensi), gunakan Gate ability atau service otorisasi (mis. `ClassAccessService::canView($user, $classId)`) - bukan memaksa DTO.
- DTO hanya dibuat bila memang dibutuhkan untuk struktur data, bukan sekadar memenuhi otorisasi.
- Jangan memakai `Gate::policy(stdClass::class, ...)` karena terlalu luas.

### 2.2 Interaksi Gate::before dan Policy

Urutan pemeriksaan yang ditetapkan:

```text
1. Authentication (auth middleware)
2. Route middleware modul (admin.access / teacher.access / student.access)
3. Route middleware izin per fitur (mis. attendance.view, assignments.create, report_cards.export_pdf;
   boleh lebih dari satu izin dipisah koma = cukup salah satu, mis. attendance.create,attendance.update)
4. Gate::before  -> HANYA untuk permission code yang terdaftar
5. Policy method (jika ada)
6. Gate closure (jika ada)
7. Default: DENY
```

Prinsip Super Admin (sesuai keputusan arsitektur awal):
- Super Admin **selalu diizinkan** untuk seluruh ability resmi yang terdaftar, termasuk modul baru yang didaftarkan secara resmi.
- Super Admin hanya ditolak untuk ability yang **tidak dikenal** atau **method Policy yang tidak ada** (salah ketik) - ini pengaman, bukan pengurangan kewenangan.
- Permission super-only hanya dapat dimiliki Super Admin.
- Super Admin tidak boleh kehilangan akses ke modul resmi karena konfigurasi permission.

Perubahan penting dari implementasi 2.2:
- `Gate::before` **tidak lagi** memakai heuristik "ability mengandung titik".
- `Gate::before` hanya menangani permission code yang **terdaftar di registri**.
- Super Admin: `true` untuk semua permission terdaftar.
- Admin Sekolah: `true` untuk permission terdaftar yang **bukan** super-only.
- Setiap Policy resmi **wajib** mengizinkan Super Admin pada method yang didefinisikan (trait `AllowsSuperAdmin`), sehingga Super Admin tetap penuh tetapi method yang salah ketik tetap ditolak.

Tabel perilaku ability:

| Jenis ability | Contoh | Super Admin | Admin Sekolah |
|---|---|---|---|
| Permission resmi non-super | `users.view` | ALLOW | ALLOW |
| Permission resmi super-only | `system.roles.manage` | ALLOW | DENY |
| Permission tidak terdaftar | `modul.tidak.ada` | DENY | DENY |
| Method Policy resmi | `update` pada `UserPolicy` | ALLOW (trait) | Sesuai Policy |
| Method Policy tidak ada (typo) | `updat3` | DENY | DENY |

### 2.3 Default deny & method belum didefinisikan

- Ability tanpa policy/closure = `false`.
- Method Policy yang tidak ada = `false` (Laravel default). Karena `Gate::before` hanya menangani permission code terdaftar, typo method Policy tetap ditolak - **termasuk untuk Super Admin**.
- Tidak boleh ada `Gate::define('*')` atau closure yang selalu true.

### 2.4 Admin Sekolah dan super-only

- `isSuperOnly()` = prefix `system.` **atau** `permissions.is_super_only = 1`.
- Admin Sekolah tidak pernah otomatis mendapat ability super-only, walaupun namanya mengandung kata "roles", "settings", atau "admin".
- Diuji dengan ability super-only yang belum dikenal.

---

## BAGIAN 3 - Kontrak Role

| Role | Modul | Data | Hak khusus |
|---|---|---|---|
| Super Admin | Semua | Semua cakupan | Semua permission sistem 🔒 |
| Admin Sekolah | Semua modul operasional | Lingkup sekolah | Tidak ada hak sistem inti |
| Guru | Sesuai profesi/permission | Kelas & mapel ditugaskan (`assigned`) | - |
| Wali Kelas | Semua hak Guru | Tambahan kelas binaan | Kelas tanggung jawabnya |
| Siswa | Modul siswa | Milik sendiri (`own`) | - |
| Orang Tua (ditunda) | Modul orang tua | Anak terverifikasi (`children`) | Belum aktif |

Prinsip configurable:
- Role, profesi, dan permission disimpan di database (sudah) dan dikelola Super Admin lewat UI.
- Nama `super_admin`/`admin_sekolah` masih dikenali kode di Gate. Untuk tidak hardcoded selamanya, direkomendasikan atribut role `is_super` dan `is_active` pada migration mendatang (belum dibuat pada tahap ini).

---

## BAGIAN 4 - Keamanan dan Kegagalan Sistem

| Kondisi | Perilaku sekarang | Perilaku target |
|---|---|---|
| Tabel RBAC tidak dapat dibaca | `AccountAccessService` fallback ke role lama + log | **DENY** + log (tidak ada fallback saat gagal baca) |
| Relasi `user_roles` gagal | Fallback role lama | **DENY** + log |
| Akun belum dimigrasikan (pivot kosong, baca berhasil) | Fallback role lama | Fallback legacy **hanya** selama masa transisi yang ditentukan dan tidak menambah hak dibanding `users.role` |
| Permission tidak ditemukan | Admin bisa lolos untuk ability bertitik tak dikenal (heuristik lama) | **DENY** (registri wajib) |
| Konflik role baru vs lama | Pivot menang (aman) | Tetap pivot-first; konflik dicatat |
| Akun tanpa role | Deny | Deny |
| Role dinonaktifkan | Belum ada kolom `is_active` pada `roles` | Ditunda; bila ada: filter role tidak aktif |
| Policy belum terdaftar | Non-super deny; Super bisa lolos karena before | Deny; Policy resmi wajib didaftarkan dan mengizinkan Super Admin lewat trait |
| Ability tidak dikenal | Bisa lolos untuk admin (titik) | Deny |

Prinsip:
- Default deny pada setiap kegagalan.
- Fallback legacy **hanya** untuk akun yang belum dimigrasikan, hanya selama masa transisi yang ditentukan, dan tidak boleh menaikkan hak akses.
- Kegagalan membaca database atau relasi RBAC = **deny**, bukan fallback.
- Login dan 1.033 akun lama tetap kompatibel; tidak ada perubahan login atau database pada tahap ini.
- Perlindungan Super Admin (2.3) tetap berlaku. Jika pembacaan role gagal, akses tidak boleh bertambah.

---

## Evaluasi `roles.is_active` dan `roles.is_super`

| Atribut | Alasan kebutuhan | Risiko | Perlindungan Super Admin | Dampak akun lama | Rekomendasi |
|---|---|---|---|---|---|
| `roles.is_active` | Menonaktifkan role tanpa menghapus, riwayat & audit tetap | Role yang masih dipakai dinonaktifkan → pengguna kehilangan akses; lupa memfilter | Role `super_admin` tidak boleh dinonaktifkan; minimal satu role super admin aktif | Tidak ada bila default 1 | **Tunda** sampai UI kelola role; rancangan disiapkan |
| `roles.is_super` | Menghindari hardcode nama role di Gate | Salah set → eskalasi atau lockout | Hanya Super Admin boleh mengubah; tidak boleh mencabut dari role super terakhir | Tidak ada bila diisi dari pemetaan | **Tunda ke FASE 4**; FASE 3 memakai konstanta `super_admin` |

Kesimpulan: keduanya belum dibuat sekarang, tidak ada migration pada tahap ini.

---

## BAGIAN 5 - Matriks Permission

Legenda:
- ✅ = berlaku/tersedia sekarang
- ⏳ = belum tersedia (perlu dibuat saat wiring)
- 🔒 = hanya Super Admin
- ➕ = perlu data/tabel tambahan
- ❌ = tidak berhak

Kolom: SA = Super Admin, AS = Admin Sekolah, G = Guru, WK = Wali Kelas, S = Siswa.

| Modul | Permission | SA | AS | G | WK | S | Status |
|---|---|---|---|---|---|---|---|
| Pengguna | `users.view` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Pengguna | `users.create` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Pengguna | `users.update` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ (Policy 2.3) |
| Pengguna | `users.delete` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ (belum ada route) |
| Pengguna | `users.reset_password` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ (Policy 2.3) |
| Pengguna | `users.impersonate` | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ 🔒 (2.3) |
| Guru | `teachers.view` | ✅ | ✅ | ✅ (diri) | ✅ (diri) | ❌ | ⏳ |
| Guru | `teachers.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Siswa | `students.view` | ✅ | ✅ | ➕ (kelas) | ➕ (binaan) | ✅ (diri) | ⏳ |
| Siswa | `students.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Kelas | `classes.view` | ✅ | ✅ | ➕ | ➕ | ✅ (kelas) | ⏳ |
| Kelas | `classes.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Mata pelajaran | `subjects.view` | ✅ | ✅ | ➕ | ➕ | ➕ | ⏳ |
| Mata pelajaran | `subjects.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Tahun ajaran | `academic_years.view` | ✅ | ✅ | ➕ | ➕ | ➕ | ⏳ |
| Tahun ajaran | `academic_years.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Jadwal | `timetable.view` | ✅ | ✅ | ➕ | ➕ | ➕ | ⏳ |
| Jadwal | `timetable.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Absensi | `attendance.view` | ✅ | ✅ | ➕ | ➕ | ✅ (diri) | ⏳ |
| Absensi | `attendance.create` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Absensi | `attendance.update` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Absensi | `attendance.delete` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Tugas | `assignments.view` | ✅ | ✅ | ➕ | ➕ | ✅ (kelas) | ⏳ |
| Tugas | `assignments.create` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Tugas | `assignments.update` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Tugas | `assignments.delete` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Tugas | `submissions.grade` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Nilai | `grades.view` | ✅ | ✅ | ➕ | ➕ | ✅ (diri) | ⏳ |
| Nilai | `grades.create` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Nilai | `grades.update` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Nilai | `grades.delete` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Rapor | `report_cards.view` | ✅ | ✅ | ➕ | ➕ | ✅ (diri) | ⏳ ➕ |
| Rapor | `report_cards.generate` | ✅ | ✅ | ❌ | ➕ | ❌ | ⏳ ➕ |
| Rapor | `report_cards.export_pdf` | ✅ | ✅ | ❌ | ➕ | ✅ (diri) | ⏳ |
| Pengumuman | `announcements.view` | ✅ | ✅ | ✅ | ✅ | ✅ | ⏳ |
| Pengumuman | `announcements.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| File/dokumen | `files.download` | ✅ | ✅ | ➕ (pemilik) | ➕ | ✅ (diri) | ✅ (cek manual) |
| File/dokumen | `files.upload` | ✅ | ✅ | ➕ | ➕ | ✅ (tugas) | ✅ (submit) |
| Laporan | `reports.view` | ✅ | ✅ | ➕ | ➕ | ❌ | ⏳ |
| Laporan | `reports.export` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Promosi siswa | `promotion.view` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Promosi siswa | `promotion.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ⏳ |
| Pengaturan sistem | `system.roles.manage` | ✅ 🔒 | ❌ | ❌ | ❌ | ❌ | ✅ 🔒 |
| Pengaturan sistem | `system.settings.manage` | ✅ 🔒 | ❌ | ❌ | ❌ | ❌ | ✅ 🔒 |
| Pengaturan sistem | `system.schools.manage` | ✅ 🔒 | ❌ | ❌ | ❌ | ❌ | ✅ 🔒 |
| Pengaturan sistem | `system.audit.view` | ✅ 🔒 | ⏳ (sekolah) | ❌ | ❌ | ❌ | ⏳ |
| Orang tua | `children.view` | ✅ | ✅ | ❌ | ❌ | ❌ | ➕ (FASE 4) |

Catatan: `✅` pada permission sistem berarti sudah ada di seeder. Permission lain bertanda `⏳` belum ada di tabel `permissions` dan baru dibuat saat wiring.

---

## BAGIAN 6 - Skenario Test Keamanan

| ID | Skenario | Langkah | Harapan |
|---|---|---|---|
| SEC-01 | Admin Sekolah akses super-only | Login AS, buka `/admin/roles` (nanti) dan panggil ability `system.roles.manage` | 403 / false |
| SEC-02 | Guru akses data guru lain | Login guru A, buka absensi kelas guru B | 403 |
| SEC-03 | Guru akses kelas tidak ditugaskan | Ganti `classId` di URL | 403 |
| SEC-04 | Wali Kelas akses kelas lain | Wali kelas A membuka kelas B | 403 |
| SEC-05 | Siswa akses siswa lain | Ganti id pada riwayat/nilai/file | 403 |
| SEC-06 | Role konflik | Pivot `siswa` + legacy `admin` | Tidak menjadi admin (pivot menang) |
| SEC-07 | Permission tidak dikenal | `Gate::allows('modul.tidak.ada')` untuk admin | false |
| SEC-08 | Relasi RBAC gagal | Simulasikan query role gagal | Deny (atau fallback hanya bila flag transisi) |
| SEC-09 | Policy belum terdaftar | `Gate::allows('update', $objekTanpaPolicy)` | false |
| SEC-10 | Impersonation | Admin Sekolah mencoba `/impersonate/{id}`; Super Admin menargetkan Super Admin lain | 403 / ditolak |
| SEC-11 | Perlindungan Super Admin | Admin Sekolah toggle/reset/edit Super Admin | 403, data tidak berubah |
| SEC-12 | Ubah password sendiri | Siswa/guru memakai `/account/change-password` | Berhasil |
| SEC-13 | Super Admin akses semua | Ability modul + super-only | true |
| SEC-14 | Admin akses modul baru (terdaftar) | Ability baru non-super-only | true tanpa assign manual |

Test UI wajib untuk SEC-01 s.d. SEC-05, SEC-10, SEC-11; sisanya boleh feature test.

---

## Kesesuaian dengan Keputusan Arsitektur Awal

| Keputusan awal | Rancangan saat ini | Status | Koreksi yang diperlukan |
|---|---|---|---|
| Satu sekolah dahulu, arsitektur siap multi-school | `school` scope disiapkan; `school_id` belum ada | BERTAHAP | Tambah `school_id` pada FASE 4 |
| Struktur organisasi configurable | Role/profesi di database; unit/jabatan belum ada | BERTAHAP | Modul organisasi pada tahap berikutnya |
| Jenjang karier fleksibel | Model domain bertahap | BERTAHAP | Ikuti rancangan domain |
| Super Admin mengakses seluruh modul & data | Permission resmi ALLOW; unknown/typo DENY; Policy memakai trait | SESUAI | Tegaskan trait `AllowsSuperAdmin` di semua Policy |
| Admin Sekolah seluruh modul operasional | Non-super-only otomatis; super-only DENY | SESUAI | `school` scope saat `school_id` tersedia |
| Guru sesuai penugasan | `assigned` di Policy | SESUAI | Wiring Policy |
| Wali Kelas tambahan | Role `wali_kelas` + kelas binaan | SESUAI | Wiring |
| Siswa hanya data yang menjadi haknya | `own` | SESUAI | Wiring |
| Kompatibilitas akun & tabel legacy | `users.role` dipertahankan; fallback diperketat | SESUAI | Fallback hanya masa transisi; gagal baca = deny |

## Ringkasan Keputusan untuk Persetujuan

1. Standar ability: `<resource>.<action>`, `system.` = super-only, registri wajib.
2. `Gate::before` hanya untuk permission terdaftar (bukan heuristik titik).
3. Policy didaftarkan eksplisit; aksi non-model memakai Gate/service otorisasi (DTO hanya bila memang perlu).
4. Default deny; fallback legacy hanya untuk akun belum dimigrasikan selama masa transisi.
5. Evaluasi `roles.is_active`/`roles.is_super`: ditunda (lihat bagian evaluasi).
6. Matriks permission di atas menjadi acuan wiring.

## File Terkait
- Dokumen ini: `docs/FASE3_KONTRAK_OTORISASI_RBAC.md`
- Rancangan awal: `docs/FASE3_RANCANGAN_OTORISASI.md`
- Audit 2.4: ringkasan di percakapan (belum ada file terpisah)
