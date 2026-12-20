@extends('layouts.app')
@section('title', 'Edit Pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRASI AKUN</div><h1>Edit Pengguna</h1><p>Perbarui identitas akun. Nomor induk dan role tidak dapat diubah dari halaman ini.</p></div></div>
<div class="panel"><form method="post" action="/admin/users/{{ $user->id }}/edit" class="form-grid">@csrf
<label>Nomor induk / NIP<input value="{{ $user->identifier }}" disabled></label>
<label>Role<input value="{{ $user->role }}" disabled></label>
<label>Nama lengkap<input name="full_name" maxlength="150" required value="{{ $user->full_name }}"></label>
<label>Email<input type="email" name="email" maxlength="190" value="{{ $user->email }}" placeholder="opsional"></label>
@if ($user->role === 'student')
  <label>Kelas<select name="class_id"><option value="">Belum ditentukan</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) $user->class_id === (int) $c->id)>{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
@else
  <label>Kelas<input value="-" disabled></label>
@endif
<div class="form-actions"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-ghost" href="/admin/users">Batal</a></div></form>
<p class="small muted">Mengubah kelas siswa akan mengakhiri sesi login lamanya agar data kelas langsung berlaku.</p></div>
@endsection
