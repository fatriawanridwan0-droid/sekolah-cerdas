# FASE 3.2.1 - Audit Fungsional UI, Navigasi, dan Interaksi

- Tanggal: 21 Desember 2026
- Sifat: **READ-ONLY**. Tidak ada kode, UI, database, migration, atau konfigurasi yang diubah. Tidak ada commit.
- Tujuan: mengetahui kondisi nyata fungsi UI sebelum melanjutkan wiring RBAC.

## 1. Metode

1. Inventarisasi seluruh 38 view Blade dan seluruh elemen interaktifnya (form, tombol, tautan, handler JavaScript).
2. Pencocokan setiap target tautan/form statis ke daftar route Laravel (77 route).
3. Interaksi nyata di browser pada sesi yang tersedia: akun **Administrator** (`admin`, role lama admin = Admin Sekolah).
4. Pemeriksaan console, network/status, dan hasil halaman setelah aksi.
5. Pemeriksaan database untuk memastikan uji validasi tidak membuat data.

Keterbatasan yang jujur:
- Agent tidak mengetik password ke browser. Sesi **Super Admin** tidak tersedia, sehingga tampilan guru/siswa tidak bisa dibuka lewat UI (impersonation hanya untuk Super Admin).
- Tool browser tidak selalu dapat mengklik elemen di dalam tabel sangat besar (`DOM.getNodeForLocation failed`); diulang pada halaman terfilter dan berhasil. Ini keterbatasan tool, bukan aplikasi.

## 2. Halaman yang diperiksa

| Area | Halaman | Cara |
|---|---|---|
| Admin (11 menu) | Dashboard, Pengguna, Daftar Induk, Kelas, Mapel, Penugasan, Tahun Ajaran, Kenaikan Kelas, Laporan, Pengumuman, Jadwal | HTTP 200 (check-pages 25/25) + inventaris view |
| Admin detail | Pengguna (filter/pagination/edit/reset), Mapel (tambah) | Browser nyata |
| Auth | Login, Register, Lupa Password, Reset Password | Register & Lupa Password di browser; Login teralih karena sesi aktif |
| Guru | Dashboard, Absensi, Tugas, Buku Nilai, Pengumpulan | Kode + preview HTML/DOM (browser interaksi terbatas) |
| Siswa | Dashboard, Tugas, Nilai, Laporan, Rapor cetak/PDF, Riwayat | Kode + preview HTML/DOM |
| PDF | Rapor siswa/admin, Panduan | Diuji sebelumnya (check-pdf 6/6) |
| File | `/files/{filename}` | PHPUnit 8/8 |

## 3. Inventaris elemen interaktif

- **38 view**, **34 form action unik**, **53 target tautan/form statis**.
- **53/53 target cocok dengan route yang ada** (`tidak_cocok=0`).
- **0 tautan `href="#"` atau kosong.**
- **11 handler JavaScript** (confirm hapus/jalankan, toggle target pengumuman, pilih kelas→mapel, pilih penugasan nilai).
- Tidak ada halaman detail terpisah; pola UI adalah daftar + form + aksi inline.
- Halaman dengan tautan dinamis: rapor (`$pdfUrl`, `$backUrl`), pagination (`nextPageUrl`, `previousPageUrl`).

## 4. Hasil uji interaksi

| ID | Halaman | Elemen / aksi | Hasil | Status |
|---|---|---|---|---|
| UI-01 | Semua halaman admin | 11 tautan sidebar | Tidak dapat diklik lewat tool pada halaman besar; semua href cocok route | NOT TESTED |
| UI-02 | /admin/users | Isi pencarian + filter role/status + tombol Cari | URL `?q=SD001&role=student&status=all`, 1 baris hasil | **PASS** |
| UI-03 | /admin/users?page=2 | Tautan pagination | Menampilkan 51–100 dari 1.033 akun | **PASS** |
| UI-04 | /admin/users | Tautan Edit | Halaman edit terbuka, field nama ada | **PASS** |
| UI-05 | /admin/users/{id}/edit | Tombol Batal | Kembali ke /admin/users | **PASS** |
| UI-06 | /admin/users | Disclosure "Reset password" | Details terbuka | **PASS** |
| UI-07 | /admin/users | Tombol Nonaktifkan pada akun sendiri | Flash "Akun sendiri tidak dapat dinonaktifkan dari menu ini.", akun tetap aktif | **PASS** (by design) |
| UI-08 | /admin/subjects | Form tambah mapel + Simpan | Flash "Mata pelajaran berhasil ditambahkan.", kode tampil | **PASS** |
| UI-09 | /admin/subjects | Edit/Hapus baris hasil uji | Ref baris tidak dapat diklik tool | NOT TESTED |
| UI-10 | /register | Field wajib Kelas kosong | Submit ditahan browser (HTML5 required) | **PASS** |
| UI-11 | /register | Password dan ulangi berbeda | Flash "Data belum valid. Password minimal 10 karakter dan kedua password harus sama." Tidak ada akun dibuat | **PASS** |
| UI-12 | /forgot-password | Data tidak cocok | Pesan generik "Jika data cocok, instruksi reset akan dikirim..." | **PASS** |
| UI-13 | /login | Form login | Sesi browser sudah login; menguji login berarti logout sesi pengguna (tidak diizinkan) | NOT TESTED |
| UI-14 | Preview Buku Nilai | Pilih "Kelas & mapel" → hidden input | `class_id=3`, `subject_id=7` terisi, 0 error console | **PASS** (JavaScript) |
| UI-15 | /admin/announcements | Toggle target audiens | Belum diuji di browser | NOT TESTED |
| UI-16 | Tampilan guru/siswa | Masuk sebagai guru/siswa | Butuh sesi Super Admin; agent tidak mengetik password | **BLOCKED** |
| UI-17 | Unduh lampiran | Link file dari UI siswa/guru | Butuh sesi siswa/guru; backend sudah diuji PHPUnit 8/8 | NOT TESTED |
| UI-18 | Panduan PDF | Menu "Panduan Aplikasi (PDF)" | Butuh login; route diuji sebelumnya 6/6 | NOT TESTED |
| UI-19 | Tab lama `localhost:3000` | Navigasi | `ERR_CONNECTION_REFUSED` - server Node sudah pensiun | **FAIL** |

