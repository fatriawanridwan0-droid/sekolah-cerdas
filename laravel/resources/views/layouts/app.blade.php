<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Portal') &middot; {{ config('app.name') }}</title>
  <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="/"><span class="brand-mark">SC</span><span><strong>Sekolah Cerdas</strong><small>School Management System</small></span></a>
  @auth
  @php($u = auth()->user())
  <div class="topbar-right"><span class="user-chip"><span class="avatar">{{ strtoupper(substr($u->full_name, 0, 1)) }}</span><span><b>{{ $u->full_name }}</b><small>{{ ['admin' => 'Administrator', 'teacher' => 'Guru', 'student' => 'Siswa'][$u->role] ?? $u->role }}</small></span></span>
  <form method="post" action="/logout">@csrf<button class="btn btn-ghost btn-sm" type="submit">Keluar</button></form></div>
  @endauth
</header>
<div class="app-shell">
  @auth
  <aside class="sidebar">
    <div class="sidebar-label">MENU UTAMA</div>
    @if (auth()->user()->role === 'admin')
      <a class="nav-link {{ request()->is('admin') ? 'active' : '' }}" href="/admin"><span>Dashboard</span></a>
      <a class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="/admin/users"><span>Pengguna</span></a>
      @can('system.roles.manage')
        <a class="nav-link {{ request()->is('admin/roles*') ? 'active' : '' }}" href="/admin/roles"><span>Role &amp; Permission</span></a>
      @endcan
      @can('system.professions.manage')
        <a class="nav-link {{ request()->is('admin/professions*') ? 'active' : '' }}" href="/admin/professions"><span>Profesi</span></a>
      @endcan
      @can('system.account_types.manage')
        <a class="nav-link {{ request()->is('admin/account-types*') ? 'active' : '' }}" href="/admin/account-types"><span>Account Type</span></a>
      @endcan
      <a class="nav-link {{ request()->is('admin/roster*') ? 'active' : '' }}" href="/admin/roster"><span>Daftar Induk Siswa</span></a>
      <a class="nav-link {{ request()->is('admin/classes*') ? 'active' : '' }}" href="/admin/classes"><span>Kelas &amp; Jenjang</span></a>
      <a class="nav-link {{ request()->is('admin/subjects*') ? 'active' : '' }}" href="/admin/subjects"><span>Mata Pelajaran</span></a>
      <a class="nav-link {{ request()->is('admin/teaching*') ? 'active' : '' }}" href="/admin/teaching-assignments"><span>Penugasan Guru</span></a>
      <a class="nav-link {{ request()->is('admin/academic*') ? 'active' : '' }}" href="/admin/academic-years"><span>Tahun Ajaran</span></a>
      <a class="nav-link {{ request()->is('admin/promotion*') ? 'active' : '' }}" href="/admin/promotion"><span>Kenaikan Kelas</span></a>
      <a class="nav-link {{ request()->is('admin/reports*') ? 'active' : '' }}" href="/admin/reports"><span>Laporan</span></a>
      <a class="nav-link {{ request()->is('admin/announcements*') ? 'active' : '' }}" href="/admin/announcements"><span>Pengumuman</span></a>
      <a class="nav-link {{ request()->is('admin/timetable*') ? 'active' : '' }}" href="/admin/timetable"><span>Jadwal Pelajaran</span></a>
    @elseif (auth()->user()->role === 'teacher')
      <a class="nav-link {{ request()->is('teacher') ? 'active' : '' }}" href="/teacher"><span>Dashboard</span></a>
      <a class="nav-link {{ request()->is('teacher/assignments*') ? 'active' : '' }}" href="/teacher/assignments"><span>Tugas &amp; PR</span></a>
      <a class="nav-link {{ request()->is('teacher/gradebook*') ? 'active' : '' }}" href="/teacher/gradebook"><span>Buku Nilai</span></a>
      <a class="nav-link {{ request()->is('teacher/submissions*') ? 'active' : '' }}" href="/teacher/submissions"><span>Pengumpulan Tugas</span></a>
    @else
      <a class="nav-link {{ request()->is('student') ? 'active' : '' }}" href="/student"><span>Dashboard</span></a>
      <a class="nav-link {{ request()->is('student/assignments*') ? 'active' : '' }}" href="/student/assignments"><span>Tugas &amp; PR</span></a>
      <a class="nav-link {{ request()->is('student/grades*') ? 'active' : '' }}" href="/student/grades"><span>Nilai Saya</span></a>
      <a class="nav-link {{ request()->is('student/report*') ? 'active' : '' }}" href="/student/report"><span>Laporan Perkembangan</span></a>
    @endif
    <div class="sidebar-divider"></div>
    <a class="nav-link" href="/account/change-password"><span>Ubah Password</span></a>
    <a class="nav-link" href="/guide/pdf" target="_blank" rel="noopener"><span>Panduan Aplikasi (PDF)</span></a>
    <div class="sidebar-foot"><span class="status-dot"></span> Sistem aktif <small>Laravel &middot; migrasi bertahap</small></div>
  </aside>
  @endauth
  <main class="main-content {{ auth()->check() ? '' : 'main-auth' }}">
    @if (session('flash'))
      <div class="alert alert-{{ session('flash.type') }}"><span>{{ session('flash.message') }}</span><button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button></div>
    @endif
    @if (session('status'))
      <div class="alert alert-success"><span>{{ session('status') }}</span></div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger"><span>{{ $errors->first() }}</span></div>
    @endif
    @if (session('impersonator_id'))
      <div class="alert alert-warning">
        <span>Mode <b>Masuk sebagai</b>: Anda melihat aplikasi sebagai <b>{{ auth()->user()->full_name }}</b> ({{ auth()->user()->role }}), atas nama admin <b>{{ session('impersonator_name') }}</b>.</span>
        <form method="post" action="/impersonate/stop" style="display:inline">@csrf<button class="btn btn-ghost btn-xs" type="submit">Kembali ke admin</button></form>
      </div>
    @endif
    @yield('content')
    <footer class="footer"><span>&copy; {{ date('Y') }} Sekolah Cerdas</span><span>Sistem Informasi Akademik dan Kesiswaan</span></footer>
  </main>
</div>
</body>
</html>
