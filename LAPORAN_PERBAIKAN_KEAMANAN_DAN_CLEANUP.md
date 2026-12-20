# Laporan Pembersihan Artefak Uji & Perbaikan Kebocoran Data

- Tanggal: 20 Desember 2026
- Lingkup: `D:\sekolah-cerdas`
- Status akhir: server berjalan, `/health` = `ok` (`database: connected`)
- Database saat ini: **artefak uji dipulihkan seluruhnya dan dipertahankan untuk audit**; 1.014 users, 30 kelas aktif + 4 kelas uji, 3 submission uji, 5 file uji di `storage/uploads`
- Verifikasi perbaikan keamanan: **15/15 lulus** (`backups/verify-security-fixes-20261220054607.txt`)
- **Catatan penting:** pembersihan artefak uji (Bagian 1) telah **dibatalkan/dipulihkan** pada 20/12/2026 atas permintaan user agar data & jejak kegagalan tetap ada untuk audit. Lihat Bagian 1.4.

---

## 1. Pembersihan Artefak Uji di Database & File

### 1.1 Pengamanan sebelum hapus
1. Backup database penuh sebelum cleanup: `backups/sekolah_cerdas_sebelum_cleanup_20261220-124336.sql` (720.712 byte).
2. Script cleanup dibuat: `scripts/cleanup-uji-artifacts.js` (default dry-run, eksekusi hanya dengan `--apply`).
3. Seluruh baris yang dihapus diarsipkan lengkap ke: `backups/uji-artifacts-archive-20261220054413.json` (59.023 byte; **rahasia lokal**, berisi data akun uji, jangan dibagikan).
4. Log cleanup: `backups/cleanup-uji-artifacts-20261220054413.txt`.
5. Dicatat di database sebagai audit log: event `maintenance.uji_artifacts_cleanup` (id 95).

### 1.2 Yang dihapus (hanya pola `UJI-*` / `[UJI-*]` dan file uji)

| Data | Jumlah dihapus |
|---|---:|
| `users` (`UJI-GURU-*`, `UJI-REG-*`) | 8 |
| `student_registry` (`UJI-REG-*`) | 4 |
| `password_reset_tokens` | 4 |
| `user_sessions` milik akun uji | 6 |
| `academic_years` uji (`2027/2028*`) | 4 |
| `classes` uji (`6A`) | 4 |
| `subjects` uji (`SENI-*`) | 4 |
| `teaching_assignments` uji | 4 |
| `timetable` uji | 4 |
| `assignments` `[UJI-*]` | 3 |
| `assignment_submissions` | 3 |
| `grades` `[UJI-*]` | 77 |
| `attendance_sessions` uji | 1 |
| `attendance_records` uji | 34 |
| `announcements` `[UJI-*]` | 8 |
| File di `storage/uploads` (3 lampiran + 2 orphan) | 5 |

### 1.3 Kondisi database sesaat setelah cleanup (SUDAH DIPULIHKAN — lihat 1.4)

| Tabel/Item | Jumlah |
|---|---:|
| `users` | 1.006 (1.000 siswa demo, 4 guru demo, 2 admin) |
| `student_registry` | 1.000 |
| `classes` (aktif `2026/2027`) | 30 |
| `academic_years` | 1 (`2026/2027` aktif) |
| `subjects` | 9 |
| `teaching_assignments` | 90 |
| `timetable` | 90 |
| `assignments` | 63 |
| `assignment_submissions` | 0 |
| `grades` | 2.009 |
| `attendance_sessions` | 33 |
| `attendance_records` | 1.009 |
| `announcements` | 3 |
| `password_reset_tokens` | 0 |
| `storage/uploads` | hanya `.gitkeep` |
| Akun berawalan `UJI-` | 0 |

### 1.4 Pemulihan artefak uji (20/12/2026, atas permintaan user)

Artefak uji **tidak jadi dihapus** dan dipulihkan dari arsip `backups/uji-artifacts-archive-20261220054413.json` menggunakan `scripts/restore-uji-artifacts.js`:

| Data | Dipulihkan |
|---|---:|
| `academic_years` uji | 4 |
| `subjects` uji | 4 |
| `users` uji (`UJI-GURU-*`, `UJI-REG-*`) | 8 |
| `classes` uji | 4 |
| `student_registry` uji | 4 |
| `password_reset_tokens` | 4 |
| `teaching_assignments` uji | 4 |
| `timetable` uji | 4 |
| `assignments` `[UJI-*]` | 3 |
| `assignment_submissions` | 3 |
| `grades` `[UJI-*]` | 77 |
| `attendance_sessions` uji | 1 |
| `attendance_records` uji | 34 |
| `announcements` `[UJI-*]` | 8 |
| File `storage/uploads` (byte identik, sha256 `5a838678...`) | 5 |

