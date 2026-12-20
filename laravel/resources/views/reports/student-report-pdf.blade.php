<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rapor {{ $student->full_name }}</title>
<style>
  @page { margin: 28px 34px; }
  body { font-family: DejaVu Sans, sans-serif; color: #142033; font-size: 11px; line-height: 1.5; }
  .header { border-bottom: 3px solid #162a46; padding-bottom: 10px; margin-bottom: 14px; }
  .header table { width: 100%; border-collapse: collapse; }
  .header td { vertical-align: middle; border: 0; padding: 0; }
  .logo { width: 58px; height: 58px; }
  .school { font-size: 20px; font-weight: bold; color: #162a46; }
  .subtitle { color: #778399; font-size: 9px; text-transform: uppercase; letter-spacing: 1px; }
  .doc-title { text-align: right; font-size: 13px; font-weight: bold; color: #3269e8; }
  .doc-sub { text-align: right; font-size: 9px; color: #778399; }
  h2 { font-size: 12px; margin: 16px 0 6px; color: #162a46; }
  table.data { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
  table.data th, table.data td { border: 1px solid #dfe5ee; padding: 5px 7px; text-align: left; }
  table.data th { background: #f3f6fc; font-size: 9px; text-transform: uppercase; color: #58677c; }
  table.identity { width: 100%; border-collapse: collapse; margin: 8px 0 4px; }
  table.identity td { border: 1px solid #dfe5ee; padding: 5px 7px; }
  table.identity td.label { background: #f3f6fc; width: 120px; font-size: 9px; text-transform: uppercase; color: #58677c; }
  .muted { color: #778399; }
  .simple { background: #eef4ff; border-left: 4px solid #3269e8; padding: 8px 10px; margin: 10px 0 4px; }
  .glossary { background: #f7f9fc; border: 1px solid #e3e9f2; padding: 8px 10px; font-size: 9.5px; }
  .glossary b { color: #162a46; }
  .signature { width: 100%; margin-top: 20px; border-collapse: collapse; }
  .signature td { width: 50%; text-align: center; border: 0; padding-top: 28px; }
  .sign-line { border-top: 1px solid #9aa6b8; width: 170px; margin: 0 auto; padding-top: 3px; }
  .footer { margin-top: 14px; border-top: 1px solid #e3e9f2; padding-top: 6px; font-size: 9px; color: #98a4b5; }
  .footer a { color: #3269e8; text-decoration: none; }
  .badge { display: inline-block; background: #edf2ff; color: #315fd0; padding: 2px 6px; border-radius: 8px; font-size: 9px; }
</style>
</head>
<body>
  <div class="header"><table><tr>
    <td style="width:66px"><img class="logo" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/logo-sc.png'))) }}" alt="Logo Sekolah Cerdas"></td>
    <td><div class="school">Sekolah Cerdas</div><div class="subtitle">Sistem Informasi Akademik dan Kesiswaan</div></td>
    <td><div class="doc-title">RAPOR PESERTA DIDIK</div><div class="doc-sub">Dicetak {{ $generatedAt->locale('id')->translatedFormat('j F Y H:i') }}</div></td>
  </tr></table></div>

  <div class="simple">
    <b>Halo, {{ $student->full_name }}.</b> Ini rapor (laporan hasil belajar) kamu di kelas {{ $student->class_name ?? '-' }} tahun ajaran {{ $student->year_name ?? '-' }}.
    Isinya tiga hal: <b>kehadiran</b> (apakah kamu masuk sekolah), <b>nilai pelajaran</b>, dan <b>tugas</b> yang sudah kamu kirim.
    Kalau ada kata yang sulit, lihat kotak "Istilah" di bagian bawah.
  </div>

  <table class="identity">
    <tr><td class="label">Nama peserta didik</td><td><b>{{ $student->full_name }}</b></td><td class="label">NIS</td><td>{{ $student->identifier }}</td></tr>
    <tr><td class="label">Kelas</td><td>{{ $student->class_name ?? '-' }}</td><td class="label">Wali kelas</td><td>{{ $student->homeroom_teacher ?? '-' }}</td></tr>
    <tr><td class="label">Tahun ajaran</td><td>{{ $student->year_name ?? '-' }}</td><td class="label">Email</td><td>{{ $student->email ?? '-' }}</td></tr>
  </table>

  <h2>A. Kehadiran (apakah kamu masuk sekolah)</h2>
  <table class="data"><thead><tr><th>Keadaan</th><th>Jumlah hari tercatat</th><th>Artinya</th></tr></thead><tbody>
    @forelse ($attendance as $a)
      <tr><td>{{ ['present' => 'Hadir', 'late' => 'Terlambat', 'sick' => 'Sakit', 'permission' => 'Izin', 'absent' => 'Alpa'][$a->status] ?? $a->status }}</td><td><b>{{ $a->total }}</b></td>
      <td class="muted">{{ ['present' => 'Masuk sekolah seperti biasa.', 'late' => 'Masuk tetapi lewat jam.', 'sick' => 'Tidak masuk karena sakit.', 'permission' => 'Tidak masuk dengan izin.', 'absent' => 'Tidak masuk tanpa kabar.'][$a->status] ?? '-' }}</td></tr>
    @empty
      <tr><td colspan="3" class="muted">Belum ada catatan kehadiran.</td></tr>
    @endforelse
  </tbody></table>

  <h2>B. Nilai per mata pelajaran</h2>
  <p class="muted" style="margin:0 0 6px">Rata-rata adalah angka tengah dari semua nilai kamu di pelajaran itu. Angka 100 berarti sempurna.</p>
  <table class="data"><thead><tr><th>Mata pelajaran</th><th>Rata-rata (dari 100)</th><th>Berapa nilai dihitung</th></tr></thead><tbody>
    @forelse ($grades as $g)
      <tr><td>{{ $g->subject_name }}</td><td><b>{{ $g->average_score }}</b></td><td>{{ $g->total_items }}</td></tr>
    @empty
      <tr><td colspan="3" class="muted">Belum ada nilai.</td></tr>
    @endforelse
  </tbody></table>

  <h2>C. Tugas yang sudah dikirim</h2>
  <table class="data"><thead><tr><th>Tugas</th><th>Mata pelajaran</th><th>Dikirim</th><th>Nilai</th><th>Pesan guru</th></tr></thead><tbody>
    @forelse ($submissions as $s)
      <tr><td>{{ $s->title }}</td><td>{{ $s->subject_name }}</td><td>{{ formatDateTime($s->submitted_at) }}</td><td>{{ $s->score === null ? 'Belum dinilai' : $s->score.' / '.$s->max_score }}</td><td>{{ $s->feedback ?? '-' }}</td></tr>
    @empty
      <tr><td colspan="5" class="muted">Belum ada tugas yang dikirim.</td></tr>
    @endforelse
  </tbody></table>

  <h2>Istilah yang dipakai (kata sulit dijelaskan)</h2>
  <div class="glossary">
    <b>Rapor</b>: buku laporan hasil belajar. &nbsp;<b>NIS</b>: Nomor Induk Siswa, nomor unik milik kamu untuk masuk (login).<br>
    <b>Rata-rata (average)</b>: angka tengah dari beberapa nilai. &nbsp;<b>Persentase (percentage)</b>: nilai dibanding nilai maksimal, dihitung dari 100.<br>
    <b>PDF (Portable Document Format)</b>: file dokumen yang tampilannya tetap sama di semua alat. &nbsp;<b>Database</b>: tempat menyimpan data (di sini MySQL).<br>
    <b>Laravel</b>: alat kerja (framework) untuk membuat aplikasi web; bahasa dasarnya PHP. &nbsp;<b>Blade</b>: bahasa templat Laravel untuk menyusun halaman.
  </div>

  <table class="signature"><tr>
    <td>Wali kelas<div class="sign-line">{{ $student->homeroom_teacher ?? '................' }}</div></td>
    <td>Kepala sekolah<div class="sign-line">................</div></td>
  </tr></table>

  <div class="footer">
    Dokumen dibuat otomatis oleh Sekolah Cerdas (Laravel). <span class="badge">PDF resmi</span><br>
    Buka portal: <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </div>
</body>
</html>
