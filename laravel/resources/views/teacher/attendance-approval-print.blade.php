<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Absensi {{ $session->class_name }} {{ $session->attendance_date }}</title>
<style>
  * { box-sizing: border-box; }
  body { font-family: "Segoe UI", Arial, Helvetica, sans-serif; font-size: 13px; color: #111827; margin: 0; padding: 24px; background: #fff; }
  h1 { font-size: 17px; margin: 0 0 4px; }
  h2 { font-size: 14px; margin: 22px 0 8px; }
  .meta { color: #475569; font-size: 12.5px; margin-bottom: 14px; }
  .meta b { color: #111827; }
  .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #EFF6FF; color: #1D4ED8; }
  .badge.confirmed { background: #ECFDF5; color: #047857; }
  .badge.rejected { background: #FEF2F2; color: #B91C1C; }
  table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
  table.data th, table.data td { border: 1px solid #94A3B8; padding: 7px 9px; text-align: left; vertical-align: top; }
  table.data th { background: #F1F5F9; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; }
  table.data td.num { text-align: center; width: 42px; }
  table.data td.status { text-align: center; width: 110px; text-transform: capitalize; }
  .status-present { color: #047857; font-weight: 700; }
  .status-absent { color: #B91C1C; font-weight: 700; }
  .status-late { color: #B45309; font-weight: 700; }
  .legend { font-size: 11.5px; color: #475569; margin-top: 6px; }
  /* Blok TTD */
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
  <a class="primary" href="/teacher/attendance-approvals/{{ $session->id }}/pdf">Unduh PDF</a>
  <a href="/teacher/attendance-approvals/{{ $session->id }}/export">Unduh Excel</a>
  <a href="/teacher/attendance-approvals/{{ $session->id }}">Kembali ke Detail</a>
</div>
@endif

<h1>Laporan Absensi Kelas</h1>
<div class="meta">
  <b>Kelas:</b> {{ $session->level_code }} &middot; {{ $session->class_name }}<br>
  <b>Mata Pelajaran:</b> {{ $session->subject_name }}<br>
  <b>Tanggal:</b> {{ $session->attendance_date }}<br>
  <b>Diajukan oleh:</b> {{ $session->submitter_name ?? '-' }}<br>
  <b>Status persetujuan:</b>
  <span class="badge {{ $session->confirmation_status === 'confirmed' ? 'confirmed' : ($session->confirmation_status === 'rejected' ? 'rejected' : '') }}">{{ $session->confirmation_status }}</span>
  @if($session->confirmed_at)<br><b>Disetujui:</b> {{ $session->confirmed_at }} @endif
</div>

<h2>Daftar Siswa</h2>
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
        <td class="status {{ $r->status === 'present' ? 'status-present' : ($r->status === 'absent' ? 'status-absent' : 'status-late') }}">{{ $r->status }}</td>
        <td>{{ $r->checked_in_at ? substr($r->checked_in_at, 11, 5) : '-' }}</td>
        <td>{{ $r->note ?: '-' }}</td>
        <td class="status">{{ $r->approval_status ?? 'pending' }}</td>
      </tr>
    @empty
      <tr><td colspan="7" style="text-align:center;">Tidak ada data siswa pada sesi ini.</td></tr>
    @endforelse
  </tbody>
</table>
<div class="legend">Keterangan status: <b>present</b> = hadir, <b>late</b> = terlambat, <b>absent</b> = tidak hadir, <b>excused</b> = izin, <b>sick</b> = sakit.</div>

{{-- ================= BLOK TANDA TANGAN ================= --}}
<table class="sign-table">
  <tr>
    <td></td>
    <td class="right">
      <div class="sign-block">
        <div class="sign-city-date">{{ $city }}, {{ $dateLabel }}</div>
        @if($signature)
          <img class="sign-img" src="{{ $signature }}" alt="Tanda tangan">
        @else
          <div class="sign-img-none">[ Tanda tangan belum diatur ]</div>
        @endif
        <div class="sign-name">{{ $approver->full_name ?? '-' }}</div>
        <div class="sign-nip">NIP : {{ $nipLabel }}</div>
      </div>
    </td>
  </tr>
</table>

<div class="footnote">
  Dokumen absensi ini ditandatangani secara elektronik oleh guru yang menyetujui.
  @if(! $signature) Tanda tangan belum diatur pada akun {{ $approver->full_name ?? '-' }} sehingga kolom tanda tangan dikosongkan. @endif
</div>

</body>
</html>
