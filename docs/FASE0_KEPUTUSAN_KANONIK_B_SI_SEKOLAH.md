# FASE 0 — Keputusan Kanonik (Peta B / si_sekolah)

- Tanggal: 2026-12-24
- Status: DRAFT keputusan (disetujui user untuk Fase 0 dokumentasi saja)
- Ruang lingkup: 1 sekolah, data kompleks lintas jenjang
- Izin user (sesi ini): "1. Ya 2. semua dan tabhakan paud juga 3. setuju 4. izin fase 0"

## 1. Keputusan Inti

1. **Peta kanonik = B (`si_sekolah`)**. (YA)
2. Aplikasi Laravel yang berjalan sekarang (`sekolah_cerdas`, skema `database/schema.sql`) diperlakukan sebagai **sistem aktif lama (A)** yang akan dipetakan/dimigrasikan ke B secara bertahap.
3. **Belum ada perubahan kode/DB/config** pada Fase 0 ini. Dokumen ini hanya peta keputusan.

## 2. Cakupan Jenjang (diputuskan)

Jenjang yang harus didukung: **PAUD, TK, SD, SMP, SMA, SMK** (semua).

Catatan gap (berdasarkan `schema-db-sekolah.sql` yang dilampirkan):
- Schema B saat ini eksplisit menyebut SD, SMP, SMA, SMK (`jenjang_pendidikan`, `program_keahlian` untuk SMK).
- **PAUD/TK belum eksplisit** di seed/contoh jenjang. Perlu ditambah sebagai jenjang formal di peta B (keputusan nama/singkatan/urutan/tingkat perlu dikunci, mis. PAUD/TK sebagai jenjang awal).

## 3. Model 3-Lapis (disetujui)

### Lapis 1 — Identitas User (siapa orangnya)
Sumber: tabel `users` (peta B) + profil terpisah. Setiap entitas punya ID.

Level yang disetujui (sesuai schema B):
- 1 = Super Admin
- 2 = Admin IT / Admin
- 3 = Guru/Staf
- 4 = Siswa
- 5 = Orang Tua

Catatan: perlu konfirmasi istilah tampil "Admin IT" vs "Admin" di UI, tapi struktur level disetujui.

### Lapis 2 — Hak Akses / Keputusan Sistem (boleh ngapain)
Sumber: `role_khusus` + `role_hak_aksi` (schema B).
Prinsip: hak akses diputuskan oleh lapis ini (enforcement di backend), bukan hanya sembunyi tombol.

### Lapis 3 — Grup Menu / Visibilitas Modul (lihat apa)
Tujuan: user hanya melihat menu/modul relevan; admin tidak melihat modul yang tidak relevan.

Aturan yang diminta user:
- Di dalam grup ada **2 level: admin, dan user biasa**.

Status gap: schema B yang dilampirkan **belum menunjukkan tabel group/menu**. Laravel A punya migrasi `groups/group_user/role_user/rolls` (struktur A) tetapi tidak sama dengan peta B. 
**Perlu desain tabel lapis 3** (kandidat nama: `groups`, `group_user`, `group_menus`/`menu_permissions`) yang selaras dengan Lapis 1 & 2.

## 4. Keputusan Modul Kanonik (Nomor 3)

Prinsip: **1 urusan = 1 pintu = 1 tabel/nama kanonik**.

| Urusan | Yang ada sekarang (dobel/paralel) | Kanonik yang dipilih | Tindakan rencana |
|---|---|---|---|
| Pengguna | `/admin/users` (A) dan `/admin/data-user` (A) | **`users` (peta B) sebagai kanonik** | Gabung/arsipkan `data-user`; satu modul pengguna |
| Kelas | `/admin/classes` (A) dan `/admin/data-kelas` (A) | **`kelas` (peta B) sebagai kanonik** | Gabung/arsipkan `data-kelas`; satu modul kelas |
| Role/izin | `/admin/roles` + kode `roles/user_roles` vs `/admin/roll` + migrasi `rolls/role_user` | **Istilah baku `role`** (bukan `roll`) | Buang/arsipkan `roll`; selaraskan ke `role_khusus/role_hak_aksi` (lapis 2) + group (lapis 3) |

Catatan: ini keputusan arah. Eksekusi (hide route/arsip file/migrasi) butuh izin fase berikutnya.

## 5. Peta Sistem (Kondisi Saat Ini)

### Rumah A — Sistem aktif (Laravel sekarang)
- DB: `sekolah_cerdas`
- Skema: `database/schema.sql` (users, classes, subjects, teaching_assignments, timetable, attendance, assignments, grades, announcements, password_reset_tokens, audit_logs, app_settings)
- App: `laravel/` (Laravel 12), routes/modul aktif termasuk admin/guru/siswa + modul paralel.
- Migrasi Laravel: hanya 5 file (sekolah, groups, group_user, role_user, rolls) — **tidak merepresentasikan penuh skema A**.
- Sisa legacy: root `src/` (Node lama), `node_modules` root, skrip `scripts/`.

