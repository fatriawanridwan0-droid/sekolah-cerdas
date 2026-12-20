@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<section class="auth-wrap"><div class="auth-card">
  <div class="auth-icon">SC</div><div class="eyebrow">PORTAL SEKOLAH</div><h1>Selamat datang kembali</h1><p class="muted">Masuk untuk mengakses layanan akademik sekolah.</p>
  <form method="post" action="/login" class="form-stack">
    @csrf
    <label>Nomor induk (NIP / NIS / NISN)<input name="identifier" autocomplete="username" required placeholder="Masukkan nomor induk" value="{{ old('identifier') }}"></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required placeholder="Masukkan password"></label>
    <button class="btn btn-primary btn-block">Masuk ke Portal</button>
  </form>
  <div class="auth-links"><a href="/forgot-password">Lupa password?</a><a href="/register">Aktivasi akun siswa</a></div>
  <div class="auth-note">Akun guru dan admin diterbitkan oleh administrator sekolah. Siswa hanya dapat mengaktifkan akun yang sudah terdaftar di daftar induk.</div>
</div></section>
@endsection
