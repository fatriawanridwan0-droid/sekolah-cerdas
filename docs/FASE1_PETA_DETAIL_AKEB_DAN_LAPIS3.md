# FASE 1 — Peta Detail A→B + Desain Lapis 3 (Dokumen)

- Tanggal: 2026-12-24
- Status: DRAFT desain (Fase 1, dokumentasi saja — **tanpa ubah kode/DB/config**)
- Dasar: Fase 0 (`docs/FASE0_KEPUTUSAN_KANONIK_B_SI_SEKOLAH.md`)
- Izin user (sesi ini): "izin fase 1" + konfirmasi poin 2 (level 2 = Admin) + konfirmasi jenjang: **Paud-TK-SD-SMP-SMA-SMK** (sesuai jenjang pendidikan di Indonesia)

## 1. Keputusan yang Dikunci di Fase 1

1. **Peta kanonik = B (`si_sekolah`)**.
2. **Jenjang (lengkap):** PAUD, TK, SD, SMP, SMA, SMK.
   - PAUD = jenjang paling awal (kelompok/usia dini).
   - TK = jenjang setelah PAUD (TK adalah jenjang pendidikan).
   - Lalu SD, SMP, SMA, SMK.
3. **Lapis 1 (identitas):** `users` (id) + level: 1 Super Admin, 2 Admin, 3 Guru/Staf, 4 Siswa, 5 Orang Tua.
4. **Lapis 2 (hak akses):** `role_khusus` + `role_hak_aksi` (sumber keputusan izin).
5. **Lapis 3 (menu/grup):** desain `groups` + `group_user` + `group_menus` dengan 2 level grup: `admin` dan `user_biasa` (desain dokumen; belum dieksekusi ke DB).
6. **Kanonik modul (nomor 3):** `users` (bukan data-user), `kelas` (bukan data-kelas), istilah baku `role` (bukan roll).

## 2. Desain Jenjang PAUD/TK (DIKUNCI oleh user)

Schema B saat ini: SD/SMP/SMA/SMK (`jenjang_pendidikan`, `program_keahlian` SMK). PAUD/TK perlu ditambah.

Keputusan user: **Paud-TK-SD-SMP-SMA-SMK** sesuai jenjang pendidikan di Indonesia. (Terkunci)

Usulan teknis (perlu konfirmasi detail tingkat sebelum eksekusi DB):

| urutan | singkatan | nama_jenjang | tingkat_mulai | tingkat_akhir | contoh tingkatan |
|---:|---|---|---:|---:|---|
| 0 | PAUD | Pendidikan Anak Usia Dini | 0 | 0 | Kelompok Bermain / KB |
| 1 | TK | Taman Kanak-Kanak | 1 | 2 | TK A (1), TK B (2) |
| 2 | SD | Sekolah Dasar | 1 | 6 | Kelas 1-6 |
| 3 | SMP | Sekolah Menengah Pertama | 7 | 9 | Kelas 7-9 |
| 4 | SMA | Sekolah Menengah Atas | 10 | 12 | Kelas 10-12 |
| 5 | SMK | Sekolah Menengah Kejuruan | 10 | 12 | Kelas 10-12 + program_keahlian |

Catatan keputusan yang perlu dikunci:
- Apakah PAUD punya sub-tingkat (Kelompok A/B) atau 1 tingkat saja?
- Apakah TK A/B dipetakan ke tingkat 1-2 (internal) atau kode terpisah.
- Penamaan tampilan di UI (mis. "Kelas 1" vs "TK A").

## 3. Desain 3-Lapis (Spesifikasi)

### Lapis 1 — Identitas (source of truth: siapa)
Tabel utama: `users` (B)
- Kunci: `users.id`
- Level (`level_id`): 1 Super Admin, 2 Admin, 3 Guru/Staf, 4 Siswa, 5 Orang Tua
- Profil detail dipisah per jenis (profil guru/staf, profil siswa, profil ortu) — sesuai pola schema B.
- Aturan: semua akun yang bisa login harus punya `users.id`.

### Lapis 2 — Hak Akses (source of truth: boleh apa)
Tabel utama: `role_khusus`, `role_hak_aksi` (B)
- Menentukan aksi yang diizinkan (lihat/tambah/ubah/hapus/approve/export/dll per modul/fitur).
- Enforcement: **backend wajib cek** (middleware/policy/gate/service). Frontend hanya menyembunyikan.
- Super Admin: akses penuh (tetap tercatat audit).
- Admin: akses operasional penuh sesuai kebijakan sekolah, kecuali aksi yang ditandai khusus super-admin (jika ada).

