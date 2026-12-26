@extends('layouts.app')
@section('title', 'Masuk Portal')
@section('content')
<section class="auth-wrap">
  <div class="auth-shell" id="loginShell" data-role="admin">
    <div class="auth-visual" aria-hidden="true">
      <div class="visual-badge">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
        <span id="visualBadge">Portal Admin Sekolah</span>
      </div>
      <div class="visual-content">
        <p class="eyebrow" style="color:rgba(255,255,255,.72);margin-bottom:0;">SEKOLAH CERDAS</p>
        <h2 id="visualTitle">Kelola sekolah dengan lebih rapi dan cepat.</h2>
        <p id="visualDesc">Akses dashboard admin untuk memantau pengguna, akademik, jadwal, laporan, dan operasional sekolah dalam satu tempat.</p>
        <div class="visual-features" id="visualFeatures">
          <div class="visual-feature-item"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg><span>Data pengguna & akses terpusat</span></div>
          <div class="visual-feature-item"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg><span>Laporan akademik lebih transparan</span></div>
          <div class="visual-feature-item"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg><span>Ringan diakses dari perangkat apa pun</span></div>
        </div>
      </div>
      <div class="visual-foot">Satu portal untuk Admin, Guru, Keuangan &amp; Staff, Siswa, serta Orang Tua.</div>
    </div>

    <div class="auth-form-area">
      <div class="auth-header">
        <div class="auth-kicker">PORTAL SEKOLAH</div>
        <h1>Selamat datang kembali</h1>
        <p>Masuk untuk mengakses layanan akademik Sekolah Cerdas. Pilih peran Anda untuk tampilan yang sesuai.</p>
      </div>

      <div class="role-tabs" role="tablist" aria-label="Pilih peran masuk">
        <button type="button" class="role-tab active" role="tab" aria-selected="true" data-role="admin" data-accent="#4F46E5" data-soft="#EEF2FF">
          <span>Admin</span><small>Sekolah</small>
        </button>
        <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="staff" data-accent="#0D9488" data-soft="#F0FDFA">
          <span>Guru &amp; Staff</span><small>Termasuk Keuangan</small>
        </button>
        <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="siswa" data-accent="#0284C7" data-soft="#E0F2FE">
          <span>Siswa</span><small>Belajar</small>
        </button>
        <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="ortu" data-accent="#D97706" data-soft="#FEF3C7">
          <span>Orang Tua</span><small>Wali Murid</small>
        </button>
      </div>

      <form method="post" action="/login" class="form-stack" id="loginForm">
        @csrf
        <label for="identifier" id="identifierLabel">Nomor induk (NIP / NIS / NISN)
          <input class="input-control" id="identifier" name="identifier" autocomplete="username" required placeholder="Masukkan nomor induk" value="{{ old('identifier') }}">
        </label>

        <label for="password">Password
          <div class="input-wrap">
            <input class="input-control" id="password" type="password" name="password" autocomplete="current-password" required placeholder="Masukkan password">
            <button type="button" class="toggle-pass" id="togglePassword" aria-pressed="false" aria-label="Tampilkan password">Lihat</button>
          </div>
        </label>

        <div class="form-meta">
          <span class="muted small" id="roleHint">Masuk sebagai Admin Sekolah.</span>
          <a href="/forgot-password">Lupa password?</a>
        </div>

        <button class="btn btn-primary btn-block" type="submit" id="submitBtn">Masuk ke Portal</button>
      </form>

      <div class="auth-links">
        <a href="/register">Aktivasi akun siswa</a>
        <span class="muted small">Butuh bantuan? Hubungi admin sekolah.</span>
      </div>
      <div class="auth-note">Akun guru, keuangan, staff, dan admin diterbitkan oleh administrator sekolah. Siswa mengaktifkan akun menggunakan data yang sudah terdaftar di daftar induk.</div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var roles = {
    admin: {
      badge: 'Portal Admin Sekolah',
      title: 'Kelola sekolah dengan lebih rapi dan cepat.',
      desc: 'Akses dashboard admin untuk memantau pengguna, akademik, jadwal, laporan, dan operasional sekolah dalam satu tempat.',
      features: ['Data pengguna & akses terpusat', 'Laporan akademik lebih transparan', 'Ringan diakses dari perangkat apa pun'],
      label: 'Nomor induk (NIP / NIS / NISN)',
      placeholder: 'Masukkan nomor induk admin',
      hint: 'Masuk sebagai Admin Sekolah.',
      submit: 'Masuk ke Portal Admin'
    },
    staff: {
      badge: 'Portal Guru, Keuangan & Staff',
      title: 'Satu akses untuk mengajar dan mengelola operasional.',
      desc: 'Guru, bagian keuangan, dan staff dapat masuk dengan akun yang diterbitkan sekolah untuk menjalankan tugas harian dengan lebih mudah.',
      features: ['Akses sesuai tugas dan peran', 'Pantau absensi, nilai, dan administrasi', 'Tampilan nyaman untuk kerja harian'],
      label: 'Nomor induk (NIP / NIS / NISN)',
      placeholder: 'Masukkan NIP / nomor induk',
      hint: 'Masuk sebagai Guru, Keuangan, atau Staff.',
      submit: 'Masuk ke Portal'
    },
    siswa: {
      badge: 'Portal Siswa',
      title: 'Belajar lebih terarah, semua info dalam satu tempat.',
      desc: 'Siswa dapat melihat tugas, nilai, kehadiran, dan informasi kelas dengan tampilan yang ringan dan mudah dipahami.',
      features: ['Cek tugas dan nilai lebih cepat', 'Lihat informasi kelas terkini', 'Akses mudah dari HP'],
      label: 'Nomor induk (NIS / NISN)',
      placeholder: 'Masukkan NIS / NISN',
      hint: 'Masuk sebagai Siswa.',
      submit: 'Masuk sebagai Siswa'
    },
    ortu: {
      badge: 'Portal Orang Tua / Wali',
      title: 'Pantau perkembangan anak dengan lebih tenang.',
      desc: 'Orang tua dapat mengikuti informasi akademik dan perkembangan anak melalui portal sekolah yang transparan.',
      features: ['Pantau perkembangan belajar', 'Informasi sekolah lebih jelas', 'Akses aman dan sederhana'],
      label: 'Nomor induk / akun orang tua',
      placeholder: 'Masukkan nomor induk / akun Anda',
      hint: 'Masuk sebagai Orang Tua / Wali.',
      submit: 'Masuk sebagai Orang Tua'
    }
  };

  var shell = document.getElementById('loginShell');
  var tabs = document.querySelectorAll('.role-tab[data-role]');
  var badge = document.getElementById('visualBadge');
  var title = document.getElementById('visualTitle');
  var desc = document.getElementById('visualDesc');
  var features = document.getElementById('visualFeatures');
  var idLabel = document.getElementById('identifierLabel');
  var identifier = document.getElementById('identifier');
  var hint = document.getElementById('roleHint');
  var submit = document.getElementById('submitBtn');

  function setRole(role) {
    var cfg = roles[role] || roles.admin;
    tabs.forEach(function (tab) {
      var active = tab.dataset.role === role;
      tab.classList.toggle('active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
      tab.setAttribute('tabindex', active ? '0' : '-1');
    });
    shell.style.setProperty('--active-accent', (document.querySelector('.role-tab.active') || {}).dataset.accent || '#4F46E5');
    shell.style.setProperty('--active-soft', (document.querySelector('.role-tab.active') || {}).dataset.soft || '#EEF2FF');
    badge.textContent = cfg.badge;
    title.textContent = cfg.title;
    desc.textContent = cfg.desc;
    features.innerHTML = cfg.features.map(function (text) {
      return '<div class="visual-feature-item"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg><span>' + text + '</span></div>';
    }).join('');
    idLabel.childNodes[0].nodeValue = cfg.label + '\n          ';
    identifier.placeholder = cfg.placeholder;
    hint.textContent = cfg.hint;
    submit.textContent = cfg.submit;
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () { setRole(tab.dataset.role); });
  });
  setRole('admin');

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
@endpush
