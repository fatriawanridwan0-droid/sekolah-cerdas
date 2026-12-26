@extends('layouts.app')
@section('title', 'Absensi Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PRESENSI PEMBELAJARAN</div><h1>Absensi {{ $schoolClass->level_code }} &middot; {{ $schoolClass->name }}</h1><p>Catat status kehadiran dan waktu kedatangan setiap siswa.</p></div><a class="btn btn-light" href="/teacher">Dashboard</a></div>
<div class="panel"><form method="get" action="/teacher/attendance/{{ $schoolClass->id }}" class="toolbar-form"><input type="hidden" name="subject_id" value="{{ $subjectId }}"><label>Tanggal absensi<input type="date" name="date" value="{{ $date }}"></label><button class="btn btn-light">Tampilkan</button></form>
@if ($sessionExists)
<form method="post" action="/teacher/attendance/{{ $schoolClass->id }}/delete" class="inline-actions" onsubmit="return confirm('Hapus absensi tanggal ini beserta seluruh catatannya?')">@csrf
<input type="hidden" name="subject_id" value="{{ $subjectId }}"><input type="hidden" name="attendance_date" value="{{ $date }}">
<button class="btn btn-ghost btn-sm">Hapus absensi tanggal ini</button></form>
@endif</div>
<div class="panel"><form method="post" action="/teacher/attendance/{{ $schoolClass->id }}" class="form-stack" id="attendanceForm">@csrf
<input type="hidden" name="subject_id" value="{{ $subjectId }}"><input type="hidden" name="attendance_date" value="{{ $date }}">
<div class="toolbar-form">
  <label>Jam pelajaran mulai<input type="time" name="starts_at"></label>
  <label class="grow">Catatan kelas<input name="notes" placeholder="Opsional"></label>
  <div class="form-actions" style="align-self:flex-end;">
    <button type="button" class="btn btn-light btn-sm" id="btnMarkAllPresent">Set Semua Hadir (jam server)</button>
  </div>
</div>
<div class="table-wrap"><table class="attendance-table"><thead><tr><th>No</th><th>Nomor induk</th><th>Nama siswa</th><th>Status</th><th>Jam masuk</th><th>Catatan</th><th>Konfirmasi</th></tr></thead><tbody>
@foreach ($students as $i => $s)
  @php($rec = $existing->get($s->id))
  @php($status = $rec->status ?? 'present')
  @php($timeVal = $rec && $rec->checked_in_at ? substr($rec->checked_in_at, 11, 5) : (($status === 'present' || $status === 'late') ? now()->format('H:i') : ''))
  <tr>
    <td>{{ $i + 1 }}</td>
    <td class="mono">{{ $s->identifier }}</td>
    <td><b>{{ $s->full_name }}</b></td>
    <td>
      <select name="status[id_{{ $s->id }}]" class="status-select attendance-status" data-student="{{ $s->id }}">
        @foreach (['present' => 'Hadir', 'late' => 'Terlambat', 'sick' => 'Sakit', 'permission' => 'Izin', 'absent' => 'Tidak Hadir'] as $val => $label)
          <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
        @endforeach
      </select>
    </td>
    <td><input type="time" name="checked_in_at[id_{{ $s->id }}]" class="attendance-time" data-student="{{ $s->id }}" value="{{ $timeVal }}"></td>
    <td><input name="note[id_{{ $s->id }}]" value="{{ $rec->note ?? '' }}" placeholder="Catatan"></td>
    <td><label class="check-label" style="font-size:12px;"><input type="checkbox" class="row-confirm"> OK</label></td>
  </tr>
@endforeach
@if (! count($students))<tr><td colspan="7" class="empty-cell">Belum ada siswa pada kelas ini.</td></tr>@endif
</tbody></table></div>
<div class="form-actions">
  <button class="btn btn-primary" {{ count($students) ? '' : 'disabled' }}>Simpan Absensi</button>
  <button type="button" class="btn btn-light" id="btnConfirmAll">Konfirmasi Semua</button>
  <span class="muted small">Waktu default hadir memakai waktu server. Guru tetap bisa edit manual sebelum simpan.</span>
</div>
</form></div>

@push('scripts')
<script>
(function(){
  var serverTime = @json(now()->format('H:i'));
  function setRowTimeByStatus(studentId){
    var status = document.querySelector('.attendance-status[data-student="'+studentId+'"]');
    var time = document.querySelector('.attendance-time[data-student="'+studentId+'"]');
    if(!status || !time) return;
    if((status.value === 'present' || status.value === 'late') && !time.value){ time.value = serverTime; }
    if(status.value === 'absent' || status.value === 'sick' || status.value === 'permission'){ /* boleh kosong */ }
  }
  document.querySelectorAll('.attendance-status').forEach(function(sel){
    sel.addEventListener('change', function(){
      var id = sel.getAttribute('data-student');
      var time = document.querySelector('.attendance-time[data-student="'+id+'"]');
      if((sel.value === 'present' || sel.value === 'late') && time && !time.value){ time.value = serverTime; }
      if((sel.value === 'absent' || sel.value === 'sick' || sel.value === 'permission') && time){ time.value = ''; }
    });
  });
  var markAll = document.getElementById('btnMarkAllPresent');
  if(markAll){
    markAll.addEventListener('click', function(){
      document.querySelectorAll('.attendance-status').forEach(function(sel){
        sel.value = 'present';
        var id = sel.getAttribute('data-student');
        var time = document.querySelector('.attendance-time[data-student="'+id+'"]');
        if(time) time.value = serverTime;
      });
    });
  }
  var confirmAll = document.getElementById('btnConfirmAll');
  if(confirmAll){
    confirmAll.addEventListener('click', function(){
      var boxes = document.querySelectorAll('.row-confirm');
      var allChecked = Array.prototype.every.call(boxes, function(b){ return b.checked; });
      boxes.forEach(function(b){ b.checked = !allChecked; });
    });
  }
})();
</script>
@endpush
@endsection