### Lapis 3 — Grup Menu (source of truth: tampil apa)
Tujuan: menyaring menu/modul agar relevan.

Usulan tabel (belum ada di schema B, perlu ditambah di Fase 2):

#### `groups`
- `id` (PK)
- `code` (unique, mis. `super_admin`, `admin`, `staf_tu`, `guru`, `siswa`, `ortu`)
- `name`
- `group_level` ENUM('admin','user_biasa') NOT NULL  ← aturan 2 level yang diminta
- `is_active` TINYINT(1) DEFAULT 1
- `description` NULL
- audit (`created_by/created_at/updated_by/updated_at`)

#### `group_user`
- `id` (PK)
- `group_id` (FK groups)
- `user_id` (FK users)
- UNIQUE(`group_id`,`user_id`)
- audit

#### `group_menus` (atau `menu_items` + pivot)
Pilihan desain:
- Opsi sederhana: `group_menus` (group_id, menu_key, can_view)
- Opsi normal: tabel `menus` (master menu/modul) + `group_menu_permissions` (pivot)

Usulan minimum yang jelas:
- `menus`: `id`, `key` (unique, mis. `admin.users`, `teacher.attendance`), `label`, `route_name/path`, `parent_id` NULL, `sort_order`, `is_active`
- `group_menu`: `group_id`, `menu_id`, `can_view` (default 1), UNIQUE(group_id,menu_id)

Aturan Lapis 3:
- Menu tampil jika: user aktif + punya group + group punya `can_view` untuk menu tersebut.
- Lapis 3 **hanya visibilitas menu**, bukan izin aksi. Izin aksi tetap Lapis 2.
- Jika Lapis 3 tampil tapi Lapis 2 tolak → backend tetap tolak (aman).
- Jika Lapis 2 izinkan tapi Lapis 3 sembunyikan → menu tidak tampil (bisa dibuka via URL hanya jika memang diizinkan? **rekomendasi: tetap butuh Lapis 2**; URL langsung tetap dicek Lapis 2).

## 4. Pemetaan Detail A → B (per domain/kolom utama)

> Sumber bukti: `database/schema.sql` (A), `schema-db-sekolah.sql` (B), routes/controllers Laravel. Ini peta desain; bukan migrasi.

### 4.1 Identitas / Auth

| A (`sekolah_cerdas`) | B (`si_sekolah`) | Arah |
|---|---|---|
| `users.id` (BIGINT) | `users.id` (INT UNSIGNED) | Perlu mapping ID saat migrasi |
| `users.identifier` (NIP/NIS/login) | `users.username` / `users.email` (perlu konfirmasi pemakaian identifier) | Keputusan: apakah `identifier` disimpan sebagai `username` atau kolom tambahan |
| `users.full_name` | `users.nama_lengkap` | Langsung map |
| `users.email` | `users.email` | Langsung map (unik) |
| `users.password_hash` (bcrypt) | `users.password` (bcrypt/argon2) | Bisa dipertahankan bila format kompatibel |
| `users.role` ENUM(admin,teacher,student) | `users.level_id` (1-5) | Map: admin→1/2, teacher→3, student→4; ortu baru→5 |
| `users.class_id` | profil siswa / relasi kelas di B | Pindah ke struktur profil/relasi B |
| `users.is_active` | `users.status` | Map nilai |
| `users.must_change_password` | (belum terlihat di potongan B) | Perlu kolom/fitur setara di B |
| `password_reset_tokens` | (cek B) | Perlu setara |
| `sessions` (Laravel) | tabel sesi Laravel / mekanisme B | Perlu keputusan teknis |

### 4.2 Akademik Master

| A | B | Arah |
|---|---|---|
| `levels` (SD/SMP/SMA) | `jenjang_pendidikan` + `tingkatan` | B lebih lengkap (tambah PAUD/TK/SMK) |
| `academic_years` | `tahun_ajaran` | Map field nama/tanggal/status |
| `classes` | `kelas` (+ wali_kelas_id, ruang, program_keahlian) | Map; B lebih kaya |
| `subjects` | `mata_pelajaran` | Map |
| `teaching_assignments` | `pengajaran_guru` | Map; B pakai profil guru |
| `timetable` | slot_waktu/jadwal terkait (perlu konfirmasi tabel final B) | Perlu cek detail schema B |

### 4.3 Operasional Belajar

