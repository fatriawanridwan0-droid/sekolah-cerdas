<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Jadwal Piket {{ $class->name }}</title>
<style>
  * { box-sizing: border-box; }
  body { font-family: "Segoe UI", Arial, Helvetica, sans-serif; font-size: 13px; color: #111827; margin: 0; padding: 24px; background: #fff; }
  h1 { font-size: 17px; margin: 0 0 4px; }
  h2 { font-size: 14px; margin: 22px 0 8px; }
  .meta { color: #475569; font-size: 12.5px; margin-bottom: 14px; }
  .meta b { color: #111827; }
  .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #EFF6FF; color: #1D4ED8; }
  table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
  table.data th, table.data td { border: 1px solid #94A3B8; padding: 7px 9px; text-align: left; vertical-align: top; }
  table.data th { background: #F1F5F9; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; }
  table.data td.num { text-align: center; width: 42px; }
  table.data td.status { text-align: center; width: 110px; text-transform: capitalize; }
  .status-present { color: #047857; font-weight: 700; }
  .status-absent { color: #B91C1C; font-weight: 700; }
  .status-late { color: #B45309; font-weight: 700; }
  .legend { font-size: 11.5px; color: #475569; margin-top: 6px; }
  .sign-table { width: 100%; border-collapse: collapse; margin-top: 34px; }
  .sign-table td { border: 0; padding: 0; vertical-align: top; }
  .sign-table td.right { text-align: right; width: 46%; }
  .sign-block { text-align: center; }
  .sign-city-date { margin-bottom: 6px; }
  .sign-img { height: 74px; margin: 10px auto 4px; display: block; }
  .sign-img-none { height: 74px; line-height: 74px; color: #94A3B8; font-size: 11.5px; font-style: italic; }
  .sign-name { font-weight: 700; text-decoration: underline; }
  .sign-nip { margin-top: 2px; }
  .toolbar { margin-bottom: 16px; }
  .toolbar a, .toolbar button { display: inline-block; margin-right: 8px; padding: 8px 15px; font-size: 13px; border: 1px solid #CBD5E1; background: #fff; color: #111827; border-radius: 8px; text-decoration: none; cursor: pointer; }
  .toolbar .primary { background: #4F46E5; border-color: #4F46E5; color: #fff; }
  .footnote { margin-top: 26px; font-size: 11px; color: #64748B; border-top: 1px solid #E2E8F0; padding-top: 8px; }
  @media print {
    .toolbar { display: none !important; }
    body { padding: 0; }
    .sign-table { page-break-inside: avoid; }
  }
</style>
</head>
<body>

@if(! $forPdf)
<div class="toolbar">
  <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
  <a class="primary" href="/student/duty-schedule">Kembali</a>
</div>
@endif

<h1>Laporan Jadwal Piket</h1>
<div class="meta">
  <b>Kelas:</b> {{ $class->name }}<br>
  @if($activeSchedule)
  <b>Diterbitkan:</b> {{ $activeSchedule['schedule']->created_at }}<br>
  @endif
</div>

<h2>Daftar Jadwal</h2>
@if($activeSchedule)
<table class="data">
  <thead>
    <tr>
      <th class="num">No</th>
      <th>Hari</th>
      <th>Siswa piket</th>
      <th class="num">Jumlah</th>
    </tr>
  </thead>
  <tbody>
    @foreach($weekdayList as $day => $dayName)
      @php $dayStudents = $activeSchedule['days']->get($day, collect()); @endphp
      <tr>
        <td class="num">{{ $loop->index }}</td>
        <td>{{ $dayName }}</td>
        <td>
          {{ $dayStudents->map(fn ($s) => $s->full_name . ' (' . $s->identifier . ')')->implode(', ') ?: '-' }}
        </td>
        <td class="num">{{ $dayStudents->count() }}</td>
      </tr>
    @endforeach
  </tbody>
</table>
@else
<p>Belum ada jadwal piket yang diterbitkan untuk kelas ini.</p>
@endif

{{-- ================= BLOK TANDA TANGAN ================= --}}
<table class="sign-table">
  <tr>
    <td></td>
    <td class="right">
      <div class="sign-block">
        <div class="sign-city-date">{{ $city }}, {{ $dateLabel }}</div>
        @if($signature)
          <img class="sign-img" src="{{ $signature }}" alt="TTD">
        @elseif(isset($signatureExcel) && $signatureExcel)
          <img class="sign-img" src="{{ $signatureExcel }}" alt="TTD">
        @else
          <div class="sign-img-none">[ Tanda tangan belum diatur ]</div>
        @endif
        <div class="sign-name">{{ $wali->full_name ?? '-' }}</div>
        <div class="sign-nip">NIP : {{ $nipLabel }}</div>
      </div>
    </td>
  </tr>
</table>

<div class="footnote">
  Dokumen jadwal piket ini ditandatangani secara elektronik oleh wali kelas.
  @if(!$signature && (!isset($signatureExcel) || !$signatureExcel)) Tanda tangan belum diatur pada akun {{ $wali->full_name ?? '-' }} sehingga kolom tanda tangan dikosongkan. @endif
</div>

</body>
</html>