- Kondisi database setelah pemulihan: `users` 1.014, `student_registry` 1.004, `classes` 34, `academic_years` 5, `subjects` 13, `teaching_assignments` 94, `timetable` 94, `assignments` 66, `assignment_submissions` 3, `grades` 2.086, `attendance_sessions` 34, `attendance_records` 1.043, `announcements` 11, `password_reset_tokens` 4.
- Pemulihan dicatat di `audit_logs` sebagai `maintenance.uji_artifacts_restored`.
- **Tidak dapat dipulihkan:** 6 baris `user_sessions` akun uji (arsip hanya menyimpan `session_id` dan `expires`, tanpa payload sesi). Akun uji tetap ada; sesi lama memang bukan data yang diperlukan untuk audit kegagalan.
- **Log:** file laporan kegagalan (`backups/verify-all-functions-20261220050729.txt` dll.) utuh. Pada 6 file log shell hanya string token reset yang disanitasi menjadi `[REDACTED]`; pesan error lain tidak diubah.

---

## 2. Perbaikan Sumber Kebocoran Data

### 2.1 Token reset password tidak lagi masuk log server
- **File:** `src/routes/auth.js` (backup: `src/routes/auth.js.bak-20261220-124432`)
- **Sebelum:** saat SMTP tidak aktif dan `NODE_ENV=development`, server mencetak `[DEV ONLY] Password reset link for undefined: http://.../reset-password/<token>`. Query juga tidak mengambil `u.identifier`, sehingga log menulis `undefined`.
- **Sesudah:**
  - Query `forgot-password` memilih `u.identifier`.
  - Log mode development hanya mencatat: `Permintaan reset password dibuat untuk <identifier>; email tidak terkirim karena SMTP belum dikonfigurasi.`
  - URL dan token reset tidak pernah ditulis ke log.

### 2.2 Password sementara reset admin tidak lagi tampil di HTML
- **File:** `src/routes/admin.js` dan `src/views/admin/users.ejs` (backup: `src/routes/admin.js.bak-20261220-124432`, `src/views/admin/users.ejs.bak-20261220-124432`)
- **Sebelum:** admin menekan "Reset password", server membuat password acak lalu menampilkannya di flash HTML (`Password sementara (tampilkan satu kali): ...`).
- **Sesudah:**
  - Form reset password meminta admin mengisi sendiri password sementara baru dan konfirmasinya (minimal 10 karakter).
  - Route memvalidasi kecocokan kedua kolom dan menyimpan hash bcrypt.
  - Flash hanya berisi pesan umum: `Password sementara berhasil diperbarui...` tanpa nilai password.
  - Semua sesi lama pengguna tersebut dihapus saat reset password.

### 2.3 Akun dinonaktifkan tidak bisa memakai sesi lama
- **File:** `src/routes/admin.js` dan `src/middleware/auth.js` (backup: `src/middleware/auth.js.bak-20261220-124432`)
- **Sebelum:** toggle nonaktif hanya mengubah `users.is_active`; sesi login lama tetap bisa membuka `/teacher` (HTTP 200).
- **Sesudah:**
  - Saat admin menonaktifkan akun, semua baris `user_sessions` milik akun itu dihapus.
  - `requireAuth` memeriksa `is_active` (dan role/must_change_password) ke database pada setiap request yang membutuhkan login; jika nonaktif, sesi dihancurkan dan diarahkan ke `/login`.

### 2.4 Upload file tidak meninggalkan file orphan
- **File:** `src/middleware/upload.js` dan `src/routes/student.js` (backup: `src/middleware/upload.js.bak-20261220-124432`, `src/routes/student.js.bak-20261220-124432`)
- **Sebelum:** Multer menyimpan file sebelum `verifyUploadCsrf`; jika CSRF salah (HTTP 403), file tetap tertulis di `storage/uploads`. File juga bisa tertinggal jika tugas tidak ditemukan atau terjadi error DB.
- **Sesudah:**
  - `verifyUploadCsrf` menghapus file yang baru diunggah jika token CSRF tidak valid.
  - Route submit menghapus file baru jika tugas tidak ditemukan atau terjadi error.
  - Saat siswa mengganti lampiran, file lama dihapus setelah update berhasil.

