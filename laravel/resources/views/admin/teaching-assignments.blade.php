@extends('layouts.app')
@section('title', 'Penugasan Guru')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PEMBAGIAN TUGAS</div><h1>Penugasan Guru</h1><p>Hubungkan guru, kelas, dan mata pelajaran untuk mengatur akses pengajaran.</p></div></div>
<div class="panel"><h2>Buat penugasan</h2><form method="post" action="/admin/teaching-assignments" class="form-grid">@csrf
<label>Guru<select name="teacher_id" required><option value="">Pilih guru</option>@foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->identifier }} &middot; {{ $t->full_name }}</option>@endforeach</select></label>
<label>Kelas<select name="class_id" required><option value="">Pilih kelas</option>@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
<label>Mata pelajaran<select name="subject_id" required><option value="">Pilih mata pelajaran</option>@foreach ($subjects as $s)<option value="{{ $s->id }}">{{ $s->code }} &middot; {{ $s->name }}</option>@endforeach</select></label>
<div class="form-actions align-end"><button class="btn btn-primary">Simpan Penugasan</button></div></form></div>
<div class="panel"><h2>Daftar penugasan aktif</h2><div class="table-wrap"><table><thead><tr><th>Guru</th><th>Jenjang</th><th>Kelas</th><th>Mata pelajaran</th></tr></thead><tbody>
@forelse ($assignments as $a)
  <tr><td><b>{{ $a->teacher_name }}</b></td><td><span class="pill pill-blue">{{ $a->level_code }}</span></td><td>{{ $a->class_name }}</td><td>{{ $a->subject_name }}</td></tr>
@empty
  <tr><td colspan="4" class="empty-cell">Belum ada penugasan.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
