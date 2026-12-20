# Laporan Demo 1.000 Siswa & Audit Fungsi Web Sekolah Cerdas

- Tanggal: 20 Desember 2026
- Lingkup: `D:\sekolah-cerdas` (tidak menyentuh database SIMRS/RS)
- Status akhir: server berjalan di `http://localhost:3000`, `/health` = `ok` (`database: connected`)
- Hasil verifikasi end-to-end: **80 tes dijalankan, 80 lulus, 0 gagal, 8 temuan**
- Laporan mesin: `backups/verify-all-functions-20261220050942.txt` dan `.json`

---

## 1. Ringkasan Eksekutif

1. **Demo 1.000 siswa / 30 kelas** berhasil diisi dan diverifikasi:
   - SD: 334 siswa di 5A–5J
   - SMP: 333 siswa di 8A–8J
   - SMA: 333 siswa di 11A–11J
   - Setiap kelas berisi 33–34 siswa (data demo, tidak termasuk akun uji).
2. **Semua fungsi utama diuji end-to-end** (admin, guru, siswa, registrasi, reset password, upload, hak akses), dengan data uji berlabel `UJI-` / `[UJI-...]`.
   - Ditemukan bug form absensi & buku nilai pada data besar (hanya 21 dari 34 siswa terbaca); sudah diperbaiki dan diuji ulang hingga 80/80 lulus.
3. **Audit awal menemukan 8 temuan/gap fungsi & keamanan** (Bagian 6). Per 20/12/2026:
   - **Sudah diperbaiki:** password sementara reset admin tampil di HTML; token reset bocor ke log; log identifier `undefined`; sesi akun nonaktif masih berlaku; file orphan saat CSRF upload gagal. Diuji ulang 15/15 lulus.
   - **Belum diperbaiki:** `/admin/users` & `/admin/roster` dibatasi 500 baris tanpa pencarian/paginasi; input nilai dengan judul sama membuat duplikat.
4. **Fitur CRUD edit/hapus belum tersedia** di banyak modul (hanya tambah/toggle/aktivasi), sehingga tidak dapat diuji dan dicatat sebagai gap.
5. **Artefak uji dipertahankan untuk audit.** Sempat dibersihkan lalu dipulihkan seluruhnya dari arsip (8 akun uji, 4 tahun ajaran uji, 4 kelas uji, 4 mapel uji, 3 tugas, 77 nilai, 1 sesi absensi, 8 pengumuman, 5 file upload). Ringkasan: `LAPORAN_PERBAIKAN_KEAMANAN_DAN_CLEANUP.md`.

---

## 2. Data Demo 1.000 Siswa

### 2.1 Sebaran kelas aktif (`2026/2027`)

| Jenjang | Kelas | Siswa per kelas | Total |
|---|---|---|---:|
| SD | 5A–5J (10 kelas) | 33–34 | 334 |
| SMP | 8A–8J (10 kelas) | 33–34 | 333 |
| SMA | 11A–11J (10 kelas) | 33–34 | 333 |
| **Total** | **30 kelas** | **33–34** | **1.000** |

### 2.2 Data contoh akademik (hasil `seed-demo-1000`)

| Data | Jumlah |
|---|---:|
| Akun siswa demo | 1.000 |
| Akun guru demo | 4 |
| Akun admin | 2 |
| Daftar induk siswa demo | 1.000 |
| Kelas aktif | 30 |
| Penugasan guru-mapel-kelas | 90 |
| Jadwal pelajaran (tanpa bentrok) | 90 |
| Tugas | 63 |
| Nilai | 2.009 |
| Sesi absensi | 33 |
| Record absensi | 1.009 |
| Pengumuman | 3 |

### 2.3 Database & tabel

- Tahun ajaran aktif: `2026/2027` (sudah dikembalikan setelah uji aktivasi tahun ajaran baru).
- **Artefak uji dipertahankan untuk audit** (sempat dibersihkan 20/12/2026 12:44 lalu dipulihkan seluruhnya 20/12/2026 12:52 atas permintaan user; lihat `LAPORAN_PERBAIKAN_KEAMANAN_DAN_CLEANUP.md`). Jumlah saat ini (gabungan demo + uji):

| Tabel | Jumlah |
|---|---:|
| `users` | 1.014 (1.000 siswa demo + 4 guru demo + 2 admin + 8 akun uji) |
| `student_registry` | 1.004 |
| `classes` | 34 (30 aktif + 4 kelas tahun ajaran uji) |
| `subjects` | 13 (9 demo + 4 uji) |
| `teaching_assignments` | 94 |
| `timetable` | 94 |
| `assignments` | 66 |
| `assignment_submissions` | 3 |
| `grades` | 2.086 (2.009 demo + 77 uji) |
| `attendance_sessions` | 34 |
| `attendance_records` | 1.043 |
| `announcements` | 11 |
| `password_reset_tokens` | 4 |
| File di `storage/uploads` | 5 file PDF uji (3 lampiran + 2 orphan) |