### Rumah B — Peta kanonik target (si_sekolah)
- DB rancangan: `si_sekolah` (schema dilampirkan: `schema-db-sekolah.sql`, 43 tabel, trigger, prosedur, view)
- Cakupan desain: identitas/profil, jenjang/tingkatan/kelas, akademik, kepegawaian, presensi, keuangan/SPP, role_khusus/role_hak_aksi, audit/log.
- Uji yang ada (dilampirkan): `uji-trigger-kode.sh`, `uji-akademik-trigger.sh`, `uji-modul-presensi-keuangan.sh` (transaksi + ROLLBACK, target DB `si_sekolah`).
- Koneksi di app saat ini: `App\Support\SiSekolahRead` membaca koneksi `si_sekolah` (read-only view/master) + route `/admin/si-sekolah`.

## 6. Pemetaan A → B (Tingkat Tinggi, untuk Fase 1+)

> Pemetaan detail kolom akan dibuat saat Fase 1 (butuh izin). Ini peta arah.

| Domain | A (sekolah_cerdas) | B (si_sekolah) | Catatan |
|---|---|---|---|
| User/login | `users` (identifier, role enum, class_id) | `users` (username/email, level_id, kode_undangan_id) + profil_* | Perlu strategi migrasi password hash & identifier |
| Tahun ajaran | `academic_years` | `tahun_ajaran` | Penamaan/field beda |
| Jenjang/tingkat | `levels` + `classes.grade_number` | `jenjang_pendidikan` + `tingkatan` | B lebih normal |
| Kelas | `classes` | `kelas` | Penambahan wali/ruang/program keahlian di B |
| Mapel | `subjects` | `mata_pelajaran` | - |
| Penugasan guru | `teaching_assignments` | `pengajaran_guru` | B terkait profil_guru_staf |
| Jadwal | `timetable` | (cek tabel jadwal/slot di B) | Perlu konfirmasi nama tabel B |
| Absensi | `attendance_sessions/records` | modul presensi di B | Struktur beda |
| Tugas/nilai | `assignments/submissions/grades` | modul nilai/tugas di B | Struktur beda |
| Pengumuman | `announcements` | (cek di B) | Perlu konfirmasi |
| RBAC | `roles/permissions/user_roles/...` (dipakai kode, tidak ada di schema.sql) | `role_khusus` + `role_hak_aksi` | Konsep selaras dengan lapis 2 |
| Menu/group | `groups/group_user` (migrasi A) | GAP (belum ada) | Perlu desain lapis 3 |
| Audit | `audit_logs` | `log_aktivitas` (sesuai catatan schema) | Perlu konfirmasi struktur |

## 7. Gap yang Harus Diputuskan Sebelum Eksekusi

1. **PAUD/TK**: nama resmi, singkatan, urutan, rentang tingkat/kelompok (mis. PAUD/TK A-B) di `jenjang_pendidikan`/`tingkatan`.
2. **Istilah level 2**: "Admin IT" (schema B) vs "Admin" (bahasa user) — satu istilah tampil.
3. **Desain Lapis 3 (group menu)**: struktur tabel, relasi ke user/role, aturan "2 level admin + user biasa", dan sumber daftar menu/modul.
4. **Strategi migrasi A→B**: big-bang vs bertahap (strangler), mapping ID, migrasi password/identifier, backup & rollback.
5. **Modul B yang belum dipetakan ke kebutuhan app aktif**: pengumuman, file upload generik, rapor PDF, impersonasi admin, kenaikan kelas/rollover.
6. **Satu DB atau dua DB sementara**: saat transisi, apakah app baca B saja atau dual-read (risiko sinkronisasi).

## 8. Risiko Utama (kalau langsung eksekusi tanpa rencana)

- Kehilangan/pecah data saat pindah peta (A→B beda struktur).
- Auth/password tidak cocok (format hash/identifier beda).
- Modul jalan di A putus karena tabel B berbeda nama/relasi.
- Lapis 3 belum ada → menu tetap tidak terkontrol rapi.

## 9. Rencana Fase Berikutnya (butuh izin terpisah)

- **Fase 1 (butuh izin):** peta detail A→B per kolom + desain lapis 3 (group menu) + keputusan gap PAUD/istilah.
- **Fase 2 (butuh izin):** siapkan baseline migrasi/schema B final (termasuk PAUD/TK + group menu), tanpa menyentuh data produksi.
- **Fase 3 (butuh izin + backup):** sambungkan/migrasikan aplikasi ke peta B bertahap.
- **Fase 4 (butuh izin):** uji & verifikasi.

## 10. Bukti Referensi

- `D:\sekolah-cerdas\database\schema.sql` (peta A)
- `D:\sekolah-cerdas\si_sekolah\schema-db-sekolah.sql` (peta B di repo)
- `C:\Users\Admin\Downloads\schema-db-sekolah.sql` (peta B dilampirkan user)
- `C:\Users\Admin\Downloads\uji-trigger-kode.sh`
- `C:\Users\Admin\Downloads\uji-akademik-trigger.sh`
- `C:\Users\Admin\Downloads\uji-modul-presensi-keuangan.sh`
- `D:\sekolah-cerdas\laravel\routes\admin.php`
- `D:\sekolah-cerdas\laravel\app\Support\SiSekolahRead.php`
- `D:\sekolah-cerdas\laravel\database\migrations\*` (5 file)
- `D:\sekolah-cerdas\docs\AUDIT_AKSES_3LEVEL_2026-12-22.md` (konteks audit akses sebelumnya)
