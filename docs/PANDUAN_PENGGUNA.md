# Panduan Pengguna Sekolah Cerdas

**Versi:** 22 Desember 2026  
**Untuk:** Super Admin, Admin Sekolah, Guru/Wali Kelas, dan Siswa  
**Cara baca:** cukup cari peran Anda di daftar isi, lalu ikuti langkahnya. Istilah teknis dijelaskan di bagian [Glosarium](#12-glosarium-istilah-teknis).

> Panduan ini ditulis dari kode dan menu yang benar-benar berjalan di aplikasi Laravel (`laravel/`), bukan dari rencana pengembangan. Fitur yang belum ada disebut terpisah di bagian [Yang belum tersedia](#11-yang-belum-tersedia).

## Daftar isi

1. [Apa itu Sekolah Cerdas](#1-apa-itu-sekolah-cerdas)
2. [Masuk, aktivasi, dan keluar](#2-masuk-aktivasi-dan-keluar)
3. [Peran dan hak akses](#3-peran-dan-hak-akses)
4. [Menu yang sama untuk semua pengguna](#4-menu-yang-sama-untuk-semua-pengguna)
5. [Panduan Super Admin dan Admin Sekolah](#5-panduan-super-admin-dan-admin-sekolah)
6. [Panduan Guru dan Wali Kelas](#6-panduan-guru-dan-wali-kelas)
7. [Panduan Siswa](#7-panduan-siswa)
8. [Contoh alur kerja lengkap](#8-contoh-alur-kerja-lengkap)
9. [Solusi masalah umum](#9-solusi-masalah-umum)
10. [Catatan keamanan](#10-catatan-keamanan)
11. [Yang belum tersedia](#11-yang-belum-tersedia)
12. [Glosarium istilah teknis](#12-glosarium-istilah-teknis)

---

## 1. Apa itu Sekolah Cerdas

Sekolah Cerdas adalah aplikasi web untuk mengelola kegiatan sekolah SD, SMP, dan SMA: akun pengguna, daftar induk siswa, kelas, mata pelajaran, penugasan guru, jadwal, absensi, tugas, nilai, pengumuman, laporan, dan rapor.

Anda membukanya lewat browser (Chrome, Edge, atau Firefox), tidak perlu memasang aplikasi di komputer.

- **Alamat di komputer lokal:** `http://127.0.0.1:8081` saat server dijalankan dengan `laravel-tools\serve.cmd`.
- **Tautan di email reset password dan PDF panduan:** diambil dari `APP_URL` pada `laravel/.env` (saat ini `http://localhost:8000`). Bila berbeda dari alamat yang dipakai sekolah, admin teknis perlu menyamakan `APP_URL` dengan alamat portal yang sebenarnya.

```mermaid
flowchart LR
  A[Anda isi formulir di browser] --> B[Aplikasi Laravel memeriksa login dan izin]
  B --> C[Data disimpan di database MySQL]
  C --> D[Hasil tampil di menu, laporan, atau rapor PDF]
```

---

## 2. Masuk, aktivasi, dan keluar

### 2.1 Masuk (login)

1. Buka alamat portal di browser.
2. Isi **Nomor induk (NIP / NIS / NISN)** dan **Password**.
3. Klik **Masuk ke Portal**.
4. Jika akun baru dibuat atau password direset admin, aplikasi langsung mengarahkan ke halaman **Ubah Password**. Isi password saat ini, password baru (minimal 10 karakter), dan ulangi password, lalu simpan.

Setelah masuk, Anda otomatis diarahkan ke dashboard sesuai jenis akun: `/admin`, `/teacher`, atau `/student`.

### 2.2 Aktivasi akun siswa

Siswa belum punya akun sampai datanya didaftarkan admin di menu **Daftar Induk Siswa**.

1. Di halaman login, klik **Aktivasi akun siswa** (`/register`).
2. Isi **Nomor induk**, **Nama lengkap**, **Kelas**, **Email**, **Password** (minimal 10 karakter), dan **Ulangi password**.
3. Klik tombol pendaftaran.
4. Data harus cocok **persis** dengan daftar induk: nomor induk, nama, kelas, dan email. Email juga belum boleh dipakai akun lain.
5. Jika berhasil, masuklah dengan nomor induk dan password yang baru dibuat.

```mermaid
flowchart TD
  A[Admin tambahkan siswa di Daftar Induk] --> B[Status: Menunggu aktivasi]
  B --> C[Siswa buka Aktivasi akun siswa]
  C --> D{Data cocok dengan daftar induk?}
  D -- Tidak --> E[Hubungi admin sekolah]
  D -- Ya --> F[Akun siswa aktif, status: Sudah aktivasi]
  F --> G[Siswa masuk ke portal]
```

### 2.3 Lupa password

1. Klik **Lupa password?** di halaman login (`/forgot-password`).
2. Isi **Nomor induk**, **Nama lengkap**, **Email**, dan **Kelas** (khusus siswa).
3. Jika data cocok, tautan reset dibuat dan berlaku **30 menit**, hanya bisa dipakai **sekali**.
4. Buka tautan, isi password baru minimal 10 karakter dan ulangi, lalu simpan.

**Penting:** pengiriman email reset hanya berjalan bila SMTP sudah dikonfigurasi di `.env` (`SMTP_HOST`). Bila belum, aplikasi tetap menampilkan pesan umum demi keamanan, tetapi email tidak terkirim. Dalam kondisi itu, minta admin mereset password dari menu **Pengguna** (kolom **Reset password**).

### 2.4 Keluar

Klik tombol **Keluar** di pojok kanan atas. Sesi login Anda berakhir dan Anda kembali ke halaman login.

---

## 3. Peran dan hak akses

Aplikasi memakai dua lapis pengaturan akses:

- **Jenis akun lama** (`users.role`): `admin`, `teacher`, `student`. Ini menentukan area portal yang bisa dibuka (menu admin, guru, atau siswa).
- **Role RBAC** (`user_roles`, `roles`, `permissions`): menentukan izin detail, misalnya hanya boleh mengisi absensi atau hanya boleh mengunduh rapor.

Keduanya berjalan berdampingan selama masa transisi. Artinya, role RBAC baru tetap harus dipasang pada akun dengan jenis yang sesuai (misalnya `guru_absensi` pada akun guru, `siswa_rapor` pada akun siswa).

### 3.1 Peran bawaan

| Peran | Kapan dipakai | Kewenangan ringkas |
|---|---|---|
| **Super Admin** | Pengelola tertinggi sekolah | Semua menu dan izin, termasuk mengelola Role & Permission, Profesi, Account Type, dan fitur **Masuk sebagai** |
| **Admin Sekolah** | Operator/admin harian | Semua menu operasional, **tanpa** izin sistem inti (`system.*`) dan tanpa **Masuk sebagai** |
| **Kepala Sekolah** | Pimpinan | Melihat laporan, kelas, mapel, tahun ajaran, jadwal, pengumuman, dan data siswa |
| **Wakil Kepala Sekolah** | Pimpinan pembantu | Role tersedia, hak mengikuti permission yang diberikan Super Admin |
| **Guru** | Pengajar | Dashboard, tugas, buku nilai, pengumpulan tugas, absensi (sesuai penugasan) |
| **Wali Kelas** | Guru yang membina kelas | Hak Guru ditambah akses data siswa dan penyusunan rapor |
| **Guru BK** | Bimbingan konseling | Hak Guru ditambah akses data siswa |
| **Operator, Bendahara, Pustakawan, Laboran, Tenaga Kependidikan** | Staf sekolah | Akses area admin sesuai izin yang diberikan Super Admin; sebagian hanya melihat panduan dan laporan |
| **Siswa** | Peserta didik | Dashboard, tugas, nilai, laporan perkembangan, dan rapor PDF |
| **Orang Tua/Wali** | Belum aktif | Tersedia sebagai role dan account type, tetapi portal orang tua dan relasi anak belum dibangun |

Aturan penting:

- **Super Admin** selalu diizinkan untuk setiap permission resmi yang terdaftar. Izin bertanda `super-only` hanya untuk Super Admin.
- **Admin Sekolah** otomatis mendapat semua permission operasional yang bukan `super-only`, tanpa perlu dicentang satu per satu.
- **Role selain itu** hanya mendapat izin yang benar-benar dicentang pada menu **Role & Permission**.
- Super Admin terakhir tidak bisa dicabut perannya. Tambahkan Super Admin lain terlebih dahulu bila perlu perubahan.

### 3.2 Role terbatas siap pakai

Lima role berikut sudah terdaftar di database dan bisa dipilih di halaman **Edit Pengguna** (kolom **Role RBAC**, khusus Super Admin). Izin awalnya dapat diubah kapan saja lewat **Role & Permission → Edit**.

| Role terbatas | Cocok untuk akun | Izin awal |
|---|---|---|
| **Guru Absensi** (`guru_absensi`) | Guru | Lihat dan isi/ubah absensi |
| **Guru Tugas** (`guru_tugas`) | Guru | Kelola tugas dan nilai pengumpulan tugas |
| **Guru Nilai** (`guru_nilai`) | Guru | Lihat dan isi/ubah buku nilai |
| **Siswa Tugas** (`siswa_tugas`) | Siswa | Lihat dan kumpulkan tugas |
| **Siswa Rapor** (`siswa_rapor`) | Siswa | Lihat nilai, laporan, dan unduh rapor PDF |

Contoh: guru dengan role `guru_absensi` saja tidak akan melihat menu **Tugas & PR**, **Buku Nilai**, dan **Pengumpulan Tugas** di sidebar, karena sidebar mengikuti izin fitur.

### 3.3 Cara membaca kode izin

Kode izin berbentuk `bagian.aksi`, contoh:

- `attendance.view` = boleh melihat absensi
- `attendance.create` = boleh mengisi absensi
- `grades.update` = boleh mengubah nilai
- `report_cards.export_pdf` = boleh mengunduh rapor PDF
- `system.roles.manage` = mengelola role (khusus Super Admin)

---

## 4. Menu yang sama untuk semua pengguna

Tiga tautan ini selalu ada di sidebar setelah login:

| Menu | Fungsi |
|---|---|
| **Ubah Password** | Mengganti password sendiri. Wajib isi password saat ini, password baru (minimal 10 karakter), dan konfirmasi. |
| **Panduan Aplikasi (PDF)** | Membuka panduan aplikasi dalam bentuk PDF di tab baru (`/guide/pdf`). |
| **Keluar** (pojok kanan atas) | Mengakhiri sesi login. |

**Mode Masuk sebagai** (khusus Super Admin): di daftar **Pengguna**, tombol **Masuk sebagai** tersedia pada akun aktif yang bukan Super Admin. Fitur ini dipakai untuk memeriksa tampilan atau masalah akun lain. Saat aktif, muncul pita kuning di atas halaman dan tombol **Kembali ke admin**. Setiap perpindahan tercatat di audit log. Tidak bisa masuk sebagai akun Super Admin lain, dan tidak bisa masuk sebagai akun diri sendiri.

---

## 5. Panduan Super Admin dan Admin Sekolah

Sidebar admin memuat: **Dashboard, Pengguna, Role & Permission, Profesi, Account Type, Daftar Induk Siswa, Kelas & Jenjang, Mata Pelajaran, Penugasan Guru, Tahun Ajaran, Kenaikan Kelas, Laporan, Pengumuman, Jadwal Pelajaran**, lalu **Ubah Password** dan **Panduan Aplikasi (PDF)**.

Tiga menu **Role & Permission**, **Profesi**, dan **Account Type** hanya tampil untuk Super Admin.

### 5.1 Dashboard

Menampilkan lima angka ringkas: **Siswa aktif, Guru aktif, Kelas, Tugas terbit, Absensi hari ini**, serta tabel **Aktivitas terbaru** (delapan catatan audit terakhir: Event, Pelaku, Waktu). Bisa dipakai untuk mengecek apakah perubahan tersimpan dan tercatat.

### 5.2 Pengguna

**Membuat akun admin atau guru**

1. Buka **Pengguna**, isi formulir **Buat akun admin / guru**:
   - **Nomor induk / NIP**
   - **Nama lengkap**
   - **Email** (opsional, tetapi disarankan untuk pemulihan password)
   - **Role**: `Guru` atau `Administrator`
   - **Password sementara** (minimal 10 karakter)
2. Klik **Buat Pengguna**.
3. Sampaikan password sementara lewat kanal aman. Pengguna wajib menggantinya pada login pertama.

Akun siswa **tidak** dibuat di sini, melainkan melalui aktivasi daftar induk (lihat bagian 2.2).

**Mencari dan menyaring**

Isi **Cari nama / nomor induk / email**, pilih **Role** (`Semua role`, `Administrator`, `Guru`, `Siswa`) dan **Status** (`Semua status`, `Aktif`, `Nonaktif`), lalu klik **Cari**. Tombol **Reset** mengosongkan filter, **Ekspor CSV** mengunduh hasil sesuai filter (`pengguna.csv`). Daftar menampilkan 50 akun per halaman dengan tautan halaman di bawah tabel.

**Kolom tabel:** Nomor induk, Nama, Email, Role, Kelas, Status, Aksi.

**Tombol di kolom Aksi:**

| Tombol | Fungsi dan batasan |
|---|---|
| **Masuk sebagai** | Khusus Super Admin, hanya untuk akun aktif yang bukan Super Admin. |
| **Edit** | Mengubah nama, email, kelas siswa, dan (khusus Super Admin) centang **Role RBAC** serta **Profesi**. Nomor induk dan role lama tidak bisa diubah. |
| **Rapor** | Hanya untuk akun siswa. Membuka rapor HTML, dengan tombol **Unduh PDF** dan **Cetak / Simpan PDF**. |
| **Nonaktifkan** / **Aktifkan** | Menonaktifkan akun sekaligus mengakhiri semua sesi login aktifnya. Akun sendiri tidak bisa dinonaktifkan dari menu ini. |
| **Reset password** | Buka rincian, isi **Password sementara baru** dan **Ulangi password** (minimal 10 karakter), klik **Simpan**. Sesi pengguna dihentikan dan ia wajib mengganti password saat login berikutnya. Akun sendiri harus memakai menu **Ubah Password**. |

**Mengatur Role RBAC dan Profesi per akun (Super Admin)**

1. Klik **Edit** pada akun yang dimaksud.
2. Centang satu atau lebih kotak di bagian **Role RBAC** dan/atau **Profesi**. Profesi hanya pencatatan jenis pekerjaan, bukan penentu akses.
3. Klik **Simpan Perubahan**.
4. Jika akun siswa dipindah kelas, sesi login lamanya otomatis dihentikan agar kelas baru langsung berlaku.

### 5.3 Role & Permission (Super Admin)

**Menambah role sendiri**

1. Buka **Role & Permission**, isi formulir **Tambah role**:
   - **Kode role**: huruf kecil, angka, garis bawah, minimal 3 karakter (contoh `wakil_kepala_sekolah`)
   - **Nama role**
   - **Data scope**: `school` (satu sekolah), `assigned` (kelas/mapel ditugaskan), `own` (data sendiri), `children` (anak terverifikasi, belum aktif), atau `position` (jabatan, belum ada data)
2. Klik **Buat Role**.
3. Klik **Edit** pada role baru untuk mencentang izinnya.

**Mengatur izin role**

1. Klik **Edit** pada baris role.
2. Centang izin yang diinginkan per kelompok modul. Izin bertanda `super-only` hanya berlaku untuk Super Admin.
3. Klik **Simpan Permission** atau **Kembali**. Halaman ini juga menampilkan daftar pengguna dengan role tersebut (maksimal 100 akun).

**Kolom daftar role:** Role, Kode, Scope, Pengguna, Permission, Sistem (`Sistem` atau `Custom`), Aksi (**Edit**, dan **Hapus** hanya untuk role buatan sendiri yang belum dipakai akun). Role sistem tidak bisa dihapus. Setiap perubahan tercatat di audit log.

### 5.4 Profesi (Super Admin)

Profesi mencatat jenis pekerjaan (guru, pustakawan, bendahara, dan sebagainya). Satu akun boleh memiliki beberapa profesi. Profesi **tidak** mengatur akses aplikasi; untuk itu gunakan **Role & Permission**.

- **Tambah profesi:** isi **Kode** (huruf kecil/angka/garis bawah) dan **Nama profesi**, lalu klik **Tambah Profesi**.
- **Kolom daftar:** Profesi, Kode, Pengguna, Status (`Aktif`/`Nonaktif`), Aksi.
- **Edit:** klik **Edit**, ubah **Nama**, centang **Aktif** bila dipakai, lalu **Simpan**.
- **Hapus:** hanya tersedia bila belum ada akun yang memakainya. Bila sudah dipakai, nonaktifkan saja statusnya.

### 5.5 Account Type (Super Admin)

Jenis identitas akun: `pegawai`, `siswa`, `orang_tua`, `eksternal`, atau jenis buatan sendiri. Satu akun boleh memiliki lebih dari satu jenis. Berbeda dari profesi (jenis pekerjaan) dan role (akses aplikasi).

- **Tambah account type:** isi **Kode**, **Nama**, **Keterangan** (opsional), lalu **Tambah Account Type**.
- **Kolom daftar:** Nama, Kode, Akun, Keterangan, Aksi (**Edit**, **Hapus** hanya bila 0 akun).

### 5.6 Daftar Induk Siswa

Tempat mendaftarkan calon akun siswa sebelum siswa mengaktifkan akunnya sendiri.

1. Isi formulir **Daftarkan siswa**: **NIS / NISN**, **Nama lengkap**, **Kelas**, **Email siswa / wali**. Email ini dipakai untuk verifikasi dan pemulihan password.
2. Klik **Tambahkan ke Daftar Induk**.
3. Siswa membuka **Aktivasi akun siswa** di halaman login dan mengisi data yang sama persis.

**Filter:** kotak **Cari NIS/NISN, nama, atau email**, dropdown **Kelas**, dropdown **Status aktivasi** (`Semua status`, `Sudah aktivasi`, `Menunggu aktivasi`), lalu **Cari**, **Reset**, atau **Ekspor CSV**.

**Kolom tabel:** NIS/NISN, Nama, Jenjang, Kelas, Email, Aktivasi akun (`Sudah aktivasi` / `Menunggu aktivasi`).

### 5.7 Kelas & Jenjang

Satu sistem mencakup SD (tingkat 1-6), SMP (7-9), dan SMA (10-12), dengan kelas per tahun ajaran.

1. Isi **Tambah kelas**: **Jenjang**, **Tahun ajaran**, **Nomor tingkat**, **Rombel / bagian** (misal `A`), **Wali kelas** (opsional).
2. Klik **Simpan Kelas**.
3. **Kolom tabel:** Jenjang, Kelas, Tahun ajaran, Wali kelas, Aksi (**Edit**, **Hapus**). Penghapusan hanya berhasil bila kelas belum dipakai data lain.

### 5.8 Mata Pelajaran

1. Isi **Kode**, **Nama mata pelajaran**, **Jenjang** (kosongkan untuk semua jenjang).
2. Klik **Simpan**.
3. **Kolom tabel:** Kode, Mata pelajaran, Jenjang, Status (`Aktif`/`Nonaktif`), Aksi (**Edit**, **Hapus**). Mata pelajaran yang sudah dipakai tidak bisa dihapus sembarangan.

### 5.9 Penugasan Guru

Menghubungkan guru, kelas, dan mata pelajaran. Tanpa penugasan ini, guru tidak melihat kelas di dashboard dan tidak bisa mengisi absensi, tugas, atau nilai untuk kelas tersebut.

1. Isi **Guru**, **Kelas**, **Mata pelajaran**.
2. Klik **Simpan Penugasan**.
3. **Kolom daftar penugasan aktif:** Guru, Jenjang, Kelas, Mata pelajaran. Halaman ini hanya menambah dan melihat penugasan, belum menyediakan tombol edit/hapus.

### 5.10 Tahun Ajaran

1. Isi **Nama tahun ajaran** (contoh `2026/2027`), **Tanggal mulai**, **Tanggal selesai**.
2. Klik **Tambah**.
3. Untuk menjadikan tahun ajaran aktif, klik **Jadikan aktif** pada baris yang statusnya **Tidak aktif**. Tahun ajaran aktif dipakai saat membuat kelas, daftar induk, dan aktivasi siswa.

**Kolom tabel:** Nama, Mulai, Selesai, Status, Aksi.

### 5.11 Kenaikan Kelas

Dipakai di akhir tahun ajaran. Urutan yang aman:

1. Pilih **Tahun asal** dan **Tahun tujuan**, lalu klik **Tampilkan**.
2. **Langkah 1, siapkan kelas tujuan (rollover):** klik **Buat kelas tujuan yang belum ada**. Sistem membuat kelas tingkat berikutnya (contoh `5A` menjadi `6A`) di tahun tujuan. Kelas yang sudah ada dilewati.
3. **Langkah 2, petakan kelas dan jalankan:**
   - Periksa kolom **Kelas asal** dan jumlah **Siswa**.
   - Di kolom **Kelas tujuan**, saran otomatis sudah terisi (tingkat +1, rombel sama). Ubah bila perlu, atau pilih `- tidak diproses -` untuk melewati kelas.
   - Bila ada siswa yang tidak naik, klik **Pilih siswa tinggal kelas**, lalu pilih nama siswa dari daftar.
   - Klik **Jalankan Kenaikan Kelas** dan setujui konfirmasi.
4. Tahun asal tidak dihapus; hanya kelas siswa yang dipindahkan. Siswa bertanda tinggal kelas tidak dipindahkan.

### 5.12 Laporan

Menampilkan dua rekap:

- **Rekap kehadiran** 30 hari terakhir: kolom **Status** (Hadir, Terlambat, Sakit, Izin, Alpa) dan **Jumlah catatan**.
- **Rata-rata nilai per jenjang dan mata pelajaran** 90 hari terakhir: kolom **Jenjang**, **Mata pelajaran**, **Rata-rata (%)**, **Jumlah nilai**.

### 5.13 Pengumuman

1. Isi **Judul**, pilih **Target audiens** (`Semua pengguna`, `Semua siswa`, `Semua guru`, `Satu kelas`). Bila memilih `Satu kelas`, kolom **Kelas** akan muncul.
2. Isi **Isi pengumuman**, lalu klik **Publikasikan**.
3. **Kolom riwayat:** Judul, Target, Kelas, Dibuat oleh, Tanggal, Aksi (**Edit**, **Hapus**).

Pengumuman tampil di dashboard guru sesuai target audiens.

### 5.14 Jadwal Pelajaran

1. Isi **Penugasan guru / kelas / mapel**, **Hari** (Senin-Minggu), **Jam mulai**, **Jam selesai**, dan **Ruang kelas** (opsional).
2. Klik **Simpan Jadwal**. Sistem menolak jadwal yang bentrok pada kelas atau guru yang sama.
3. **Kolom jadwal berjalan:** Hari, Waktu, Jenjang / kelas, Mata pelajaran, Guru, Ruang.

### 5.15 Rapor Siswa

1. Buka **Pengguna**, filter misalnya `Role = Siswa`, lalu klik **Rapor** pada baris siswa.
2. Halaman rapor menampilkan identitas siswa, rekap kehadiran, rata-rata nilai, dan riwayat pengumpulan tugas.
3. Klik **Unduh PDF** untuk berkas PDF, **Cetak / Simpan PDF** untuk mencetak, atau **Kembali**.

Rapor siswa juga bisa diunduh langsung oleh siswa lewat menu **Laporan Perkembangan**.

---

## 6. Panduan Guru dan Wali Kelas

Sidebar guru memuat: **Dashboard, Tugas & PR, Buku Nilai, Pengumpulan Tugas**, lalu **Ubah Password** dan **Panduan Aplikasi (PDF)**. Menu yang tampil mengikuti izin role Anda.

Sebelum mengisi data kelas, pastikan admin sudah membuat **Penugasan Guru** yang menghubungkan akun Anda dengan kelas dan mata pelajaran.

### 6.1 Dashboard

Menampilkan kartu **Kelas dan mata pelajaran saya** (berdasarkan penugasan aktif) dan **Pengumuman** dari administrator. Bila kartu kelas kosong, hubungi admin untuk dibuatkan penugasan.

### 6.2 Tugas & PR

**Membuat tugas**

1. Buka **Tugas & PR**, pilih **Kelas dan mata pelajaran** (pilihan diambil dari penugasan Anda; mata pelajaran terisi otomatis).
2. Isi **Judul tugas**, **Batas pengumpulan**, **Nilai maksimal** (1-1000), dan **Instruksi / deskripsi**.
3. Centang **Publikasikan langsung** agar siswa langsung melihat tugas. Klik **Buat Tugas**.

**Daftar tugas** memiliki kolom: Tugas, Kelas, Mapel, Tenggat, Pengumpulan, Status (`Dipublikasikan`/`Draft`), Aksi (**Hapus**; penghapusan menghapus seluruh pengumpulan dan lampirannya).

### 6.3 Buku Nilai

1. Buka **Buku Nilai**, pada **Kelas & mapel** pilih kombinasi kelas dan mata pelajaran, lalu klik **Tampilkan Siswa**.
2. Isi **Jenis penilaian** (`Harian`, `Tugas`, `Kuis`, `UTS / Tengah semester`, `UAS / Akhir semester`, `Praktik`, `Proyek`), **Nama penilaian**, **Nilai maksimal**, dan **Tanggal penilaian**.
3. Isi kolom **Nilai baru** untuk siswa yang dinilai, lalu klik **Simpan Nilai Siswa**.
4. Mengisi judul penilaian yang sama untuk kelas dan mapel yang sama akan **memperbarui** nilai, bukan menggandakannya.

**Kolom tabel:** No, Nomor induk, Nama siswa, Rata-rata saat ini, Nilai baru.

### 6.4 Pengumpulan Tugas

Buka **Pengumpulan Tugas** untuk melihat jawaban siswa. **Kolom tabel:** Siswa, Kelas / mapel, Tugas, Waktu kirim, Jawaban / file (tautan **Unduh lampiran** bila ada), Penilaian.

Pada kolom **Penilaian**, isi **Nilai** (maksimal sesuai tugas) dan **Umpan balik**, lalu klik **Simpan**.

### 6.5 Absensi Kelas

Halaman absensi (`/teacher/attendance/{classId}?subject_id={subjectId}&date=YYYY-MM-DD`) sudah berjalan, tetapi **belum ada tautan menu atau tombol di dashboard yang mengarah ke sana**. Untuk saat ini, halaman ini perlu dibuka lewat alamat langsung dengan ID kelas dan ID mata pelajaran yang ditugaskan, atau menunggu penambahan tautan di UI.

Jika halaman terbuka:

1. Pilih **Tanggal absensi**, lalu klik **Tampilkan**.
2. Isi **Jam pelajaran mulai** dan **Catatan kelas** (opsional).
3. Untuk tiap siswa, pilih **Status** (`Hadir`, `Terlambat`, `Sakit`, `Izin`, `Alpa`), isi **Jam masuk** bila perlu, dan **Catatan**.
4. Klik **Simpan Absensi**. Mengisi ulang tanggal yang sama akan memperbarui catatan, bukan membuat ganda.
5. Bila perlu membatalkan, klik **Hapus absensi tanggal ini** dan setujui konfirmasi.

**Kolom tabel:** No, Nomor induk, Nama siswa, Status, Jam masuk, Catatan.

---

## 7. Panduan Siswa

Sidebar siswa memuat: **Dashboard, Tugas & PR, Nilai Saya, Laporan Perkembangan**, lalu **Ubah Password** dan **Panduan Aplikasi (PDF)**.

### 7.1 Dashboard

Menampilkan **Catatan absensi bulan ini**, **Tugas belum dikumpulkan**, **Kelas**, dan **Tahun ajaran** aktif.

### 7.2 Tugas & PR

Daftar tugas untuk kelas Anda menampilkan mata pelajaran, nama guru, tenggat, judul, dan instruksi.

**Mengirim tugas**

1. Pada kartu tugas, isi **Jawaban / catatan** (opsional) dan pilih **Lampiran** (opsional: `.pdf`, `.jpg`, `.jpeg`, `.png`, `.docx`, `.pptx`, `.xlsx`).
2. Klik **Kirim Tugas** (atau **Perbarui Pengumpulan** bila sudah pernah mengirim).
3. Setelah terkirim, kartu menampilkan waktu pengumpulan, nilai atau status **Menunggu penilaian**, serta umpan balik guru bila sudah ada.
4. Bila pernah mengirim lebih dari satu kali, klik **Riwayat versi pengumpulan** untuk melihat versi lama.
5. Bila tenggat lewat, muncul peringatan bahwa pengiriman dapat dicatat terlambat. Tautan **Lihat lampiran terkirim** menampilkan file yang sudah Anda kirim.

### 7.3 Nilai Saya

- **Rata-rata per mata pelajaran:** kartu persentase dan jumlah komponen nilai.
- **Riwayat nilai:** kolom Tanggal, Mata pelajaran, Komponen (beserta jenis penilaian), Nilai (`skor / nilai maksimal`), Persentase, Guru.

### 7.4 Laporan Perkembangan

Menampilkan **Rekap absensi**, **Rata-rata nilai**, dan **Riwayat pengumpulan tugas** (Tugas, Mata pelajaran, Dikirim, Nilai, Umpan balik).

Tombol di kanan atas: **Unduh PDF** (`/student/report/pdf`) dan **Cetak Rapor** (`/student/report/print`). Tautan **Unduh PDF** mengikuti izin `report_cards.export_pdf`, jadi bila akun Anda memakai role terbatas yang tidak memuat izin itu, tombol tersebut tidak akan berhasil dibuka.

---

## 8. Contoh alur kerja lengkap

### Contoh A: siswa baru sampai mendapat rapor

1. Admin membuka **Kelas & Jenjang** dan memastikan kelas tujuan serta **Tahun Ajaran** aktif sudah ada.
2. Admin membuka **Daftar Induk Siswa**, mengisi NIS/NISN, nama lengkap, kelas, dan email, lalu **Tambahkan ke Daftar Induk**. Status: `Menunggu aktivasi`.
3. Siswa membuka **Aktivasi akun siswa**, mengisi data yang sama persis dan password minimal 10 karakter. Status berubah menjadi `Sudah aktivasi`.
4. Guru mengisi **Absensi**, membuat **Tugas**, dan mengisi **Buku Nilai** untuk kelas tersebut.
5. Siswa mengerjakan tugas di **Tugas & PR** dan melihat hasil di **Nilai Saya**.
6. Siswa membuka **Laporan Perkembangan** dan mengunduh rapor PDF, atau admin membuka **Pengguna → Rapor** untuk siswa itu.

### Contoh B: guru membuat tugas dan menilai jawaban

1. Admin memastikan **Penugasan Guru** untuk guru, kelas, dan mata pelajaran sudah ada.
2. Guru membuka **Tugas & PR**, memilih kelas dan mapel, mengisi judul, tenggat, nilai maksimal, instruksi, lalu **Buat Tugas** dengan **Publikasikan langsung** tercentang.
3. Siswa mengirim jawaban atau lampiran lewat **Tugas & PR**.
4. Guru membuka **Pengumpulan Tugas**, mengunduh lampiran, mengisi nilai dan umpan balik, lalu **Simpan**.
5. Siswa melihat nilai dan umpan balik di kartu tugas serta di **Laporan Perkembangan**.

### Contoh C: Super Admin membatasi akses seorang guru

1. Super Admin membuka **Pengguna → Edit** pada akun guru tersebut.
2. Pada bagian **Role RBAC**, lepas centang role `guru`, lalu centang misalnya `guru_absensi` saja. Bagian **Profesi** boleh tetap `Guru` karena profesi hanya pencatatan.
3. Klik **Simpan Perubahan**.
4. Saat guru itu masuk, sidebar hanya menampilkan menu yang izinnya masih dimiliki. Bila semua role dicabut, akses ditolak (default deny).

---

## 9. Solusi masalah umum

| Gejala | Penyebab yang mungkin | Cara mengatasi |
|---|---|---|
| **Nomor induk atau password salah, atau akun tidak aktif** | Salah ketik, akun belum diaktifkan, atau admin menonaktifkan akun | Cek nomor induk, minta admin mengaktifkan akun atau mereset password |
| **Aktivasi siswa ditolak "Data tidak cocok dengan daftar siswa"** | NIS/NISN, nama lengkap, kelas, atau email berbeda dari daftar induk; atau data sudah diklaim | Cocokkan persis dengan data di **Daftar Induk Siswa**, hubungi admin bila perlu koreksi |
| **Email reset password tidak sampai** | `SMTP_HOST` belum dikonfigurasi, sehingga email tidak dikirim | Minta admin mereset password dari menu **Pengguna → Reset password** |
| **Tautan reset tidak valid atau sudah kedaluwarsa** | Tautan berlaku 30 menit dan sekali pakai | Ajukan permintaan lupa password baru |
| **Halaman 403 / akses ditolak** | Role RBAC tidak memiliki izin fitur, atau jenis akun lama tidak sesuai area | Hubungi Super Admin untuk memeriksa **Role & Permission** dan centang **Role RBAC** pada akun |
| **Tidak melihat menu Role & Permission, Profesi, atau Account Type** | Bukan Super Admin | Menu itu memang khusus Super Admin |
| **Dashboard guru kosong / "Belum ada penugasan"** | Belum ada **Penugasan Guru** untuk akun itu | Hubungi admin agar membuat penugasan guru-kelas-mapel |
| **Tombol Hapus kelas/mapel/profesi/role gagal** | Data masih dipakai akun atau transaksi lain; role sistem tidak bisa dihapus | Nonaktifkan bila tersedia, atau lepaskan penggunaannya terlebih dahulu |
| **Jadwal ditolak** | Bentrok pada kelas atau guru yang sama | Ubah hari atau jam agar tidak bertabrakan |
| **Laporan terlihat kosong padahal ada data** | **Laporan Sekolah** hanya merangkum absensi 30 hari terakhir dan nilai 90 hari terakhir | Cek rentang tanggal data dan halaman terkait (misalnya **Buku Nilai** atau **Absensi**) |
| **Melihat banner "Modul sedang dimigrasikan ... port 3000"** | Teks lama pada dashboard yang belum diperbarui; aplikasi Node port 3000 sudah pensiun | Abaikan banner itu. Gunakan menu Laravel yang ada di sidebar (port 8081 saat dijalankan dengan `serve.cmd`) |
| **Super Admin terakhir tidak bisa dicabut** | Pengaman agar sistem tidak kehilangan pengelola tertinggi | Tetapkan akun Super Admin lain terlebih dahulu |
| **Tidak bisa menonaktifkan atau mereset akun sendiri dari daftar Pengguna** | Pengaman by design | Gunakan menu **Ubah Password** untuk akun sendiri |

---

## 10. Catatan keamanan

- Gunakan password panjang (minimal 10 karakter) yang tidak dipakai di tempat lain.
- Jangan kirim password lewat chat atau email biasa. Password sementara dari admin sebaiknya disampaikan lewat kanal aman dan segera diganti.
- Jika akun dicurigai dipakai orang lain, minta admin mereset password. Reset akan menghentikan semua sesi login lama.
- Fitur **Masuk sebagai** hanya untuk Super Admin dan selalu tercatat di audit log. Klik **Kembali ke admin** segera setelah selesai memeriksa.
- Data siswa adalah data pribadi. Batasi ekspor CSV hanya untuk keperluan resmi.

---

## 11. Yang belum tersedia

Agar tidak salah ekspektasi, fitur berikut **belum** ada di aplikasi saat panduan ini ditulis:

- Portal orang tua/wali dan relasi orang tua-anak yang terverifikasi (role dan account type `orang_tua` sudah terdaftar, tetapi belum dipakai untuk login).
- Modul keuangan, sarpras, perpustakaan, bimbingan konseling, ekstrakurikuler, notifikasi, dan event.
- Multi-sekolah dalam satu instalasi (satu sekolah per instalasi).
- Jenjang PAUD/TK/SMK (yang didukung: SD, SMP, SMA).
- Penghapusan akun pengguna dan pengeditan penuh untuk tugas, nilai, absensi, daftar induk, jadwal, penugasan, dan tahun ajaran.
- Tautan menu langsung menuju halaman absensi guru.
- Pengiriman email reset password otomatis tanpa konfigurasi SMTP.
- Penerapan penuh *data scope* pada query (cakupan data seperti `assigned` atau `own` baru tercatat pada role dan sebagian ditegakkan di controller, belum untuk semua modul).

---

## 12. Glosarium istilah teknis

| Istilah | Arti sederhana |
|---|---|
| **Aplikasi web** | Program yang dibuka lewat browser, tanpa dipasang di komputer. |
| **Browser** | Program untuk membuka halaman web, misalnya Chrome atau Edge. |
| **Server** | Komputer yang menjalankan aplikasi dan melayani permintaan pengguna. |
| **Database** | Tempat menyimpan data secara rapi. Aplikasi ini memakai **MySQL**. |
| **Laravel** | Alat bantu siap pakai (framework PHP) yang dipakai membangun aplikasi ini. |
| **Blade** | Format halaman yang dipakai Laravel untuk menampilkan tampilan ke browser. |
| **Login / Sesi** | Proses masuk ke aplikasi. Sesi adalah tanda pengenal sementara agar tidak perlu mengetik password di setiap klik. |
| **Role** | Jabatan atau kedudukan di aplikasi yang menentukan izin, misalnya Super Admin, Guru, Siswa. |
| **Permission (izin)** | Satu kemampuan spesifik, misalnya `grades.update` untuk mengubah nilai. |
| **RBAC** | Cara mengatur akses lewat role dan izin, bukan satu-satu per orang. |
| **Profesi** | Catatan jenis pekerjaan (guru, pustakawan, bendahara). Tidak menentukan izin masuk. |
| **Account Type** | Jenis identitas akun (pegawai, siswa, orang tua, eksternal). |
| **Data scope** | Batas lingkup data yang seharusnya bisa diakses suatu role, misalnya hanya kelas yang ditugaskan. |
| **Super-only** | Izin yang hanya boleh dimiliki Super Admin. |
| **Default deny** | Aturan keamanan: apa yang tidak diberi izin otomatis ditolak. |
| **Audit log** | Catatan jejak aksi penting (siapa melakukan apa dan kapan). |
| **Impersonasi ("Masuk sebagai")** | Fitur Super Admin untuk melihat aplikasi dari sudut pandang akun lain saat memeriksa masalah. |
| **CSV** | Berkas tabel sederhana yang bisa dibuka di Excel, dipakai untuk ekspor daftar. |
| **PDF** | Berkas dokumen dengan tampilan tetap di semua perangkat, dipakai untuk rapor dan panduan. |
| **SMTP** | Layanan pengiriman email keluar. Belum aktif secara bawaan di instalasi ini. |
| **Artisan** | Perintah baris perintah Laravel, misalnya `php artisan db:backup`. |

---

## Sumber dan pembaruan

Panduan ini mengikuti fitur yang benar-benar terpasang di `D:\sekolah-cerdas`:

- Route: `laravel/routes/{auth,admin,teacher,student,shared,web}.php`
- Menu tampilan: `laravel/resources/views/layouts/app.blade.php` dan view per modul
- Aturan izin: `laravel/app/Services/Access/PermissionService.php`, `laravel/database/seeders/Fase3*.php`
- Status pengembangan: `README.md`, `docs/IMPLEMENTATION_PROGRESS.md`, `docs/PETA_APLIKASI.md`

**Catatan berkas panduan lain:** `docs/PANDUAN_APLIKASI_SEKOLAH_CERDAS.pdf` (menu **Panduan Aplikasi (PDF)**) berisi ringkasan singkat. Versi PDF telah diselaraskan dengan panduan ini; bila ada perubahan modul baru, perbarui berkas `laravel/resources/views/docs/panduan-pdf.blade.php` lalu jalankan `laravel-tools\artisan.cmd docs:pdf`.
