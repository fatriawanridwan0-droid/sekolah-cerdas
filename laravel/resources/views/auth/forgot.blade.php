@extends('layouts.app')
@section('title', 'Lupa password')
@section('content')
<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    </div>
    <div class="eyebrow">PEMULIHAN AKUN</div>
    <h1>Reset password</h1>
    <p class="muted">Masukkan nomor induk, nama lengkap, email terdaftar, dan kelas jika Anda siswa. Tautan reset akan dikirim ke email terdaftar.</p>
    <form method="post" action="/forgot-password" class="form-stack">
      @csrf
      <label>Nomor induk (NIP / NIS / NISN)
        <input class="input-control" name="identifier" autocomplete="username" required placeholder="Masukkan nomor induk">
      </label>
      <label>Nama lengkap
        <input class="input-control" name="full_name" autocomplete="name" required placeholder="Sesuai data sekolah">
      </label>
      <label>Email terdaftar
        <input class="input-control" type="email" name="email" autocomplete="email" required placeholder="nama@sekolah.sch.id">
      </label>
      <label>Kelas (khusus siswa)
        <select class="input-control" name="class_id">
          <option value="">Pilih jika siswa</option>
          @foreach ($classes as $c)
            <option value="{{ $c->id }}">{{ $c->level_code }} &middot; {{ $c->name }}</option>
          @endforeach
        </select>
      </label>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Kirim Tautan Reset</button>
        <a class="btn btn-light" href="/login">Kembali ke login</a>
      </div>
    </form>
  </div>
</section>
@endsection
