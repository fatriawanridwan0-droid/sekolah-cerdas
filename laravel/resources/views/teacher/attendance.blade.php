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
<div class="panel"><form method="post" action="/teacher/attendance/{{ $schoolClass->id }}" class="form-stack">@csrf
<input type="hidden" name="subject_id" value="{{ $subjectId }}"><input type="hidden" name="attendance_date" value="{{ $date }}">
<div class="toolbar-form"><label>Jam pelajaran mulai<input type="time" name="starts_at"></label><label class="grow">Catatan kelas<input name="notes" placeholder="Opsional"></label></div>
<div class="table-wrap"><table class="attendance-table"><thead><tr><th>No</th><th>Nomor induk</th><th>Nama siswa</th><th>Status</th><th>Jam masuk</th><th>Catatan</th></tr></thead><tbody>
@foreach ($students as $i => $s)
  @php($rec = $existing->get($s->id))
  <tr><td>{{ $i + 1 }}</td><td class="mono">{{ $s->identifier }}</td><td><b>{{ $s->full_name }}</b></td>
  <td><select name="status[id_{{ $s->id }}]" class="status-select">
    @foreach (['present' => 'Hadir', 'late' => 'Terlambat', 'sick' => 'Sakit', 'permission' => 'Izin', 'absent' => 'Alpa'] as $val => $label)
      <option value="{{ $val }}" @selected($rec && $rec->status === $val)>{{ $label }}</option>
    @endforeach
  </select></td>
  <td><input type="time" name="checked_in_at[id_{{ $s->id }}]" value="{{ $rec && $rec->checked_in_at ? substr($rec->checked_in_at, 11, 5) : '' }}"></td>
  <td><input name="note[id_{{ $s->id }}]" value="{{ $rec->note ?? '' }}" placeholder="Catatan"></td></tr>
@endforeach
@if (! count($students))<tr><td colspan="6" class="empty-cell">Belum ada siswa pada kelas ini.</td></tr>@endif
</tbody></table></div>
<div class="form-actions"><button class="btn btn-primary" {{ count($students) ? '' : 'disabled' }}>Simpan Absensi</button><span class="muted small">Periksa kembali tanggal dan status sebelum menyimpan.</span></div>
</form></div>
@endsection