### 2.4 Backup & pemulihan

- Backup database sebelum demo 1000:
  - File: `D:\sekolah-cerdas\backups\sekolah_cerdas_backup_20261220045918.sql`
  - Ukuran: 47.856 byte
  - Dibuat dengan `mysqldump` (sukses).
- Backup database sebelum cleanup artefak uji (tidak jadi dipakai karena cleanup dibatalkan): `backups/sekolah_cerdas_sebelum_cleanup_20261220-124336.sql` (720.712 byte).
- Arsip baris uji: `backups/uji-artifacts-archive-20261220054413.json` (dipakai untuk memulihkan artefak uji).
- Log cleanup: `backups/cleanup-uji-artifacts-20261220054413.txt`.
- Log pemulihan tercatat di `audit_logs` (`maintenance.uji_artifacts_restored`).
- Backup file kode sebelum diubah: lihat Bagian 4.

---

## 3. Script & Perintah Baru

| Script npm | Perintah | Fungsi |
|---|---|---|
| `db:seed-demo` | `node scripts/seed-demo-1000.js` | Mengisi 1.000 siswa / 30 kelas + contoh data akademik. **Idempoten** (dijalankan ulang: semua penambahan 0, jumlah data tetap). |
| `db:cleanup-uji` | `node scripts/cleanup-uji-artifacts.js` | Pembersihan artefak `UJI-*`/`[UJI-*]`; default dry-run, eksekusi dengan `--apply`. Mengarsipkan data + mencatat audit log. |
| `verify:functions` | `node scripts/verify-all-functions.js` | Uji end-to-end 80 skenario; menulis laporan ke `backups/verify-all-functions-<stamp>.txt/.json`. |
| `verify:security` | `node scripts/verify-security-fixes.js` | Uji perbaikan keamanan 15 skenario; membuat dan menghapus sendiri akun uji sementara. |
| `check` | `npm run check` | `node --check` seluruh route, middleware, dan script. |

Contoh menjalankan verifikasi (server harus aktif; hanya untuk database demo):

```powershell
$env:SERVER_LOG = 'C:\path\ke\log-server.out'
npm run verify:functions
```

Catatan: `seed-demo-1000.js` tidak mencetak password. Password siswa demo mengikuti `SEED_STUDENT_PASSWORD` di `.env`. `scripts/seed.js` juga sudah diperbaiki agar tidak lagi mencetak password demo.

Dokumentasi singkat sudah ditambahkan ke `README.md`.

---

## 4. Perubahan Kode & Backup

| File diubah | Perubahan | File backup |
|---|---|---|
| `src/db/pool.js` | `allowPublicKeyRetrieval` hanya untuk host loopback | `src/db/pool.js.bak-20261220-024443` |
| `scripts/seed.js` | Tidak mencetak password akun demo | `scripts/seed.js.bak-20261220-024443` |
| `src/routes/student.js` | Perbaikan bug destructuring ganda pada dashboard siswa | `src/routes/student.js.bak-20261220-112717` |
| `src/views/teacher/attendance.ejs` | Nama field `status[ID]` → `status[id_<ID>]` (dan `checked_in_at`, `note`) agar ID numerik tidak diubah parser form menjadi array | `src/views/teacher/attendance.ejs.bak-20261220-120835` |
| `src/views/teacher/gradebook.ejs` | Nama field `score[ID]` → `score[id_<ID>]` | `src/views/teacher/gradebook.ejs.bak-20261220-120835` |
| `src/routes/teacher.js` | Membaca kunci `id_<studentId>` untuk absensi & nilai | `src/routes/teacher.js.bak-20261220-120835` |
| `package.json` | Tambah script `db:seed-demo`, `verify:functions`, `db:cleanup-uji`, `verify:security`, perbarui `check` | `package.json.bak-20261220-120950`, `package.json.bak-20261220-124432` |
| `README.md` | Tambah dokumentasi demo 1.000 siswa, verifikasi, cleanup & keamanan | `README.md.bak-20261220-120950`, `README.md.bak-20261220-124432` |
| `scripts/seed-demo-1000.js` | **Baru** — seed 1.000 siswa / 30 kelas | — |
| `scripts/verify-all-functions.js` | **Baru** — uji end-to-end 80 skenario | — |
| `scripts/cleanup-uji-artifacts.js` | **Baru** — cleanup artefak uji terkontrol + arsip + audit log | — |
| `scripts/verify-security-fixes.js` | **Baru** — uji perbaikan keamanan 15 skenario | — |
| `src/routes/auth.js` | Token/URL reset tidak dicetak ke log; query memilih `u.identifier` | `src/routes/auth.js.bak-20261220-124432` |
| `src/routes/admin.js` | Reset password memakai password pilihan admin (tanpa menampilkan password di flash); toggle nonaktif menghapus sesi; reset menghapus sesi | `src/routes/admin.js.bak-20261220-124432` |
| `src/views/admin/users.ejs` | Form reset password dengan input password + konfirmasi | `src/views/admin/users.ejs.bak-20261220-124432` |
| `src/middleware/auth.js` | `requireAuth` cek `is_active`, role, `must_change_password` ke DB | `src/middleware/auth.js.bak-20261220-124432` |
| `src/middleware/upload.js` | Hapus file upload jika verifikasi CSRF gagal | `src/middleware/upload.js.bak-20261220-124432` |
| `src/routes/student.js` | Hapus file upload saat gagal/tugas tidak ditemukan; hapus file lama saat ganti lampiran | `src/routes/student.js.bak-20261220-124432` |

