<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Panduan Aplikasi Sekolah Cerdas</title>
<style>
  @page { margin: 32px 38px; }
  body { font-family: DejaVu Sans, sans-serif; color: #142033; font-size: 10.5px; line-height: 1.55; }
  .cover { text-align: center; padding-top: 120px; }
  .cover img { width: 96px; height: 96px; }
  .cover h1 { font-size: 28px; color: #162a46; margin: 18px 0 4px; }
  .cover .sub { color: #778399; font-size: 12px; text-transform: uppercase; letter-spacing: 2px; }
  .cover .note { margin-top: 26px; color: #58677c; font-size: 10px; }
  .cover .links { margin-top: 40px; font-size: 9.5px; color: #98a4b5; }
  .cover .links a { color: #3269e8; text-decoration: none; }
  h2 { font-size: 14px; color: #162a46; margin: 18px 0 6px; border-bottom: 1px solid #dfe5ee; padding-bottom: 4px; }
  h3 { font-size: 11.5px; color: #2457cc; margin: 12px 0 3px; }
  p { margin: 0 0 6px; }
  ul, ol { margin: 2px 0 8px 16px; padding: 0; }
  li { margin-bottom: 2px; }
  .muted { color: #778399; }
  .simple { background: #eef4ff; border-left: 4px solid #3269e8; padding: 8px 10px; margin: 8px 0 10px; }
  .warn { background: #fff7e9; border-left: 4px solid #b97914; padding: 8px 10px; margin: 8px 0 10px; }
  table.data { width: 100%; border-collapse: collapse; margin: 4px 0 10px; }
  table.data th, table.data td { border: 1px solid #dfe5ee; padding: 4px 6px; text-align: left; vertical-align: top; }
  table.data th { background: #f3f6fc; font-size: 9px; text-transform: uppercase; color: #58677c; }
  .diagram { text-align: center; margin: 6px 0 10px; }
  .diagram img { width: 100%; max-width: 620px; }
  .new-page { page-break-before: always; }
  .footer-note { margin-top: 14px; border-top: 1px solid #e3e9f2; padding-top: 5px; font-size: 8.5px; color: #98a4b5; }
  .footer-note a { color: #3269e8; text-decoration: none; }
  .badge { display: inline-block; background: #edf2ff; color: #315fd0; padding: 1px 6px; border-radius: 7px; font-size: 8.5px; }
  .mono { font-family: DejaVu Sans Mono, monospace; font-size: 9px; }
</style>
</head>
<body>
  <div class="cover">
    <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/logo-sc.png'))) }}" alt="Logo Sekolah Cerdas">
    <h1>Panduan Aplikasi Sekolah Cerdas</h1>
    <div class="sub">Sistem Informasi Akademik dan Kesiswaan</div>
    <div class="note">Dibuat untuk Super Admin, Admin Sekolah, Guru, Wali Kelas, dan Siswa.<br>Ditulis dengan bahasa sederhana, dengan istilah teknis yang dijelaskan.<br>Panduan lengkap langkah demi langkah: <b>docs/PANDUAN_PENGGUNA.md</b>.</div>
    <div class="links">Portal: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a><br>Versi dokumen {{ $generatedAt->locale('id')->translatedFormat('j F Y H:i') }}</div>
  </div>

  <h2 class="new-page">1. Apa aplikasi ini?</h2>
  <div class="simple">
    <b>Sekolah Cerdas</b> adalah aplikasi web untuk mengelola kegiatan sekolah: akun pengguna, daftar induk siswa, kelas, mata pelajaran, penugasan guru, jadwal, absensi, tugas, nilai, pengumuman, laporan, dan rapor.
    Anda membukanya lewat browser (Chrome, Edge, Firefox), tidak perlu memasang aplikasi di komputer.
  </div>
  <div class="diagram"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/panduan-diagram.png'))) }}" alt="Diagram alur aplikasi"></div>
  <p class="muted">Gambar di atas menunjukkan alurnya: pengguna mengisi formulir di aplikasi, aplikasi memeriksa izin dan mengolah, lalu database menyimpan hasilnya.</p>

  <h2>2. Siapa saja penggunanya?</h2>
  <table class="data"><thead><tr><th>Pengguna</th><th>Yang bisa dilakukan</th></tr></thead><tbody>
    <tr><td><b>Super Admin</b></td><td>Semua menu, termasuk <b>Role &amp; Permission</b>, <b>Profesi</b>, <b>Account Type</b>, pengaturan role/profesi per akun, dan fitur <b>Masuk sebagai</b> untuk memeriksa akun lain.</td></tr>
    <tr><td><b>Admin Sekolah</b></td><td>Semua menu operasional: pengguna, daftar induk, kelas, mapel, penugasan, tahun ajaran, kenaikan kelas, jadwal, pengumuman, laporan, dan rapor. Tidak mengelola izin sistem inti.</td></tr>
    <tr><td><b>Guru / Wali Kelas</b></td><td>Melihat kelas dan pengumuman, membuat tugas, mengisi buku nilai, menilai pengumpulan tugas, dan mengisi absensi pada kelas yang ditugaskan. Wali kelas mendapat tambahan akses data siswa dan rapor.</td></tr>
    <tr><td><b>Siswa</b></td><td>Melihat dan mengirim tugas (termasuk riwayat versi), melihat nilai, melihat laporan perkembangan, dan mengunduh rapor PDF.</td></tr>
    <tr><td><b>Role terbatas</b></td><td>Role siap pakai seperti <span class="mono">guru_absensi</span>, <span class="mono">guru_tugas</span>, <span class="mono">guru_nilai</span>, <span class="mono">siswa_tugas</span>, dan <span class="mono">siswa_rapor</span> membatasi menu sesuai izin yang dicentang Super Admin.</td></tr>
  </tbody></table>
  <p class="muted">Role <b>Orang Tua/Wali</b> sudah terdaftar, tetapi portal orang tua belum tersedia. Izin yang tidak diberikan otomatis ditolak (default deny).</p>

  <h2>3. Cara masuk, aktivasi, dan keluar</h2>
  <ul>
    <li>Buka alamat portal: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>.</li>
    <li>Isi <b>Nomor induk (NIP / NIS / NISN)</b> dan <b>Password</b>, lalu klik <b>Masuk ke Portal</b>.</li>
    <li>Akun baru atau akun yang passwordnya direset admin wajib mengganti password pada login pertama.</li>
    <li>Klik <b>Keluar</b> di pojok kanan atas untuk mengakhiri sesi.</li>
  </ul>
  <h3>Aktivasi akun siswa</h3>
  <ol>
    <li>Admin mendaftarkan NIS/NISN, nama lengkap, kelas, dan email di menu <b>Daftar Induk Siswa</b>.</li>
    <li>Siswa klik <b>Aktivasi akun siswa</b> di halaman login dan mengisi data yang <b>sama persis</b> dengan daftar induk, plus password minimal 10 karakter.</li>
    <li>Setelah berhasil, siswa masuk memakai nomor induk dan password baru.</li>
  </ol>
  <h3>Lupa password</h3>
  <p>Klik <b>Lupa password?</b>, isi nomor induk, nama lengkap, email, dan kelas (khusus siswa). Tautan reset berlaku 30 menit dan sekali pakai. Email hanya terkirim bila SMTP sudah dikonfigurasi; bila belum, minta admin mereset password lewat menu <b>Pengguna</b>.</p>
  <div class="warn"><b>Jaga password.</b> Jangan bagikan ke orang lain. Bila akun dinonaktifkan atau password direset admin, semua sesi login lama otomatis berakhir.</div>

  <h2 class="new-page">4. Menu umum dan Mode Masuk sebagai</h2>
  <ul>
    <li><b>Ubah Password:</b> isi password saat ini, password baru (minimal 10 karakter), dan ulangi password.</li>
    <li><b>Panduan Aplikasi (PDF):</b> membuka ringkasan panduan ini di tab baru.</li>
    <li><b>Masuk sebagai</b> (khusus Super Admin): tombol pada daftar <b>Pengguna</b> untuk melihat aplikasi dari akun guru atau siswa saat memeriksa masalah. Pita kuning muncul selama mode ini; klik <b>Kembali ke admin</b> untuk berhenti. Setiap perpindahan tercatat di audit log. Akun Super Admin tidak bisa diimpersonasi.</li>
  </ul>

  <h2>5. Fitur untuk Super Admin dan Admin Sekolah</h2>
  <h3>Dashboard &amp; Pengguna</h3>
  <p>Dashboard menampilkan ringkasan siswa, guru, kelas, tugas, absensi hari ini, dan delapan aktivitas terakhir. Di menu <b>Pengguna</b>, admin dapat membuat akun admin/guru (nomor induk, nama, email, role, password sementara), mencari dan memfilter (role, status), mengekspor CSV, mengedit nama/email/kelas, menonaktifkan akun, mereset password, dan membuka rapor siswa. Khusus Super Admin, halaman <b>Edit</b> juga menyediakan centang <b>Role RBAC</b> dan <b>Profesi</b>.</p>
  <h3>Role &amp; Permission, Profesi, Account Type (khusus Super Admin)</h3>
  <ul>
    <li><b>Role &amp; Permission:</b> membuat role sendiri (kode, nama, data scope), membuka <b>Edit</b> untuk mencentang izin per modul, dan menghapus role buatan sendiri yang belum dipakai. Izin bertanda <span class="mono">super-only</span> hanya untuk Super Admin.</li>
    <li><b>Profesi:</b> mencatat jenis pekerjaan (guru, pustakawan, bendahara). Profesi tidak mengatur akses. Profesi yang sudah dipakai akun cukup dinonaktifkan, tidak dihapus.</li>
    <li><b>Account Type:</b> jenis identitas akun (pegawai, siswa, orang tua, eksternal, atau buatan sendiri).</li>
  </ul>
  <h3>Data akademik</h3>
  <ul>
    <li><b>Daftar Induk Siswa:</b> mendaftarkan identitas siswa, filter status aktivasi, dan ekspor CSV.</li>
    <li><b>Kelas &amp; Jenjang:</b> membuat dan mengubah kelas per tahun ajaran untuk SD/SMP/SMA, termasuk wali kelas.</li>
    <li><b>Mata Pelajaran:</b> mengelola mapel per jenjang (aktif/nonaktif).</li>
    <li><b>Penugasan Guru:</b> menghubungkan guru, kelas, dan mapel agar guru bisa mengakses kelasnya.</li>
    <li><b>Tahun Ajaran:</b> menambah tahun ajaran dan menekan <b>Jadikan aktif</b> pada tahun yang dipilih.</li>
    <li><b>Kenaikan Kelas:</b> pilih tahun asal dan tujuan, klik <b>Buat kelas tujuan yang belum ada</b> (rollover), periksa pemetaan kelas tujuan dan <b>Pilih siswa tinggal kelas</b>, lalu <b>Jalankan Kenaikan Kelas</b>.</li>
    <li><b>Jadwal Pelajaran:</b> menyusun jadwal; sistem menolak bentrok kelas atau guru.</li>
    <li><b>Pengumuman:</b> membuat pengumuman untuk semua pengguna, semua siswa, semua guru, atau satu kelas; tersedia tombol Edit dan Hapus.</li>
    <li><b>Laporan:</b> rekap absensi 30 hari terakhir dan rata-rata nilai 90 hari terakhir.</li>
    <li><b>Rapor Siswa:</b> dari daftar <b>Pengguna</b>, klik <b>Rapor</b> pada baris siswa untuk melihat, mencetak, atau mengunduh PDF.</li>
  </ul>

  <h2 class="new-page">6. Fitur untuk Guru</h2>
  <ul>
    <li><b>Dashboard:</b> kartu kelas dan mata pelajaran dari penugasan aktif, serta pengumuman admin. Jika kosong, hubungi admin untuk dibuatkan penugasan.</li>
    <li><b>Tugas &amp; PR:</b> membuat tugas dengan kelas/mapel, judul, tenggat, nilai maksimal, instruksi, dan centang <b>Publikasikan langsung</b>. Daftar tugas menyediakan tombol <b>Hapus</b>.</li>
    <li><b>Buku Nilai:</b> pilih kelas dan mapel, pilih jenis penilaian (Harian, Tugas, Kuis, UTS, UAS, Praktik, Proyek), isi nama penilaian, nilai maksimal, tanggal, dan nilai per siswa, lalu <b>Simpan Nilai Siswa</b>. Judul yang sama memperbarui nilai yang sudah ada.</li>
    <li><b>Pengumpulan Tugas:</b> melihat jawaban siswa, <b>Unduh lampiran</b>, mengisi nilai dan umpan balik, lalu <b>Simpan</b>.</li>
    <li><b>Absensi Kelas:</b> halaman absensi sudah berjalan lewat alamat langsung <span class="mono">/teacher/attendance/{classId}?subject_id={subjectId}&amp;date=YYYY-MM-DD</span>, tetapi belum ada tautan di menu sidebar. Isi tanggal, jam mulai, status tiap siswa (Hadir, Terlambat, Sakit, Izin, Alpa), jam masuk, dan catatan, lalu <b>Simpan Absensi</b>. Tersedia <b>Hapus absensi tanggal ini</b>.</li>
  </ul>

  <h2>7. Fitur untuk Siswa</h2>
  <ul>
    <li><b>Dashboard:</b> catatan absensi bulan ini, tugas belum dikumpulkan, kelas, dan tahun ajaran.</li>
    <li><b>Tugas &amp; PR:</b> melihat tugas kelas, mengisi jawaban atau lampiran (.pdf, .jpg, .jpeg, .png, .docx, .pptx, .xlsx), klik <b>Kirim Tugas</b> atau <b>Perbarui Pengumpulan</b>. Tersedia <b>Riwayat versi pengumpulan</b> dan <b>Lihat lampiran terkirim</b>.</li>
    <li><b>Nilai Saya:</b> rata-rata per mata pelajaran dan riwayat nilai (tanggal, komponen, nilai, persentase, guru).</li>
    <li><b>Laporan Perkembangan:</b> rekap absensi, rata-rata nilai, dan riwayat pengumpulan tugas. Tersedia tombol <b>Unduh PDF</b> dan <b>Cetak Rapor</b>.</li>
  </ul>

  <h2>8. Contoh alur singkat</h2>
  <p>Admin mendaftarkan siswa di <b>Daftar Induk Siswa</b> &rarr; siswa melakukan <b>Aktivasi akun siswa</b> &rarr; guru membuat <b>Tugas</b> dan mengisi <b>Absensi</b> serta <b>Buku Nilai</b> &rarr; siswa mengirim tugas &rarr; guru memberi nilai di <b>Pengumpulan Tugas</b> &rarr; siswa mengunduh rapor di <b>Laporan Perkembangan</b> (atau admin lewat <b>Pengguna &rarr; Rapor</b>).</p>

  <h2>9. Masalah umum dan yang belum tersedia</h2>
  <table class="data"><thead><tr><th>Kendala</th><th>Cara mengatasi</th></tr></thead><tbody>
    <tr><td>Aktivasi siswa ditolak</td><td>Cocokkan persis NIS/NISN, nama, kelas, dan email dengan daftar induk; hubungi admin bila data perlu diperbaiki.</td></tr>
    <tr><td>Email reset tidak sampai</td><td>SMTP belum aktif. Minta admin mereset password lewat menu <b>Pengguna</b>.</td></tr>
    <tr><td>Halaman 403 / menu tidak tampil</td><td>Izin belum diberikan pada role. Hubungi Super Admin untuk memeriksa <b>Role &amp; Permission</b> dan <b>Role RBAC</b> pada akun.</td></tr>
    <tr><td>Dashboard guru kosong</td><td>Belum ada <b>Penugasan Guru</b>. Hubungi admin.</td></tr>
    <tr><td>Hapus data gagal</td><td>Data masih dipakai akun/transaksi lain, atau itu role sistem. Nonaktifkan bila tersedia.</td></tr>
    <tr><td>Banner "Modul sedang dimigrasikan ... port 3000"</td><td>Teks lama pada dashboard. Aplikasi Node lama sudah pensiun; gunakan menu di sidebar ini.</td></tr>
  </tbody></table>
  <p class="muted"><b>Belum tersedia:</b> portal orang tua, modul keuangan/sarpras/perpustakaan/BK/ekstrakurikuler/notifikasi, multi-sekolah, jenjang PAUD/TK/SMK, penghapusan akun pengguna, tautan menu langsung ke absensi guru, dan pengiriman email reset tanpa SMTP.</p>

  <h2 class="new-page">10. Kata teknis yang dipakai (dan artinya)</h2>
  <table class="data"><thead><tr><th>Istilah</th><th>Arti sederhana</th></tr></thead><tbody>
    <tr><td>Aplikasi web / Browser</td><td>Program yang dibuka lewat browser (Chrome, Edge), tanpa dipasang di komputer.</td></tr>
    <tr><td>Server / Database</td><td>Komputer yang menjalankan aplikasi / tempat menyimpan data secara rapi (MySQL).</td></tr>
    <tr><td>Login / Sesi</td><td>Masuk memakai nomor induk dan password; sesi menjaga Anda tetap masuk selama bekerja.</td></tr>
    <tr><td>Role</td><td>Kedudukan di aplikasi yang menentukan izin, misalnya Super Admin, Guru, Siswa.</td></tr>
    <tr><td>Permission (izin)</td><td>Satu kemampuan tertentu, misalnya <span class="mono">grades.update</span> untuk mengubah nilai.</td></tr>
    <tr><td>RBAC</td><td>Pengaturan akses lewat role dan izin, bukan satu per satu per pengguna.</td></tr>
    <tr><td>Profesi / Account Type</td><td>Jenis pekerjaan / jenis identitas akun. Keduanya bukan penentu izin aplikasi.</td></tr>
    <tr><td>Super-only</td><td>Izin khusus Super Admin, misalnya mengelola role dan permission.</td></tr>
    <tr><td>Default deny</td><td>Aturan keamanan: izin yang tidak diberikan otomatis ditolak.</td></tr>
    <tr><td>Audit log</td><td>Catatan jejak aksi penting: siapa melakukan apa dan kapan.</td></tr>
    <tr><td>Masuk sebagai</td><td>Fitur Super Admin untuk memeriksa aplikasi dari akun lain.</td></tr>
    <tr><td>Hash (bcrypt)</td><td>Password diubah menjadi kode acak agar tidak bisa dibaca orang lain.</td></tr>
    <tr><td>CSRF token</td><td>Kode rahasia pada formulir agar tidak bisa dikirim diam-diam dari situs lain.</td></tr>
    <tr><td>Laravel / Blade</td><td>Alat bantu (framework PHP) / format halaman yang dipakai aplikasi ini.</td></tr>
    <tr><td>Artisan / CSV / PDF</td><td>Perintah baris perintah Laravel / berkas tabel untuk Excel / dokumen dengan tampilan tetap.</td></tr>
    <tr><td>SMTP</td><td>Layanan pengiriman email keluar; belum aktif secara bawaan.</td></tr>
    <tr><td>Port</td><td>"Pintu" nomor untuk mengakses server, contoh 8081.</td></tr>
  </tbody></table>

  <h2>11. Tips aman dan tautan bermanfaat</h2>
  <ul>
    <li>Gunakan password panjang dan tidak dipakai di tempat lain; jangan kirim password lewat chat atau email biasa.</li>
    <li>Minta admin mereset password bila akun dicurigai dipakai orang lain.</li>
    <li>Data siswa adalah data pribadi; jangan dibagikan sembarangan, termasuk berkas ekspor CSV.</li>
    <li>Portal Sekolah Cerdas: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a></li>
    <li>Laravel: <a href="https://laravel.com">https://laravel.com</a> &middot; PHP: <a href="https://www.php.net">https://www.php.net</a> &middot; MySQL: <a href="https://dev.mysql.com">https://dev.mysql.com</a></li>
  </ul>

  <div class="footer-note">
    Dokumen dibuat otomatis oleh Sekolah Cerdas <span class="badge">PDF resmi</span> pada {{ $generatedAt->locale('id')->translatedFormat('j F Y H:i') }}.
    Panduan langkah demi langkah lengkap tersedia di <span class="mono">docs/PANDUAN_PENGGUNA.md</span>.
    Buka portal: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </div>
</body>
</html>
