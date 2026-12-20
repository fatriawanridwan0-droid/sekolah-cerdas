@extends('layouts.app')
@section('title', 'Lupa password')
@section('content')
<section class="auth-wrap"><div class="auth-card">
  <div class="eyebrow">PEMULIHAN AKUN</div><h1>Reset password</h1><p class="muted">Masukkan nomor induk, nama lengkap, email terdaftar, dan kelas jika Anda siswa. Tautan reset dikirim ke email terdaftar.</p>
  <form method="post" action="/forgot-password" class="form-stack">@csrf
    <label>Nomor induk (NIP / NIS)<input name="identifier" required></label>
    <label>Nama lengkap<input name="full_name" required></label>
    <label>Email terdaftar<input type="email" name="email" required></label>
    <label>Kelas (khusus siswa)<select name="class_id"><option value="">Pilih jika siswa</option>@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
    <button class="btn btn-primary btn-block">Kirim Tautan Reset</button>
  </form><div class="auth-links"><a href="/login">Kembali ke login</a></div>
</div></section>
@endsection
