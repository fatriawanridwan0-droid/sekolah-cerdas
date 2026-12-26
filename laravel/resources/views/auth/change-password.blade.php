@extends('layouts.app')
@section('title', 'Ubah Password')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">KEAMANAN AKUN</div>
    <h1>Ubah Password</h1>
    <p>Password baru minimal 10 karakter. Setelah berubah, gunakan password baru untuk login berikutnya.</p>
  </div>
</div>
<div class="panel narrow">
  <form method="post" action="/account/change-password" class="form-stack">
    @csrf
    <label>Password saat ini
      <input class="input-control" type="password" name="current_password" autocomplete="current-password" required>
    </label>
    <label>Password baru
      <input class="input-control" type="password" name="password" autocomplete="new-password" minlength="10" required>
    </label>
    <label>Ulangi password baru
      <input class="input-control" type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required>
    </label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan Password</button>
      <a class="btn btn-ghost" href="/">Batal</a>
    </div>
  </form>
</div>
@endsection
