<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <style>
    @page { margin: 18mm 16mm; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; color: #111827; }
    h1 { margin: 0 0 4mm; font-size: 16pt; text-align: center; }
    .sub { margin: 0 0 7mm; text-align: center; font-size: 9pt; color: #475569; }
    .section { margin: 5mm 0 2mm; padding: 2mm 0; font-weight: bold; border-bottom: 1px solid #94a3b8; }
    .grid { width: 100%; border-collapse: collapse; }
    .grid td { width: 50%; padding: 2.2mm 2mm; vertical-align: bottom; }
    .field { display: block; margin-top: 1mm; height: 7mm; border-bottom: 1px solid #334155; }
    .wide { width: 100%; }
    .check { margin-right: 2mm; }
    .note { margin-top: 6mm; font-size: 8pt; color: #475569; }
  </style>
</head>
<body>
  <h1>{{ $title }}</h1>
  <p class="sub">Sekolah Cerdas • Isi dengan huruf cetak • Tanda tangan diperlukan pada bagian akhir</p>

  @if($formCode === 'pendaftaran-siswa')
    <div class="section">A. Identitas Akun</div>
    <table class="grid"><tr><td>Nama lengkap<div class="field"></div></td><td>Nomor induk / NIS (otomatis)<div class="field"></div></td></tr><tr><td>Email<div class="field"></div></td><td>Status akun: <span class="check">□ Aktif</span><span class="check">□ Tidak aktif</span></td></tr></table>
    <div class="section">B. Data Pribadi</div>
    <table class="grid"><tr><td>NIK<div class="field"></div></td><td>Jenis kelamin: <span class="check">□ Laki-laki</span><span class="check">□ Perempuan</span></td></tr><tr><td>Tempat lahir<div class="field"></div></td><td>Tanggal lahir<div class="field"></div></td></tr><tr><td>Agama<div class="field"></div></td><td>Kewarganegaraan<div class="field"></div></td></tr><tr><td>No. HP<div class="field"></div></td><td>Email orang tua / wali<div class="field"></div></td></tr></table>
    <div class="section">C. Alamat dan Kartu Keluarga</div>
    <table class="grid"><tr><td colspan="2">Alamat lengkap<div class="field wide"></div></td></tr><tr><td>RT / RW<div class="field"></div></td><td>Kelurahan / Desa<div class="field"></div></td></tr><tr><td>Kecamatan<div class="field"></div></td><td>Kabupaten / Kota<div class="field"></div></td></tr><tr><td>Provinsi / Kode pos<div class="field"></div></td><td>No. KK (16 digit)<div class="field"></div></td></tr></table>
    <div class="section">D. Data Siswa</div>
    <table class="grid"><tr><td>NISN<div class="field"></div></td><td>Kelas / Jenjang<div class="field"></div></td></tr><tr><td>Tahun masuk<div class="field"></div></td><td>Asal sekolah<div class="field"></div></td></tr></table>
  @elseif($formCode === 'pendaftaran-staff-guru')
    <div class="section">A. Identitas Akun</div>
    <table class="grid"><tr><td>Nama lengkap<div class="field"></div></td><td>Nomor induk / NIP<div class="field"></div></td></tr><tr><td>Email<div class="field"></div></td><td>No. HP<div class="field"></div></td></tr></table>
    <div class="section">B. Data Pribadi</div>
    <table class="grid"><tr><td>NIK<div class="field"></div></td><td>Jenis kelamin: <span class="check">□ L</span><span class="check">□ P</span></td></tr><tr><td>Tempat / tanggal lahir<div class="field"></div></td><td>Agama<div class="field"></div></td></tr><tr><td>Alamat lengkap<div class="field"></div></td><td>Kewarganegaraan<div class="field"></div></td></tr></table>
    <div class="section">C. Data Kepegawaian</div>
    <table class="grid"><tr><td>Kategori: <span class="check">□ PNS</span><span class="check">□ PPPK</span><span class="check">□ Non-ASN</span></td><td>Jenis kontrak<div class="field"></div></td></tr><tr><td>NIP / NUPTK<div class="field"></div></td><td>TMT<div class="field"></div></td></tr><tr><td>Kontrak mulai / berakhir<div class="field"></div></td><td>No. SK<div class="field"></div></td></tr><tr><td>Mata pelajaran utama<div class="field"></div></td><td>Profesi / jabatan<div class="field"></div></td></tr></table>
  @elseif($formCode === 'pendaftaran-akun-admin')
    <div class="section">A. Identitas Akun Admin</div>
    <table class="grid"><tr><td>Nama lengkap<div class="field"></div></td><td>Nomor induk<div class="field"></div></td></tr><tr><td>Email<div class="field"></div></td><td>No. HP<div class="field"></div></td></tr><tr><td>Profesi / jabatan<div class="field"></div></td><td>Status: <span class="check">□ Aktif</span><span class="check">□ Tidak aktif</span></td></tr></table>
    <div class="section">B. Data Pribadi</div>
    <table class="grid"><tr><td>NIK<div class="field"></div></td><td>Jenis kelamin: <span class="check">□ L</span><span class="check">□ P</span></td></tr><tr><td>Tempat / tanggal lahir<div class="field"></div></td><td>Agama<div class="field"></div></td></tr><tr><td>Alamat lengkap<div class="field"></div></td><td>Kewarganegaraan<div class="field"></div></td></tr></table>
    <div class="section">C. Akses Sistem</div>
    <table class="grid"><tr><td>Role RBAC<div class="field"></div></td><td>Group akses<div class="field"></div></td></tr><tr><td colspan="2">Catatan kewenangan<div class="field wide"></div></td></tr></table>
  @else
    <div class="section">A. Identitas Akun Orang Tua / Wali</div>
    <table class="grid"><tr><td>Nama lengkap<div class="field"></div></td><td>Nomor induk<div class="field"></div></td></tr><tr><td>Email<div class="field"></div></td><td>No. HP<div class="field"></div></td></tr></table>
    <div class="section">B. Data Pribadi</div>
    <table class="grid"><tr><td>NIK<div class="field"></div></td><td>Jenis kelamin: <span class="check">□ L</span><span class="check">□ P</span></td></tr><tr><td>Tempat / tanggal lahir<div class="field"></div></td><td>Agama<div class="field"></div></td></tr><tr><td>Alamat lengkap<div class="field"></div></td><td>Pekerjaan<div class="field"></div></td></tr></table>
    <div class="section">C. Hubungan dengan Siswa</div>
    <table class="grid"><tr><td>Hubungan: <span class="check">□ Ayah</span><span class="check">□ Ibu</span><span class="check">□ Wali</span></td><td>ID / Nomor induk siswa<div class="field"></div></td></tr><tr><td>Nama siswa<div class="field"></div></td><td>No. KK (16 digit)<div class="field"></div></td></tr></table>
  @endif

  <div class="section">Persetujuan</div>
  <table class="grid"><tr><td>Pembuat / pemohon<div class="field"></div></td><td>Disetujui admin<div class="field"></div></td></tr><tr><td>Tanggal<div class="field"></div></td><td>Tanda tangan<div class="field"></div></td></tr></table>
  <p class="note">Catatan: formulir ini mengikuti field utama pada sistem. Data sensitif harus diverifikasi sebelum akun dibuat.</p>
</body>
</html>
