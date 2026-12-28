@extends('layouts.app')
@section('title', 'Detail Persetujuan Absensi')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PERSETUJUAN PER SISWA</div>
    <h1>Detail Absensi</h1>
    <p>{{ $session->level_code }} · {{ $session->class_name }} · {{ $session->subject_name }} · {{ $session->attendance_date }} · diajukan oleh {{ $session->submitter_name ?? '-' }}</p>
  </div>
  <div class="form-actions">
    <a class="btn btn-light" href="/teacher/attendance-approvals">Kembali</a>
    <a class="btn btn-light" href="/teacher/attendance-approvals/{{ $session->id }}/print" target="_blank" rel="noopener">Cetak</a>
    <a class="btn btn-primary" href="/teacher/attendance-approvals/{{ $session->id }}/pdf">Unduh PDF</a>
    <a class="btn btn-light" href="/teacher/attendance-approvals/{{ $session->id }}/export">Unduh Excel</a>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Daftar Siswa</h2><p>Status sesi: <span class="pill pill-blue">{{ $session->confirmation_status }}</span>. Anda bisa setujui/tolak per siswa.</p></div>
    <span class="small muted">TTD: {{ $signatureReady ? 'tersimpan' : 'belum diatur' }}</span>
  </div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Siswa</th><th>Status Hadir</th><th>Jam</th><th>Catatan</th><th>Status ACC</th><th>Aksi</th></tr></thead><tbody>
    @foreach($records as $r)
      <tr>
        <td><b>{{ $r->full_name }}</b><div class="table-sub mono">{{ $r->identifier }}</div></td>
        <td>{{ $r->status }}</td>
        <td class="mono">{{ $r->checked_in_at ? substr($r->checked_in_at,11,5) : '-' }}</td>
        <td>{{ $r->note ?: '-' }}</td>
        <td><span class="pill {{ $r->approval_status==='confirmed' ? 'pill-green' : ($r->approval_status==='rejected' ? '' : 'pill-blue') }}">{{ $r->approval_status ?? 'pending' }}</span></td>
        <td>
          <div class="table-actions">
            <form method="post" action="/teacher/attendance-approvals/{{ $session->id }}/records/{{ $r->id }}/approve">@csrf<button class="btn btn-primary btn-xs" type="submit">Setujui</button></form>
            <form method="post" action="/teacher/attendance-approvals/{{ $session->id }}/records/{{ $r->id }}/reject">@csrf<button class="btn btn-danger btn-xs" type="submit">Tolak</button></form>
          </div>
        </td>
      </tr>
    @endforeach
  </tbody></table></div>
</div>

@include('teacher._signature-panel')
@endsection
