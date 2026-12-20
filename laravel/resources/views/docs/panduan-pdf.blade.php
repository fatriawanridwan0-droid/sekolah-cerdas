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
  ul { margin: 2px 0 8px 16px; padding: 0; }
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
</style>
</head>
<body>
  <div class="cover">
    <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/logo-sc.png'))) }}" alt="Logo Sekolah Cerdas">
    <h1>Panduan Aplikasi Sekolah Cerdas</h1>
    <div class="sub">Sistem Informasi Akademik dan Kesiswaan</div>
    <div class="note">Dibuat untuk admin sekolah, guru, dan siswa.<br>Ditulis dengan bahasa sederhana, dengan istilah teknis yang dijelaskan.</div>
    <div class="links">Portal: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a><br>Versi dokumen {{ $generatedAt->locale('id')->translatedFormat('j F Y H:i') }}</div>
  </div>

  <h2 class="new-page">1. Apa aplikasi ini?</h2>
  <div class="simple">
    <b>Sekolah Cerdas</b> adalah aplikasi web untuk mengelola kegiatan sekolah: akun pengguna, daftar siswa, kelas, mata pelajaran, jadwal, absensi, tugas, nilai, pengumuman, laporan, dan rapor.
    Anda membukanya lewat browser (Chrome, Edge, Firefox) - tidak perlu memasang aplikasi di komputer.
  </div>
  <div class="diagram"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/panduan-diagram.png'))) }}" alt="Diagram alur aplikasi"></div>
  <p class="muted">Gambar di atas menunjukkan alurnya: pengguna mengisi formulir di aplikasi, aplikasi mengolah, lalu database menyimpan hasilnya.</p>

  <h2>2. Siapa saja penggunanya?</h2>
  <table class="data"><thead><tr><th>Pengguna</th><th>Yang bisa dilakukan</th></tr></thead><tbody>
    <tr><td><b>Admin</b></td><td>Mengelola akun, daftar induk siswa, kelas, mata pelajaran, penugasan guru, tahun ajaran, jadwal, pengumuman, laporan, dan kenaikan kelas.</td></tr>
    <tr><td><b>Guru</b></td><td>Mengisi absensi, membuat tugas, mengisi nilai, dan menilai pengumpulan tugas pada kelas yang ditugaskan.</td></tr>
    <tr><td><b>Siswa</b></td><td>Melihat tugas, mengirim tugas, melihat nilai, laporan, dan rapor PDF.</td></tr>
  </tbody></table>

  <h2>3. Cara masuk (login)</h2>
  <ul>
    <li>Buka alamat portal: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a></li>
    <li>Isi <b>nomor induk</b> (NIP untuk guru/admin, NIS/NISN untuk siswa) dan <b>password</b>.</li>
    <li>Klik <b>Masuk ke Portal</b>.</li>
    <li>Lupa password? Klik <b>Lupa password?</b>, isi data yang diminta, lalu ikuti instruksi di email terdaftar.</li>
    <li>Siswa baru bisa <b>aktivasi akun</b> lewat menu <b>Aktivasi akun siswa</b> jika datanya sudah terdaftar di daftar induk.</li>
  </ul>
  <div class="warn"><b>Jaga password.</b> Jangan bagikan ke orang lain. Jika akun dinonaktifkan atau password direset admin, sesi login lama otomatis berakhir.</div>

  <h2 class="new-page">4. Fitur untuk Admin</h2>
  <h3>Pengguna</h3>
  <p>Membuat akun admin/guru, mencari dan memfilter, mengekspor CSV, mengedit nama/email/kelas, menonaktifkan akun, dan mereset password sementara.</p>
  <h3>Daftar Induk Siswa</h3>
  <p>Mendaftarkan identitas siswa (NIS/NISN, nama, kelas, email). Data ini menjadi syarat aktivasi akun siswa.</p>
  <h3>Kelas &amp; Mata Pelajaran</h3>
  <p>Membuat dan mengubah kelas per tahun ajaran, serta mata pelajaran per jenjang (SD/SMP/SMA). Data yang sudah dipakai tidak bisa dihapus sembarangan.</p>
  <h3>Penugasan Guru &amp; Jadwal</h3>
  <p>Menghubungkan guru, kelas, dan mata pelajaran; menyusun jadwal dengan penolakan otomatis jika bentrok.</p>
  <h3>Tahun Ajaran &amp; Kenaikan Kelas</h3>
  <p>Membuat dan mengaktifkan tahun ajaran. Halaman <b>Kenaikan Kelas</b> memetakan kelas lama ke kelas baru, membuat kelas tujuan otomatis, dan memindahkan siswa - dengan penanda siswa yang tinggal kelas dan audit log.</p>
  <h3>Pengumuman &amp; Laporan</h3>
  <p>Membuat pengumuman untuk semua/siswa/guru/kelas, serta melihat rekap absensi dan nilai.</p>
  <h3>Rapor Siswa</h3>
  <p>Dari daftar pengguna, klik <b>Rapor</b> untuk melihat rapor siswa dan mengunduh versi PDF.</p>

  <h2 class="new-page">5. Fitur untuk Guru</h2>
  <ul>
    <li><b>Absensi kelas:</b> memilih tanggal, mengisi status (hadir, terlambat, sakit, izin, alpa), jam masuk, dan catatan. Absensi bisa diperbarui tanpa membuat data ganda, dan bisa dihapus per tanggal.</li>
    <li><b>Tugas &amp; PR:</b> membuat tugas dengan tenggat, nilai maksimal, dan pilihan langsung dipublikasikan.</li>
    <li><b>Buku nilai:</b> mengisi nilai per kelas dan mata pelajaran. Mengirim ulang judul yang sama akan memperbarui nilai, bukan menggandakan.</li>
    <li><b>Pengumpulan tugas:</b> melihat jawaban siswa, mengunduh lampiran, memberi nilai dan umpan balik.</li>
    <li><b>Pengumuman:</b> pengumuman dari admin tampil di dashboard guru.</li>
  </ul>

  <h2>6. Fitur untuk Siswa</h2>
  <ul>
    <li><b>Tugas &amp; PR:</b> melihat tugas kelas, mengirim jawaban atau lampiran, dan mengirim ulang bila perlu. Versi lama tersimpan di <b>Riwayat versi pengumpulan</b>.</li>
    <li><b>Nilai Saya:</b> rata-rata per mata pelajaran dan riwayat nilai.</li>
    <li><b>Laporan Perkembangan:</b> rekap absensi, nilai, dan tugas. Tersedia tombol <b>Unduh PDF</b> dan cetak.</li>
  </ul>

  <h2>7. Kata teknis yang dipakai (dan artinya)</h2>
  <table class="data"><thead><tr><th>Istilah</th><th>Arti sederhana</th></tr></thead><tbody>
    <tr><td>Aplikasi web</td><td>Program yang dibuka lewat browser, tanpa dipasang di komputer.</td></tr>
    <tr><td>Browser</td><td>Program untuk membuka halaman internet, misalnya Chrome atau Edge.</td></tr>
    <tr><td>Server</td><td>Komputer yang menjalankan aplikasi dan menyimpan data.</td></tr>
    <tr><td>Database</td><td>Tempat menyimpan data secara rapi. Aplikasi ini memakai <b>MySQL</b>.</td></tr>
    <tr><td>Tabel</td><td>Daftar data berbentuk baris dan kolom di dalam database.</td></tr>
    <tr><td>Query</td><td>Perintah untuk mengambil atau mengubah data di database.</td></tr>
    <tr><td>Login</td><td>Masuk ke aplikasi memakai nomor induk dan password.</td></tr>
    <tr><td>Password</td><td>Kata sandi rahasia milik Anda.</td></tr>
    <tr><td>Hash (bcrypt)</td><td>Password diubah menjadi kode acak agar tidak bisa dibaca orang lain.</td></tr>
    <tr><td>Session</td><td>Tanda pengenal sementara selama Anda login, agar tidak perlu memasukkan password di setiap klik.</td></tr>
    <tr><td>Cookie</td><td>File kecil di browser yang menyimpan tanda sesi.</td></tr>
    <tr><td>CSRF token</td><td>Kode rahasia pada formulir agar tidak bisa dikirim diam-diam dari situs lain.</td></tr>
    <tr><td>Framework</td><td>Alat kerja siap pakai untuk membangun aplikasi.</td></tr>
    <tr><td>Laravel</td><td>Framework PHP yang dipakai aplikasi web ini.</td></tr>
    <tr><td>PHP</td><td>Bahasa pemrograman untuk membuat aplikasi web.</td></tr>
    <tr><td>Blade</td><td>Bahasa templat Laravel untuk menyusun halaman HTML.</td></tr>
    <tr><td>HTML / CSS / JavaScript</td><td>HTML = kerangka halaman; CSS = tampilan (warna, ukuran); JavaScript = interaksi di browser.</td></tr>
    <tr><td>Node.js</td><td>Runtime JavaScript yang dipakai utilitas skrip (seed, backup).</td></tr>
    <tr><td>Composer</td><td>Pengelola paket/library untuk PHP.</td></tr>
    <tr><td>Artisan</td><td>Perintah baris perintah Laravel, contoh <span class="mono">php artisan db:backup</span>.</td></tr>
    <tr><td>Migrasi</td><td>Catatan perubahan struktur database dari waktu ke waktu.</td></tr>
    <tr><td>Backup</td><td>Salinan cadangan data agar bisa dipulihkan bila rusak.</td></tr>
    <tr><td>PDF</td><td>Portable Document Format - dokumen dengan tampilan tetap di semua alat.</td></tr>
    <tr><td>Port</td><td>"Pintu" nomor untuk mengakses server, contoh 8081.</td></tr>
  </tbody></table>

  <h2 class="new-page">8. Tautan bermanfaat</h2>
  <ul>
    <li>Portal Sekolah Cerdas: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a></li>
    <li>Laravel (framework): <a href="https://laravel.com">https://laravel.com</a></li>
    <li>PHP (bahasa): <a href="https://www.php.net">https://www.php.net</a></li>
    <li>MySQL (database): <a href="https://dev.mysql.com">https://dev.mysql.com</a></li>
    <li>Dompdf (pembuat PDF): <a href="https://github.com/dompdf/dompdf">https://github.com/dompdf/dompdf</a></li>
  </ul>

  <h2>9. Tips aman</h2>
  <ul>
    <li>Gunakan password yang panjang dan tidak dipakai di tempat lain.</li>
    <li>Jangan kirim password lewat chat atau email biasa.</li>
    <li>Minta admin mereset password jika akun dicurigai dipakai orang lain.</li>
    <li>Data siswa adalah data pribadi - jangan dibagikan sembarangan.</li>
  </ul>

  <div class="footer-note">
    Dokumen dibuat otomatis oleh Sekolah Cerdas <span class="badge">PDF resmi</span> pada {{ $generatedAt->locale('id')->translatedFormat('j F Y H:i') }}.
    Buka portal: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </div>
</body>
</html>
