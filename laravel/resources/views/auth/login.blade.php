@extends('layouts.app')
@section('title', 'Masuk Portal')
@section('content')
<section class="auth-wrap">
  <div class="auth-shell" id="loginShell">
    <div class="auth-visual" aria-hidden="true">
      <div class="visual-badge">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
        <span id="visualBadge">Portal Sekolah</span>
      </div>
      <div class="visual-content">
        <p class="eyebrow">SEKOLAH CERDAS</p>
        <h2 id="visualTitle">Sistem Informasi Sekolah</h2>
        <p id="visualDesc">Masuk untuk mengakses fitur akademik dan operasional.</p>
      </div>
      <div class="visual-foot">Semua user dapat diakses dari sini.</div>
    </div>

    <div class="auth-form-area">
      <div class="auth-header">
        <div class="auth-kicker">PORTAL SEKOLAH</div>
        <h1>Selamat datang kembali</h1>
        <p>Masuk menggunakan nomor induk (NIS/NISN/NIP) atau username serta password.</p>
      </div>

      <form method="post" action="/login" class="form-stack" id="loginForm">
        @csrf

        <div class="form-group">
          <label for="identifier">Nomor Induk / Username <span class="required">*</span></label>
          <input class="input-control" id="identifier" name="identifier" type="text" autocomplete="username" required placeholder="Contoh: NIS/NISN/NIP/atau username" value="{{ old('identifier') }}">
        </div>

        <div class="form-group">
          <label for="password">Password <span class="required">*</span></label>
          <div class="input-wrap">
            <input class="input-control" id="password" type="password" name="password" autocomplete="current-password" required placeholder="Masukkan password">
            <button type="button" class="toggle-pass" id="togglePassword" aria-pressed="false" aria-label="Tampilkan password">Lihat</button>
          </div>
        </div>

        <div class="form-meta">
          <a href="/forgot-password">Lupa password?</a>
        </div>

        <button class="btn btn-primary btn-block" type="submit" id="submitBtn">Masuk ke Portal</button>
      </form>

      <div class="auth-links">
        <a href="/register">Buat akun baru</a>
        <a href="/alp/registration">Pendaftaran Digital ALP</a>
        <span class="muted small">Butuh bantuan? Hubungi admin sekolah.</span>
      </div>
      <div class="auth-note">Sistem akan otomatis mendeteksi role Anda berdasarkan nomor induk yang dimasukkan.</div>
    </div>
  </div>
</section>
@endsection

@section('scripts')
<script>
(function () {
  var toggle = document.getElementById('togglePassword');
  var password = document.getElementById('password');
  if (toggle && password) {
    toggle.addEventListener('click', function () {
      var show = password.type === 'password';
      password.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Sembunyikan' : 'Lihat';
      toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
      toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
  }
})();
</script>
@endsection