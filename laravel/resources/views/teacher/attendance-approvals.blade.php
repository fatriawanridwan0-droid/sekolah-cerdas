@extends('layouts.app')
@section('title', 'Persetujuan Absensi')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">WALI KELAS / GURU</div>
    <h1>Persetujuan Absensi</h1>
    <p>Absensi yang diajukan ketua kelas berstatus pending. Setujui agar masuk laporan, atau tolak untuk perbaikan.</p>
  </div>
</div>

@include('teacher._signature-panel')

<div class="panel">
  <div class="panel-head"><div><h2>Pengajuan Pending</h2><p>{{ $sessions->count() }} pengajuan menunggu.</p></div></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Kelas</th><th>Mapel</th><th>Diajukan oleh</th><th>Status</th><th>Cetak / Ekspor</th><th>Aksi</th></tr></thead><tbody>
    @forelse($sessions as $s)
      <tr>
        <td class="mono">{{ $s->attendance_date }}</td>
        <td>{{ $s->level_code }} · {{ $s->class_name }}</td>
        <td>{{ $s->subject_name }}</td>
        <td>{{ $s->submitter_name ?? '-' }}</td>
        <td><span class="pill pill-blue">{{ $s->confirmation_status }}</span></td>
        <td>
          <div class="table-actions">
            <a class="btn btn-light btn-xs" href="/teacher/attendance-approvals/{{ $s->id }}/print" target="_blank" rel="noopener">Cetak</a>
            <a class="btn btn-light btn-xs" href="/teacher/attendance-approvals/{{ $s->id }}/pdf">PDF</a>
            <a class="btn btn-light btn-xs" href="/teacher/attendance-approvals/{{ $s->id }}/export">Excel</a>
          </div>
        </td>
        <td>
          <div class="table-actions">
            <a class="btn btn-light btn-xs" href="/teacher/attendance-approvals/{{ $s->id }}">Detail / Per Siswa</a>
            <form method="post" action="/teacher/attendance-approvals/{{ $s->id }}/approve">@csrf<button class="btn btn-primary btn-xs" type="submit">Setujui Semua</button></form>
            <form method="post" action="/teacher/attendance-approvals/{{ $s->id }}/reject">@csrf<button class="btn btn-danger btn-xs" type="submit">Tolak Semua</button></form>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty-cell">Tidak ada pengajuan pending.</td></tr>
    @endforelse
  </tbody></table></div>
</div>

<p class="small muted">Cetak/Ekspor memakai TTD yang tersimpan pada panel di atas. Jika TTD belum diatur, kolom tanda tangan pada dokumen dikosongkan.</p>
@endsection