### Bug penting yang ditemukan & diperbaiki saat uji

- Form absensi dan buku nilai memakai nama field `status[<id>]` dan `score[<id>]`. Untuk ID siswa yang besar (mis. `6`, `7`, `8`, `16`, `17`, …), parser `express.urlencoded({ extended: true })` (modul `qs`) mengubah kunci numerik menjadi indeks array sehingga hanya 21 dari 34 siswa yang terkirim/terbaca.
- Perbaikan: gunakan prefiks non-numerik `id_<id>` di view dan route. Setelah perbaikan, absensi 34 siswa tersimpan lengkap (32 hadir, 1 terlambat, 1 sakit) dan update status tanpa duplikasi, serta 34 nilai berhasil disimpan.

---

## 5. Hasil Verifikasi End-to-End (80/80 Lulus)

Ringkasan per area (detail per tes ada di `backups/verify-all-functions-20261220050942.txt`):

| Area | Cakupan yang diuji | Status |
|---|---|---|
| Data demo | 1.000 siswa, 30 kelas, sebaran 33–34, penugasan & jadwal lengkap | Lulus |
| Publik | `/health`, halaman 404 | Lulus |
| Admin | Login demo `ADMIN001`, dashboard, `/admin/users`, `/admin/roster`, buat guru, reset password guru, buat tahun ajaran/kelas/mapel/penugasan, jadwal sukses + tolak bentrok, tolak kelas duplikat, pengumuman semua & kelas, tambah daftar induk, tolak POST tanpa CSRF (403), aktifkan/kembalikan tahun ajaran, laporan/jadwal/pengumuman, logout | Lulus |
| Registrasi & reset password | `GET/POST /register` aktivasi mandiri, `forgot-password` membuat token, reset via token (password berubah, token sekali pakai), login siswa baru | Lulus |
| Keamanan password | Login password sementara → wajib ganti password, blokir akses `/teacher` sebelum ganti, ganti password paksa, logout hapus sesi, login password baru, nonaktif/aktif akun | Lulus |
| Guru | Login `GURU001`, dashboard, absensi 5A (simpan + update tanpa duplikasi), tolak mapel tidak ditugaskan (403), buat & publikasikan tugas, buku nilai 34 siswa, nilai pengumpulan + umpan balik, tolak guru lain menilai tugas bukan miliknya, lihat pengumpulan | Lulus |
| Siswa | Login `SD001`, dashboard, daftar tugas, submit tugas + upload PDF, tolak MIME tidak diizinkan, tolak CSRF multipart (403), lihat nilai/umpan balik, halaman Nilai & Laporan | Lulus |
| Hak akses file | Pemilik siswa/guru/admin boleh unduh (200), siswa lain/guru lain ditolak (403), tanpa login diarahkan ke `/login` | Lulus |
| Otorisasi role | Siswa ditolak `/admin` & `/teacher` (403), guru ditolak `/admin` & `/student` (403), admin ditolak `/teacher` (403) | Lulus |
| Relasi data | Update absensi tidak menduplikasi record, statistik dashboard sesuai DB | Lulus |

---

## 6. Fungsi Web yang Kurang / Temuan & Risiko

### 6.1 Terbukti saat pengujian

