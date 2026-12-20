# Checklist sebelum penggunaan nyata

## Identitas dan akun
- [ ] Sekolah menetapkan apakah nomor induk yang dipakai siswa adalah NIS, NISN, atau nomor internal sekolah; untuk guru gunakan NIP/identitas pegawai.
- [ ] Semua akun admin/guru dibuat oleh admin yang berwenang.
- [ ] Daftar induk siswa dimasukkan dari sumber resmi sekolah dan diverifikasi.
- [ ] Email pemulihan diverifikasi; jika anak tidak memiliki email, gunakan alur wali/orang tua atau reset oleh admin sesuai SOP.
- [ ] Password demo/default diganti.
- [ ] Admin menerapkan prinsip least privilege dan review akun berkala.

## Absensi
- [ ] Tentukan definisi hadir, terlambat, sakit, izin, alpa, dispensasi, kegiatan sekolah, dan koreksi absensi.
- [ ] Tetapkan jam masuk, jadwal pelajaran, toleransi keterlambatan, dan siapa yang berwenang mengoreksi catatan.
- [ ] Tetapkan alur persetujuan surat sakit/izin dan bukti pendukung.
- [ ] Uji rekap per hari, bulan, semester, kelas, dan siswa.
- [ ] Tentukan kebijakan audit dan periode penguncian data absensi.

## Penilaian dan tugas
- [ ] Konfirmasi kategori penilaian, bobot, skala, remedial, pembulatan, dan aturan rapor sesuai kurikulum sekolah.
- [ ] Tentukan kapan nilai terlihat oleh siswa dan apakah nilai dapat direvisi.
- [ ] Tetapkan batas ukuran/tipe file, retensi, dan pemeriksaan malware.
- [ ] Uji tenggat, pengumpulan terlambat, revisi tugas, penilaian, serta umpan balik.

## Keamanan dan operasi
- [ ] Gunakan HTTPS dan reverse proxy yang dikonfigurasi dengan benar.
- [ ] Buat user MySQL khusus aplikasi yang hanya memiliki hak pada database aplikasi; jangan gunakan `root` untuk aplikasi.
- [ ] Gunakan `SESSION_SECRET` acak dan rahasiakan `.env`.
- [ ] Konfigurasikan SMTP dengan autentikasi aman untuk reset password.
- [ ] Batasi akses server, aktifkan firewall, dan lakukan patch rutin.
- [ ] Enkripsi backup, batasi siapa yang dapat mengaksesnya, dan uji restore.
- [ ] Tentukan retensi data, log akses, prosedur insiden, dan kebijakan privasi.
- [ ] Uji role admin/guru/siswa dan akses lintas kelas sebelum go-live.
- [ ] Lakukan load test dengan proyeksi jumlah siswa dan concurrency sekolah.

Aplikasi ini merupakan starter/MVP, bukan sertifikasi keamanan atau pengganti audit sistem sebelum go-live.
