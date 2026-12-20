@extends('layouts.app')
@section('title', 'Aktivasi akun siswa')
@section('content')
<section class="auth-wrap"><div class="auth-card auth-card-wide">
  <div class="eyebrow">AKTIVASI AKUN SISWA</div><h1>Buat akun siswa</h1><p class="muted">Gunakan identitas yang sudah didaftarkan admin sekolah. Data harus sama persis dengan daftar induk.</p>
  <form method="post" action="/register" class="form-grid">@csrf
    <label>Nomor induk siswa<input name="identifier" required placeholder="NIS / NISN" value="{{ old('identifier') }}"></label>
    <label>Nama lengkap<input name="full_name" required placeholder="Sesuai data sekolah" value="{{ old('full_name') }}"></label>
    <label>Kelas<select name="class_id" required><option value="">Pilih kelas</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) old('class_id') === (int) $c->id)>{{ $c->level_code }} &middot; {{ $c->name }} &middot; {{ $c->year_name }}</option>@endforeach</select></label>
    <label>Email terdaftar<input type="email" name="email" required placeholder="Email yang dicatat sekolah" value="{{ old('email') }}"></label>
    <label>Password baru<input type="password" name="password" minlength="10" required></label>
    <label>Ulangi password<input type="password" name="password_confirm" minlength="10" required></label>
    <div class="form-actions"><button class="btn btn-primary">Buat Akun</button><a class="btn btn-light" href="/login">Kembali</a></div>
  </form>
</div></section>
@endsection