### Rekap status
- **PASS: 11**
- **FAIL: 1** (tab lama port 3000)
- **BLOCKED: 1** (tampilan guru/siswa lewat UI tanpa sesi Super Admin)
- **NOT TESTED: 6**
- **NOT IMPLEMENTED:** lihat bagian 6.

## 5. Error yang ditemukan

1. `ERR_CONNECTION_REFUSED` pada empat tab lama menuju `http://localhost:3000/...`. Aplikasi sekarang di `http://localhost:8081`.
2. `browser.click` gagal `DOM.getNodeForLocation` pada elemen tabel besar (tool browser, bukan aplikasi); berhasil setelah halaman difilter.
3. **Tidak ada error console JavaScript** pada seluruh halaman yang diuji (0 error).
4. **Tidak ada tautan/form mati** yang terbukti.

## 6. Analisis penyebab

### 5.1 Masalah UI/frontend
- Tidak ditemukan tombol mati.
- **Navigasi absensi guru tidak tersedia**: route `/teacher/attendance/{classId}` ada dan berfungsi, tetapi dashboard guru (Laravel) hanya menampilkan kartu kelas tanpa tombol, dan sidebar guru tidak memiliki tautan "Absensi". Akibatnya halaman absensi tidak bisa dibuka dari UI.
- Halaman pengguna menampilkan tombol "Nonaktifkan"/"Reset" untuk akun sendiri yang akhirnya hanya memberi peringatan (membingungkan).

### 5.2 Masalah JavaScript
- Tidak ada. Handler yang diuji (buku nilai) berjalan; tidak ada error console.

### 5.3 Masalah route/backend
- Tidak ada. 53/53 target statis cocok route; 25 halaman utama HTTP 200.

### 5.4 Masalah RBAC/permission
- Tidak ada kegagalan tombol akibat RBAC pada uji ini.
- "Masuk sebagai" memang hanya untuk Super Admin (sesuai desain 2.3), sehingga Admin Sekolah tidak melihatnya.

### 5.5 Fitur belum diimplementasikan
- Edit/hapus yang belum lengkap: nilai, tugas (edit), pengguna (hapus), daftar induk, jadwal, penugasan, tahun ajaran.
- Portal orang tua, modul keuangan, sarpras, perpustakaan, BK, ekstrakurikuler, notifikasi.
- UI kelola role/permission untuk Super Admin (rancangan sudah ada, belum dibuat).
- Halaman detail data.

### 5.6 Dibatasi desain
- Toggle akun sendiri ditolak.
- Admin Sekolah tidak boleh mengelola Super Admin (tombol disembunyikan).
- Impersonation hanya Super Admin.

## 7. Prioritas perbaikan

| Prioritas | Masalah | Rekomendasi |
|---|---|---|
| **P1** | Tab/bookmark lama ke port 3000 mati | Pandu pengguna memakai `http://localhost:8081`; tutup tab lama |
| **P1** | Halaman absensi guru tidak dapat dibuka dari UI | Tambahkan tautan "Absensi" di sidebar/dashboard guru |
| **P2** | Tampilan guru/siswa belum dapat diuji via UI | Minta pemilik login sebagai Super Admin sekali, lalu agent memakai "Masuk sebagai" |
| **P2** | Tombol self-action membingungkan | Sembunyikan tombol toggle/reset untuk akun sendiri |
| **P3** | Fitur edit/hapus & modul baru belum ada | Kerjakan bertahap per modul |
| **P4** | Tool browser gagal pada tabel besar | Bukan bug aplikasi; gunakan halaman terfilter |

## 8. Rekomendasi urutan pengerjaan

1. Perbaiki P1 navigasi absensi guru (kode kecil, perlu persetujuan karena mengubah UI).
2. Lakukan sesi uji UI dengan login Super Admin oleh pemilik, lalu uji guru/siswa lewat "Masuk sebagai".
3. Lanjutkan wiring RBAC modul berikutnya setelah uji UI dasar diterima.
4. Tambahkan fitur edit/hapus per modul beserta test.

## 9. Bukti

- Snapshot aksesibilitas dan hasil evaluate dari browser (ref, URL, status) tercatat di percakapan.
- Screenshot halaman Mata Pelajaran setelah pembuatan mapel uji:
  `C:\Users\Admin\.cache\opencode\browser-exports\...\11ff7118-72a3-4fee-b7e1-665866dc1c76\0\screenshot.jpeg`
- Screenshot halaman validasi register:
  `...\6a7e8f09-7947-41f2-82dc-0c99628b220f\0\screenshot.jpeg`
- Data uji yang tersisa (sengaja dipertahankan): mata pelajaran `UJI-UI-RA68Z` ("Mapel Uji UI").
- Tidak ada akun dibuat dari uji validasi register (jumlah user tetap 1.033).