### 2.5 Sanitasi log lama yang berisi token reset
- **Lokasi:** `C:\Users\Admin\.local\share\opencode\shell\93a3cef1dcc9aaa26e868522a27170599dd8fdf6\*.out`
- **Tindakan:** semua pola `.../reset-password/<token>` diganti menjadi `.../reset-password/[REDACTED]`; nilai rahasia dari `.env` yang mungkin muncul juga diganti `[REDACTED]`.
- **Hasil:** 6 file log diubah; 10 kemunculan token menjadi 0. Verifikasi ulang: 0 kemunculan `reset-password/<token>`.
- Catatan: token-token tersebut juga sudah tidak berlaku karena akun/token uji sudah dihapus dari database.

### 2.6 Script & dokumentasi
- `scripts/cleanup-uji-artifacts.js` — cleanup terkontrol (dry-run default, `--apply` untuk eksekusi, arsip + log + audit DB).
- `scripts/verify-security-fixes.js` — uji keamanan terarah 15 skenario (membuat akun uji sementara lalu menghapusnya sendiri).
- `package.json` — tambah script `db:cleanup-uji`, `verify:security`, dan memperluas `check`. Backup: `package.json.bak-20261220-124432`.
- `README.md` — tambah dokumentasi cleanup & perbaikan keamanan. Backup: `README.md.bak-20261220-124432`.

---

## 3. Hasil Verifikasi Perbaikan Keamanan (15/15 Lulus)

Laporan: `backups/verify-security-fixes-20261220054607.txt`

| No | Pengujian | Hasil |
|---:|---|---|
| 1 | Login admin untuk uji keamanan | Lulus |
| 2 | Form reset password meminta password sementara (tidak generate otomatis) | Lulus |
| 3 | Admin membuat akun guru uji sementara | Lulus |
| 4 | Reset password admin menyimpan password pilihan admin | Lulus |
| 5 | Flash reset password tidak membocorkan password sementara | Lulus |
| 6 | Reset password menolak konfirmasi tidak sama | Lulus |
| 7 | Login guru dengan password sementara diarahkan ganti password | Lulus |
| 8 | Guru berhasil mengganti password dan membuka dashboard | Lulus |
| 9 | Sesi guru langsung tidak berlaku setelah akun dinonaktifkan | Lulus |
| 10 | Login akun nonaktif ditolak | Lulus |
| 11 | Akun diaktifkan kembali dan bisa login | Lulus |
| 12 | `POST /forgot-password` membuat token reset | Lulus |
| 13 | Log dev mencatat permintaan reset tanpa URL/token dan identifier benar | Lulus |
| 14 | Upload CSRF salah ditolak 403 tanpa menyisakan file orphan | Lulus |
| 15 | Cookie/CSRF siswa tetap valid untuk halaman berikutnya | Lulus |

Akun guru uji sementara (`UJI-SEC-*`) dan token/sesinya sudah dihapus kembali oleh script; jejaknya hanya tersisa di `audit_logs` sebagai catatan audit.

---

## 4. Status Server

- Server berjalan di background dari `npm start` setelah perubahan kode dimuat ulang.
- Log server terakhir: `C:\Users\Admin\.local\share\opencode\shell\93a3cef1dcc9aaa26e868522a27170599dd8fdf6\sh_291fc37d7001hs2yv5gBYAw7hq.out`
- `/health` = `ok`, database `connected`.

---

## 5. Catatan & Tindak Lanjut

1. **Temuan yang belum diperbaiki** (di luar kebocoran data):
   - `/admin/users` dan `/admin/roster` masih dibatasi 500 baris tanpa pencarian/paginasi/filter.
   - Input nilai dengan judul sama masih dapat membuat baris duplikat (belum ada unique constraint/update).
   - Gap fitur lain (CRUD edit/hapus, export/import, rapor PDF, SMTP, dll.) lihat `LAPORAN_DEMO_1000_DAN_GAP_FUNGSI.md` Bagian 6.2.
2. **Rotasi kredensial:** password akun demo/admin/root yang pernah tampil di riwayat chat sebelumnya tidak dapat dihapus dari riwayat tersebut. Untuk menutup risiko ini, rotasi password akun admin web, `ADMIN001`, dan akun MySQL `root`/`sekolah_app` disarankan saat akan dipakai di luar demo lokal. Rotasi belum dilakukan otomatis karena memerlukan persetujuan dan penetapan kredensial baru.
3. **Arsip cleanup bersifat rahasia lokal** (`backups/uji-artifacts-archive-*.json`) dan jangan dibagikan/di-upload ke luar.
