@extends('layouts.app')
@section('title', 'Aktivasi akun siswa')
@section('content')
<section class="auth-wrap">
  <div class="auth-card auth-card-wide">
    <div class="auth-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </div>
    <div class="eyebrow">AKTIVASI AKUN SISWA</div>
    <h1>Buat akun siswa</h1>
    <p class="muted">Gunakan identitas yang sudah didaftarkan admin sekolah. Data harus sama persis dengan daftar induk.</p>
    <form method="post" action="/register" class="form-grid">
      @csrf
      <label>Nomor induk siswa
        <input class="input-control" name="identifier" required placeholder="NIS / NISN" value="{{ old('identifier') }}" autocomplete="username">
      </label>
      <label>Nama lengkap
        <input class="input-control" name="full_name" required placeholder="Sesuai data sekolah" value="{{ old('full_name') }}" autocomplete="name">
      </label>
      <label>Kelas
        <select class="input-control" name="class_id" required>
          <option value="">Pilih kelas</option>
          @foreach ($classes as $c)
            <option value="{{ $c->id }}" @selected((int) old('class_id') === (int) $c->id)>{{ $c->level_code }} &middot; {{ $c->name }} &middot; {{ $c->year_name }}</option>
          @endforeach
        </select>
      </label>
      <label>Email terdaftar
        <input class="input-control" type="email" name="email" required placeholder="Email yang dicatat sekolah" value="{{ old('email') }}" autocomplete="email">
      </label>
      <label>Password baru
        <input class="input-control" type="password" name="password" minlength="10" required autocomplete="new-password" placeholder="Minimal 10 karakter">
      </label>
      <label>Ulangi password
        <input class="input-control" type="password" name="password_confirm" minlength="10" required autocomplete="new-password" placeholder="Ketik ulang password">
      </label>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Buat Akun</button>
        <a class="btn btn-light" href="/login">Kembali</a>
      </div>
    </form>
  </div>
</section>
@endsection
