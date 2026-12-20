@extends('layouts.app')
@section('title', 'Jadwal Pelajaran')
@section('content')
<div class="page-heading"><div><div class="eyebrow">OPERASIONAL BELAJAR</div><h1>Jadwal Pelajaran</h1><p>Sistem menolak jadwal yang bentrok pada kelas atau guru yang sama.</p></div></div>
<div class="panel"><h2>Tambah jadwal</h2><form method="post" action="/admin/timetable" class="form-grid">@csrf
<label>Penugasan guru / kelas / mapel<select name="teaching_assignment_id" required><option value="">Pilih penugasan</option>@foreach ($options as $o)<option value="{{ $o->id }}">{{ $o->level_code }} &middot; {{ $o->class_name }} &middot; {{ $o->subject_name }} &mdash; {{ $o->teacher_name }}</option>@endforeach</select></label>
<label>Hari<select name="day_of_week"><option value="1">Senin</option><option value="2">Selasa</option><option value="3">Rabu</option><option value="4">Kamis</option><option value="5">Jumat</option><option value="6">Sabtu</option><option value="7">Minggu</option></select></label>
<label>Jam mulai<input type="time" name="starts_at" required></label><label>Jam selesai<input type="time" name="ends_at" required></label>
<label>Ruang kelas<input name="room" maxlength="60" placeholder="Contoh: Ruang 5A"></label>
<div class="form-actions align-end"><button class="btn btn-primary">Simpan Jadwal</button></div></form></div>
<div class="panel"><h2>Jadwal berjalan</h2><div class="table-wrap"><table><thead><tr><th>Hari</th><th>Waktu</th><th>Jenjang / kelas</th><th>Mata pelajaran</th><th>Guru</th><th>Ruang</th></tr></thead><tbody>
@php($days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'])
@forelse ($schedule as $s)
  <tr><td><b>{{ $days[$s->day_of_week] ?? $s->day_of_week }}</b></td><td>{{ substr($s->starts_at, 0, 5) }}&ndash;{{ substr($s->ends_at, 0, 5) }}</td><td><span class="pill pill-blue">{{ $s->level_code }}</span> {{ $s->class_name }}</td><td>{{ $s->subject_name }}</td><td>{{ $s->teacher_name }}</td><td>{{ $s->room ?? '-' }}</td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada jadwal.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
