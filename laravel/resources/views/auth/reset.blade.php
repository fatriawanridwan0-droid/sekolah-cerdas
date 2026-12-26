@extends('layouts.app')
@section('title', 'Reset Password')
@section('content')
<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V7l-8-4-8 4v5c0 6 8 10 8 10Z"/></svg>
    </div>
    <div class="eyebrow">BUAT PASSWORD BARU</div>
    <h1>Password baru</h1>
    <p class="muted">Masukkan password baru Anda. Gunakan minimal 10 karakter agar akun tetap aman.</p>
    <form method="post" action="/reset-password/{{ $token }}" class="form-stack">
      @csrf
      <label>Password baru
        <input class="input-control" type="password" name="password" minlength="10" required autocomplete="new-password" placeholder="Minimal 10 karakter">
      </label>
      <label>Ulangi password
        <input class="input-control" type="password" name="password_confirm" minlength="10" required autocomplete="new-password" placeholder="Ketik ulang password baru">
      </label>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Simpan Password</button>
        <a class="btn btn-light" href="/login">Kembali</a>
      </div>
    </form>
  </div>
</section>
@endsection
