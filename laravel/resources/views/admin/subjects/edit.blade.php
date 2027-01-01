@extends('layouts.app')
@section('title', 'Edit Mata Pelajaran')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KURIKULUM</div><h1>Edit Mata Pelajaran</h1><p>Perbarui kode, nama, jenjang, atau status aktif mata pelajaran.</p></div></div>
<div class="panel"><form method="post" action="/admin/subjects/{{ $subject->id }}/edit" class="form-grid">@csrf
<label>Kode<input name="code" maxlength="30" required value="{{ $subject->code }}"></label>
<label>Nama mata pelajaran<input name="name" maxlength="100" required value="{{ $subject->name }}"></label>
<label>Jenjang<select name="level_id"><option value="">Semua jenjang</option>@foreach ($levels as $l)<option value="{{ $l->id }}" @selected((int) $subject->level_id === (int) $l->id)>{{ $l->code }}</option>@endforeach</select></label>
<label>Jurusan<select name="jurusan"><option value="">Tidak ada / Semua jurusan</option>@foreach(['IPA','IPS','Akuntansi','Pemasaran','TKJ','Otodidak','Bahasa','Matematika','Seni','Kesenian'] as $major)<option value="{{ $major }}" @selected(($subject->jurusan ?? '') === $major)>{{ $major }}</option>@endforeach</select></label>
<label class="check-label"><input type="checkbox" name="is_active" value="1" @checked($subject->is_active)> Aktif (tampil di pilihan penugasan)</label>
<div class="form-actions"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-ghost" href="/admin/subjects">Batal</a></div></form></div>
@endsection
