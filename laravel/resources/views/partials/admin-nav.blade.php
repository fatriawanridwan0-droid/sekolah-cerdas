@php
  // [izin, pola URL aktif, URL, label]. Tautan hanya tampil bila pengguna memegang izinnya.
  $adminNav = [
    ['admin.dashboard.view', 'admin', '/admin', 'Dashboard'],
    ['admin.users.view', 'admin/users*', '/admin/users', 'Pengguna'],
    ['admin.professions.manage', 'admin/professions*', '/admin/professions', 'Profesi'],
    ['system.roles.manage', 'admin/roles*', '/admin/roles', 'Role & Izin'],
    ['admin.roster.manage', 'admin/roster*', '/admin/roster', 'Daftar Induk Siswa'],
    ['admin.classes.manage', 'admin/classes*', '/admin/classes', 'Kelas & Jenjang'],
    ['admin.subjects.manage', 'admin/subjects*', '/admin/subjects', 'Mata Pelajaran'],
    ['admin.teaching_assignments.manage', 'admin/teaching*', '/admin/teaching-assignments', 'Penugasan Guru'],
    ['admin.academic_years.manage', 'admin/academic*', '/admin/academic-years', 'Tahun Ajaran'],
    ['admin.promotion.manage', 'admin/promotion*', '/admin/promotion', 'Kenaikan Kelas'],
    ['admin.reports.view', 'admin/reports*', '/admin/reports', 'Laporan'],
    ['admin.announcements.manage', 'admin/announcements*', '/admin/announcements', 'Pengumuman'],
    ['admin.timetable.manage', 'admin/timetable*', '/admin/timetable', 'Jadwal Pelajaran'],
  ];
  $adminNav = array_filter($adminNav, fn ($item) => \Illuminate\Support\Facades\Gate::allows($item[0]));
@endphp
@if (count($adminNav) > 0)
  @if (! empty($withHeading))
    <div class="sidebar-divider"></div>
    <div class="sidebar-label">AKSES TAMBAHAN</div>
  @endif
  @foreach ($adminNav as [$perm, $pattern, $url, $label])
    <a class="nav-link {{ request()->is($pattern) ? 'active' : '' }}" href="{{ $url }}"><span>{{ $label }}</span></a>
  @endforeach
@endif