| A | B | Arah |
|---|---|---|
| `attendance_sessions` + `attendance_records` | modul presensi siswa/guru/izin (B) | Struktur beda; perlu mapping detail |
| `assignments` + `assignment_submissions` + `assignment_submission_versions` | modul tugas/nilai B (perlu konfirmasi tabel) | Struktur beda |
| `grades` | tabel nilai B | Struktur beda |
| `announcements` | (perlu konfirmasi di B) | Gap mungkin ada |

### 4.4 Administrasi / Keamanan

| A | B | Arah |
|---|---|---|
| `audit_logs` | `log_aktivitas` / audit di B | Map event/actor/detail |
| RBAC kode (`roles/permissions/role_permissions/user_roles`) | `role_khusus` + `role_hak_aksi` | Selaraskan ke lapis 2 |
| `groups/group_user` (migrasi A) | Lapis 3 baru (desain di dokumen ini) | Ganti dengan desain lapis 3 |
| `app_settings` | `pengaturan_sekolah` / setting B | Cek kecocokan |

## 5. Pemetaan Modul Laravel (A) ke Keputusan Kanonik

| Modul/Route A | Status | Target B |
|---|---|---|
| `/admin/users` | DOBEL dengan data-user | **KANONIK** (diselaraskan ke model user B) |
| `/admin/data-user` | DOBEL | ARSIP/GABUNG ke users |
| `/admin/roster` | terkait siswa | Gabung ke alur siswa/registrasi B |
| `/admin/classes` | DOBEL dengan data-kelas | **KANONIK** → `kelas` |
| `/admin/data-kelas` | DOBEL | ARSIP/GABUNG ke kelas |
| `/admin/roles` | dobel konsep dengan roll | **KANONIK istilah role** (selaras Lapis 2) |
| `/admin/roll` | dobel/nama tidak baku | ARSIP/BUANG |
| `/admin/si-sekolah` | jembatan baca DB B | Sementara referensi; nanti jadi native B |
| `/admin/sekolah` | setting sekolah | Selaraskan ke `pengaturan_sekolah` B |
| `/admin/group` | calon lapis 3 | Rancang ulang jadi Lapis 3 final |
| Modul guru/siswa (attendance/assignments/grades/report) | aktif di A | Dipetakan ke modul B bertahap |

## 6. Gap Teknis yang Harus Diselesaikan (masuk Fase 2)

1. Tambah PAUD & TK di `jenjang_pendidikan` + `tingkatan` (dan aturan validasi).
2. Tambah tabel Lapis 3 (`groups/group_user/menus/group_menu`) sesuai desain.
3. Pastikan kolom setara `must_change_password`, reset token, session strategy di B/app.
4. Pastikan modul B mencakup: pengumuman, upload file generik, rapor PDF, impersonasi, kenaikan kelas.
5. Buat migrasi baseline B yang bisa `fresh install` untuk 1 sekolah.
6. Rencana migrasi data A→B (ID map, password hash, relasi kelas/siswa/nilai).

## 7. Risiko & Kontrol

| Risiko | Dampak | Kontrol |
|---|---|---|
| Mapping ID salah saat migrasi A→B | data nyasar | tabel mapping ID + dry-run + backup |
| Password tidak kompatibel | user tidak bisa login | uji verifikasi hash sebelum cutover |
| Lapis 2/3 tidak selaras | menu tampil tapi ditolak / sebaliknya | matriks uji akses per role+group |
| Duplikat modul belum dimatikan | data masuk ke dua jalur | freeze/hide route non-kanonik sebelum migrasi |
| PAUD/TK belum final | struktur kelas awal salah | kunci keputusan jenjang sebelum Fase 2 |

## 8. "Selesai Fase 1" — Yang Sudah Dihasilkan

- Dokumen ini: peta detail A→B (tingkat domain/kolom utama), desain 3-lapis, usulan PAUD/TK, gap, risiko.
- Belum ada perubahan kode/DB/config/file lain.

## 9. Butuh Izin Fase 2 (berikutnya)

Jika Anda setuju, Fase 2 yang saya usulkan (masih bisa dibatasi dokumen/skema draft dulu):
1. Kunci final PAUD/TK (nama/singkatan/urutan/tingkat).
2. Kunci desain tabel Lapis 3 (nama tabel & field final).
3. Buat **draft SQL/migrasi** untuk tambahan PAUD/TK + Lapis 3 (sebagai file draft, belum dijalankan ke DB).

Balas: **"izin fase 2 draft saja"** untuk saya buat draft skema (belum eksekusi ke DB), atau sebutkan koreksi dulu.
