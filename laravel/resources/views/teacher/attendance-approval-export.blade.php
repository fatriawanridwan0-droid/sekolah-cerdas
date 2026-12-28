<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View></w:WordDocument></xml><![endif]-->
<title>Absensi {{ $session->class_name }} {{ $session->attendance_date }}</title>
<style>
  body { font-family: Calibri, Arial, sans-serif; font-size: 12px; color: #111827; }
  h1 { font-size: 16px; margin: 0 0 6px; }
  table.meta { border-collapse: collapse; margin-bottom: 14px; }
  table.meta td { padding: 2px 8px 2px 0; vertical-align: top; }
  table.meta td.label { font-weight: bold; width: 150px; }
  table.data { border-collapse: collapse; width: 100%; }
  table.data th, table.data td { border: 1px solid #475569; padding: 5px 7px; text-align: left; }
  table.data th { background: #E2E8F0; font-weight: bold; }
  table.data td.num, table.data td.st { text-align: center; }
  .sign-table { border-collapse: collapse; width: 100%; margin-top: 28px; }
  .sign-table td { border: 0; vertical-align: top; }
  .sign-block { text-align: center; }
  .sign-img { height: 70px; }
  .sign-name { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>

<h1>LAPORAN ABSENSI KELAS</h1>
<table class="meta">
  <tr><td class="label">Kelas</td><td>: {{ $session->level_code }} &middot; {{ $session->class_name }}</td></tr>
  <tr><td class="label">Mata Pelajaran</td><td>: {{ $session->subject_name }}</td></tr>
  <tr><td class="label">Tanggal</td><td>: {{ $session->attendance_date }}</td></tr>
  <tr><td class="label">Diajukan oleh</td><td>: {{ $session->submitter_name ?? '-' }}</td></tr>
  <tr><td class="label">Status persetujuan</td><td>: {{ $session->confirmation_status }}</td></tr>
  <tr><td class="label">Disetujui pada</td><td>: {{ $session->confirmed_at ?? '-' }}</td></tr>
</table>

<table class="data">
  <thead>
    <tr>
      <th class="num">No</th>
      <th>Nama Siswa</th>
      <th>NIS</th>
      <th>Status</th>
      <th>Jam Masuk</th>
      <th>Catatan</th>
      <th>Status ACC</th>
    </tr>
  </thead>
  <tbody>
    @forelse($records as $i => $r)
      <tr>
        <td class="num">{{ $i + 1 }}</td>
        <td>{{ $r->full_name }}</td>
        <td>{{ $r->identifier }}</td>
        <td class="st">{{ $r->status }}</td>
        <td class="st">{{ $r->checked_in_at ? substr($r->checked_in_at, 11, 5) : '-' }}</td>
        <td>{{ $r->note ?: '-' }}</td>
        <td class="st">{{ $r->approval_status ?? 'pending' }}</td>
      </tr>
    @empty
      <tr><td colspan="7" style="text-align:center;">Tidak ada data siswa pada sesi ini.</td></tr>
    @endforelse
  </tbody>
</table>

<table class="sign-table">
  <tr>
    <td style="width:54%;"></td>
    <td>
      <div class="sign-block">
        <div>{{ $city }}, {{ $dateLabel }}</div>
        @if($signatureExcel)
          <img class="sign-img" src="{{ $signatureExcel }}" alt="TTD">
        @else
          <div style="height:70px;line-height:70px;color:#94A3B8;">[ Tanda tangan belum diatur ]</div>
        @endif
        <div class="sign-name">{{ $approver->full_name ?? '-' }}</div>
        <div>NIP : {{ $nipLabel }}</div>
      </div>
    </td>
  </tr>
</table>

</body>
</html>
