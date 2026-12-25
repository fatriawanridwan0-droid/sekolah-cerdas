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
      @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.dashboard', true))
      <a class="nav-link {{ request()->is('admin') ? 'active' : '' }}" href="/admin"><span>Dashboard</span></a>
      @endif
      @can('users.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.users', true))
        <a class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="/admin/users"><span>Pengguna</span></a>
        @endif
      @endcan
      @can('system.roles.manage')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.roles', true))
        <a class="nav-link {{ request()->is('admin/roles*') ? 'active' : '' }}" href="/admin/roles"><span>Role &amp; Permission</span></a>
        @endif
      @endcan
      @can('system.professions.manage')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.professions', true))
        <a class="nav-link {{ request()->is('admin/professions*') ? 'active' : '' }}" href="/admin/professions"><span>Profesi</span></a>
        @endif
      @endcan
      @can('system.account_types.manage')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.account_types', true))
        <a class="nav-link {{ request()->is('admin/account-types*') ? 'active' : '' }}" href="/admin/account-types"><span>Account Type</span></a>
        @endif
      @endcan
      @can('sekolah.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.sekolah', true))
        <a class="nav-link {{ request()->is('admin/sekolah*') ? 'active' : '' }}" href="/admin/sekolah"><span>Sekolah</span></a>
        @endif
      @endcan
      @can('data-user.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.data_user', true))
        <a class="nav-link {{ request()->is('admin/data-user*') ? 'active' : '' }}" href="/admin/data-user"><span>Data User (Legacy)</span></a>
        @endif
      @endcan
      @can('data-kelas.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.data_kelas', true))
        <a class="nav-link {{ request()->is('admin/data-kelas*') ? 'active' : '' }}" href="/admin/data-kelas"><span>Data Kelas (Legacy)</span></a>
        @endif
      @endcan
      @can('roll.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.roll', true))
        <a class="nav-link {{ request()->is('admin/roll*') ? 'active' : '' }}" href="/admin/roll"><span>Roll (Legacy)</span></a>
        @endif
      @endcan
      @can('group.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.group', true))
        <a class="nav-link {{ request()->is('admin/group*') ? 'active' : '' }}" href="/admin/group"><span>Group</span></a>
        @endif
      @endcan
      @can('menu.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.menu', true))
        <a class="nav-link {{ request()->is('admin/menu*') ? 'active' : '' }}" href="/admin/menu"><span>Menu</span></a>
        @endif
      @endcan
      @can('roster.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.roster', true))
        <a class="nav-link {{ request()->is('admin/roster*') ? 'active' : '' }}" href="/admin/roster"><span>Daftar Induk Siswa</span></a>
        @endif
      @endcan
      @can('classes.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.classes', true))
        <a class="nav-link {{ request()->is('admin/classes*') ? 'active' : '' }}" href="/admin/classes"><span>Kelas &amp; Jenjang</span></a>
        @endif
      @endcan
      @can('subjects.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.subjects', true))
        <a class="nav-link {{ request()->is('admin/subjects*') ? 'active' : '' }}" href="/admin/subjects"><span>Mata Pelajaran</span></a>
        @endif
      @endcan
      @can('teaching_assignments.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.teaching_assignments', true))
        <a class="nav-link {{ request()->is('admin/teaching*') ? 'active' : '' }}" href="/admin/teaching-assignments"><span>Penugasan Guru</span></a>
        @endif
      @endcan
      @can('academic_years.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.academic_years', true))
        <a class="nav-link {{ request()->is('admin/academic*') ? 'active' : '' }}" href="/admin/academic-years"><span>Tahun Ajaran</span></a>
        @endif
      @endcan
      @can('promotion.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.promotion', true))
        <a class="nav-link {{ request()->is('admin/promotion*') ? 'active' : '' }}" href="/admin/promotion"><span>Kenaikan Kelas</span></a>
        @endif
      @endcan
      @can('reports.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.reports', true))
        <a class="nav-link {{ request()->is('admin/reports*') ? 'active' : '' }}" href="/admin/reports"><span>Laporan</span></a>
        @endif
      @endcan
      @can('announcements.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.announcements', true))
        <a class="nav-link {{ request()->is('admin/announcements*') ? 'active' : '' }}" href="/admin/announcements"><span>Pengumuman</span></a>
        @endif
      @endcan
      @can('timetable.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.timetable', true))
        <a class="nav-link {{ request()->is('admin/timetable*') ? 'active' : '' }}" href="/admin/timetable"><span>Jadwal Pelajaran</span></a>
        @endif
      @endcan

    @elseif (auth()->user()->role === 'teacher')
      @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.dashboard', true))
      <a class="nav-link {{ request()->is('teacher') ? 'active' : '' }}" href="/teacher"><span>Dashboard</span></a>
      @endif
      @can('attendance.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.attendance', true))
        <a class="nav-link {{ request()->is('teacher/attendance*') ? 'active' : '' }}" href="/teacher/attendance"><span>Absensi</span></a>
        @endif
      @endcan
      @can('assignments.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.assignments', true))
        <a class="nav-link {{ request()->is('teacher/assignments*') ? 'active' : '' }}" href="/teacher/assignments"><span>Tugas &amp; PR</span></a>
        @endif
      @endcan
      @can('grades.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.gradebook', true))
        <a class="nav-link {{ request()->is('teacher/gradebook*') ? 'active' : '' }}" href="/teacher/gradebook"><span>Buku Nilai</span></a>
        @endif
      @endcan
      @can('submissions.grade')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.submissions', true))
        <a class="nav-link {{ request()->is('teacher/submissions*') ? 'active' : '' }}" href="/teacher/submissions"><span>Pengumpulan Tugas</span></a>
        @endif
      @endcan
    @else
      @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'student.dashboard', true))
      <a class="nav-link {{ request()->is('student') ? 'active' : '' }}" href="/student"><span>Dashboard</span></a>
      @endif
      @can('assignments.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'student.assignments', true))
        <a class="nav-link {{ request()->is('student/assignments*') ? 'active' : '' }}" href="/student/assignments"><span>Tugas &amp; PR</span></a>
        @endif
      @endcan
      @can('grades.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'student.grades', true))
        <a class="nav-link {{ request()->is('student/grades*') ? 'active' : '' }}" href="/student/grades"><span>Nilai Saya</span></a>
        @endif
      @endcan
      @can('report_cards.view')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'student.report', true))
        <a class="nav-link {{ request()->is('student/report*') ? 'active' : '' }}" href="/student/report"><span>Laporan Perkembangan</span></a>
        @endif
      @endcan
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