| No | Temuan | Bukti | Status |
|---:|---|---|---|
| 1 | Daftar pengguna admin dibatasi 500 tanpa pencarian/paginasi/filter | `/admin/users` menampilkan 500 dari akun yang ada | **Belum diperbaiki** |
| 2 | Daftar induk siswa dibatasi 500 tanpa pencarian/paginasi/filter | `/admin/roster` menampilkan 500 dari 1.000 record | **Belum diperbaiki** |
| 3 | Password sementara hasil reset admin ditampilkan di halaman (flash/HTML) | Flash `/admin/users` memuat password sementara | **Diperbaiki** — admin mengisi password sendiri; flash tidak memuat password |
| 4 | Token reset password bocor ke log server pada mode development | Link reset lengkap termasuk token dicetak ke log | **Diperbaiki** — log dev hanya mencatat identifier tanpa URL/token; log lama sudah disanitasi |
| 5 | Log link reset menulis identifier `undefined` | Log: `Password reset link for undefined` | **Diperbaiki** — query memilih `u.identifier`; log terbaru menampilkan identifier benar |
| 6 | Akun yang dinonaktifkan masih bisa memakai sesi yang sudah login | Sesi guru tetap HTTP 200 di `/teacher` | **Diperbaiki** — sesi dihapus saat nonaktif dan `requireAuth` cek `is_active` ke DB |
| 7 | Input nilai dengan judul sama membuat baris duplikat | Kirim ulang buku nilai menambah baris (34 → 35) | **Belum diperbaiki** — belum ada update/unique constraint per siswa-mapel-judul |
| 8 | File upload tersimpan ke disk sebelum verifikasi CSRF | CSRF salah → HTTP 403 tetapi file tetap tertulis | **Diperbaiki** — file dihapus saat CSRF gagal/gagal simpan; file lama dihapus saat ganti lampiran |

Verifikasi perbaikan keamanan: `backups/verify-security-fixes-20261220054607.txt` (**15/15 lulus**).

### 6.2 Gap fitur berdasarkan pembacaan kode (belum tersedia / perlu pengembangan)

1. **Tidak ada edit/hapus** untuk: pengguna, kelas, mata pelajaran, penugasan guru, jadwal, tahun ajaran (hanya aktivasi), pengumuman, tugas, nilai, absensi, serta tidak ada hapus lampiran.
2. **Tidak ada pencarian/paginasi/ekspor** pada daftar besar (pengguna, daftar induk); belum ada import/export data (Excel/CSV) atau sinkronisasi Dapodik.
3. **Belum ada rapor resmi/cetak PDF**; laporan siswa & laporan sekolah hanya halaman web.
4. **Belum ada proses kenaikan kelas, mutasi siswa, atau rollover tahun ajaran** (penanganan siswa per tahun ajaran).
5. **Submit ulang tugas menimpa pengumpulan sebelumnya** tanpa riwayat versi.
6. **Reset password via email belum berfungsi** karena SMTP belum dikonfigurasi.
7. **Belum ada antivirus/scan file upload**; validasi MIME hanya berdasarkan input browser/klaim multipart.
8. **Rate limiter masih in-memory** (ter-reset saat restart, tidak cocok multi-instance).
9. **Email pengguna belum unik** di schema; constraint integritas data masih lemah.
10. **Pengumuman belum tampil untuk guru di dashboard guru** (hanya di sisi siswa/admin).
11. **Konfigurasi masih mode pengembangan**: HTTP biasa, `NODE_ENV=development`, `.env` memakai `DB_USER=root` karena akun MySQL `sekolah_app` terkendala host grant (`'sekolah_app'@'127.0.0.1'` vs `localhost`). Perlu persetujuan user sebelum memperbaiki akun DB.
12. **Belum ada backup/monitoring otomatis** (backup SQL dijalankan manual).
13. **Kebersihan kredensial**: kredensial demo masih aktif; password admin/root pernah terekspos di riwayat chat sebelumnya sehingga sebaiknya dirotasi saat produksi.

---

## 7. Artefak Uji — Dipertahankan & Dipulihkan (20/12/2026)

Artefak uji dari 4 putaran (`DU7QL`, `DV4IW`, `DWL9G`, `DZFHD`) **dipertahankan untuk audit kegagalan**. Sempat dihapus pukul 12:44 lalu dipulihkan pukul 12:52 dari `backups/uji-artifacts-archive-20261220054413.json` via `scripts/restore-uji-artifacts.js`.

