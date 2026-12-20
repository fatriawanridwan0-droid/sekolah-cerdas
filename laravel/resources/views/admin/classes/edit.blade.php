@extends('layouts.app')
@section('title', 'Edit Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">STRUKTUR AKADEMIK</div><h1>Edit Kelas</h1><p>{{ $schoolClass->level_code }} &middot; {{ $schoolClass->year_name }}. Nama kelas mengikuti nomor tingkat dan rombel.</p></div></div>
<div class="panel"><form method="post" action="/admin/classes/{{ $schoolClass->id }}/edit" class="form-grid">@csrf
<label>Nomor tingkat<input value="{{ $schoolClass->grade_number }}" disabled></label>
<label>Rombel / bagian<input name="section" maxlength="12" required value="{{ $schoolClass->section }}"></label>
<label>Wali kelas<select name="homeroom_teacher_id"><option value="">Belum ditentukan</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected((int) $schoolClass->homeroom_teacher_id === (int) $t->id)>{{ $t->full_name }}</option>@endforeach</select></label>
<div class="form-actions"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-ghost" href="/admin/classes">Batal</a></div></form></div>
@endsection
