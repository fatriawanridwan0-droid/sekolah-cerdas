# Rencana Uji Penerimaan (UAT)

> Catatan (20/12/2026): standar pengujian resmi ada di `docs/STANDAR_PENGUJIAN.md`.
> Daftar skenario di bawah tetap dipakai, tetapi bukti utama harus melalui **UI (browser)**, bukan command/HTTP buatan.
> Database utama `sekolah_cerdas` adalah pusat pengembangan; data uji tidak dihapus otomatis.

## Admin
1. Login sebagai ADMIN001.
2. Tambah tahun ajaran uji, aktifkan sesuai prosedur.
3. Buat kelas SD, SMP, SMA dan pastikan validasi rentang tingkat.
4. Buat satu guru dan pastikan guru dapat login serta diminta mengganti password.
5. Buat mata pelajaran dan penugasan guru.
6. Tambah satu siswa pada daftar induk dengan email terdaftar.
7. Pastikan siswa tanpa data induk atau nama/kelas/email tidak cocok tidak dapat mendaftar.
8. Nonaktifkan akun uji dan pastikan akun tersebut tidak dapat login.

## Guru
1. Login dengan akun guru demo.
2. Pastikan hanya kelas/mata pelajaran yang ditugaskan yang muncul.
3. Isi absensi dengan variasi hadir, terlambat, sakit, izin, dan alpa.
4. Buka ulang tanggal dan pastikan data tersimpan benar.
5. Buat tugas dengan tenggat.
6. Periksa pengumpulan siswa dan beri nilai/umpan balik.
7. Input beberapa komponen nilai dan pastikan batas nilai maksimal diterapkan.

## Siswa
1. Login dengan akun demo.
2. Pastikan hanya tugas kelas sendiri yang terlihat.
3. Kirim jawaban dan lampiran file yang diizinkan.
4. Uji lampiran tipe yang tidak diizinkan dan ukuran melebihi batas.
5. Pastikan siswa tidak bisa membuka URL data milik siswa lain.
6. Pastikan nilai dan laporan menampilkan data yang sudah dicatat guru.

## Keamanan
1. Coba akses `/admin` menggunakan akun guru dan siswa: harus 403.
2. Coba akses `/teacher` menggunakan akun siswa: harus 403.
3. Kirim form tanpa CSRF token: harus 403.
4. Uji brute force login: rate limit harus bekerja.
5. Uji session setelah logout: cookie/session lama tidak boleh mengakses halaman privat.
6. Uji reset password dengan token kedaluwarsa dan token yang sudah dipakai.
7. Uji akses unduh lampiran lintas siswa/kelas.