| Jenis | Jumlah |
|---|---:|
| Akun uji (`UJI-GURU-*`, `UJI-REG-*`) | 8 |
| Daftar induk uji | 4 |
| Tahun ajaran uji | 4 |
| Kelas uji `6A` | 4 |
| Mapel uji `SENI-*` | 4 |
| Penugasan & jadwal uji | 4 + 4 |
| Tugas `[UJI-*]` | 3 |
| Pengumpulan uji | 3 |
| Nilai `[UJI-*]` | 77 |
| Absensi uji (sesi + record) | 1 + 34 |
| Pengumuman `[UJI-*]` | 8 |
| Token reset uji | 4 |
| File upload uji (3 lampiran + 2 orphan) | 5 |

Catatan:
- 6 baris `user_sessions` akun uji tidak dapat dipulihkan karena arsip hanya menyimpan `session_id`/`expires` tanpa payload sesi; ini tidak memengaruhi data audit kegagalan.
- Audit DB: event `maintenance.uji_artifacts_cleanup` (id 95) dan `maintenance.uji_artifacts_restored`.
- Backup sebelum cleanup: `backups/sekolah_cerdas_sebelum_cleanup_20261220-124336.sql`.
- Log kegagalan yang dapat diaudit: `backups/verify-all-functions-20261220050729.txt` (7 kegagalan) dan laporan lulus final `backups/verify-all-functions-20261220050942.txt`.
- Uji keamanan terarah membuat 1 akun sementara `UJI-SEC-FAHIM` dan sudah dihapus kembali; jejaknya hanya di `audit_logs`.

**Dampak ke data demo**: data demo utuh (1.000 siswa demo, 30 kelas aktif, sebaran 33–34). Dashboard admin menampilkan 1.004 siswa aktif karena 4 akun siswa uji ikut terhitung.

---

## 8. Status Server & Browser

- Server: `npm start` berjalan di background, listening port 3000, `/health` = `ok`, database `connected`.
- Log server terakhir: `C:\Users\Admin\.local\share\opencode\shell\93a3cef1dcc9aaa26e868522a27170599dd8fdf6\sh_291fc37d7001hs2yv5gBYAw7hq.out`
- `npm run check` lulus setelah perubahan terakhir.
- Login web: `http://localhost:3000/login` (akun demo `admin` role admin, `ADMIN001` admin demo, `GURU001`, `SD001`). Kredensial tidak ditulis di laporan ini.

---

## 9. Rekomendasi Prioritas

**Sudah selesai (20/12/2026):**
- [x] Pemeriksaan `is_active` di `requireAuth` + hapus sesi saat akun dinonaktifkan.
- [x] Password sementara reset admin tidak lagi tampil di HTML (admin mengisi password sendiri).
- [x] Token/URL reset tidak lagi dicetak ke log; identifier di log sudah benar.
- [x] File upload CSRF gagal tidak lagi meninggalkan file orphan; file lama dihapus saat ganti lampiran.
- [x] Cleanup artefak uji + arsip + audit log; sanitasi log token reset.

**Belum selesai (prioritas berikutnya):**
1. Tambahkan paginasi + pencarian/filter pada `/admin/users` dan `/admin/roster` (masih LIMIT 500).
2. Tambahkan unique constraint / logika update untuk nilai per siswa-mapel-judul (atau fitur edit nilai).
3. Lengkapi CRUD edit/hapus untuk modul admin, guru, dan lampiran.
4. Konfigurasikan SMTP untuk reset password email (saat ini token tidak terkirim ke pengguna).
5. Tambahkan fitur export/import, cetak rapor/laporan PDF, dan proses tahun ajaran/kenaikan kelas.
6. Perbaiki akun MySQL `sekolah_app` (dengan persetujuan user) agar `.env` tidak memakai `root`.
7. Tambahkan rate limiter persisten, validasi antivirus upload, backup otomatis, dan monitoring.
8. Rotasi password akun admin web/`ADMIN001`/MySQL yang pernah terekspos di riwayat chat sebelum dipakai di luar demo lokal.

---

## 10. Pekerjaan Tersisa

- [x] Membersihkan artefak `UJI-*` (termasuk 2 file orphan) dengan arsip & audit log.
- [x] Memperbaiki kebocoran token reset di log, password sementara di HTML, sesi akun nonaktif, dan file orphan CSRF.
- [ ] Paginasi/pencarian `/admin/users` & `/admin/roster`.
- [ ] Unique constraint/update nilai untuk mencegah duplikasi.
- [ ] Perbaikan gap fungsi lain pada Bagian 6.2 & 9.
- [ ] Perbaikan akun DB `sekolah_app` dan konfigurasi SMTP.
- [ ] Rotasi kredensial yang pernah terekspos.
