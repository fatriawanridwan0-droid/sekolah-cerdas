@extends('layouts.app')
@section('title', 'Edit Profesi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PENGATURAN AKUN</div><h1>Edit Profesi</h1><p>Kode profesi tidak dapat diubah. Nonaktifkan profesi yang tidak dipakai lagi; riwayat pengguna tetap tersimpan.</p></div></div>
<div class="panel"><form method="post" action="/admin/professions/{{ $profession->id }}/edit" class="form-grid">@csrf
<label>Kode<input value="{{ $profession->code }}" disabled></label>
<label>Nama profesi<input name="name" required minlength="2" maxlength="100" value="{{ $profession->name }}"></label>
<label>Keterangan<input name="description" maxlength="255" value="{{ $profession->description }}"></label>
<label>Status<select name="is_active"><option value="1" @selected($profession->is_active)>Aktif</option><option value="0" @selected(! $profession->is_active)>Nonaktif</option></select></label>
<div class="form-actions"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-ghost" href="/admin/professions">Batal</a></div></form></div>
@endsection
