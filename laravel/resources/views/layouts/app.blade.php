<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Portal') &middot; {{ config('app.name') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/styles.css?v=20261228b">
</head>
<body>
  <div class="ambient-bg" aria-hidden="true">
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>
  </div>

  <!-- Topbar -->
  <header class="topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      @auth
        @if(auth()->user()->role === 'teacher')
        <button type="button" class="btn btn-ghost btn-sm" id="sidebarToggle" aria-expanded="true" aria-controls="appSidebar" aria-label="Buka/Tutup menu" title="Menu" style="padding:8px 10px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        @endif
      @endauth
      <a class="brand" href="/"><span class="brand-mark">SC</span><span><strong>Sekolah Cerdas</strong><small>Sistem Informasi Akademik dan Kesiswaan</small></span></a>
    </div>
    @auth
    @php($u = auth()->user())
    @php($unreadNotifCount = \Illuminate\Support\Facades\DB::table('notifications')->where('user_id', $u->id)->where('is_read', 0)->count())
    <div class="topbar-right">
      <div class="notif-wrap" id="notifWrap">
        <button type="button" class="notif-bell" aria-label="Notifikasi" id="notifBell" aria-haspopup="true" aria-expanded="false">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 7 3 7H3s3 0 3-7"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
          <span class="notif-badge" id="notifBadge" @if($unreadNotifCount <= 0) style="display:none;" @endif>{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
        </button>
      </div>
      <div class="user-chip">
        <span class="avatar">{{ strtoupper(substr($u->full_name, 0, 1)) }}</span>
        @php($displayRole = ($u->role === 'teacher' && ! \Illuminate\Support\Facades\Gate::forUser($u)->allows('teacher.access')) ? (\Illuminate\Support\Facades\DB::table('roles as r')->join('user_roles as ur', 'ur.role_id', '=', 'r.id')->where('ur.user_id', $u->id)->whereIn('r.code', ['pustakawan', 'kepala_perpustakaan'])->value('r.name') ?: 'Staf') : (['admin' => 'Admin', 'teacher' => 'Guru', 'student' => 'Siswa'][$u->role] ?? $u->role))
        <span><b>{{ $u->full_name }}</b><small>{{ $displayRole }}</small></span>
      </div>
      <form method="post" action="/logout">@csrf<button class="btn btn-ghost btn-sm" type="submit">Keluar</button></form>
    </div>
    @endauth
  </header>

  <!-- Sidebar -->
  <div class="app-shell">
    @auth
    <aside class="sidebar" id="appSidebar">
      <div class="sidebar-label">MENU UTAMA</div>

      @if (auth()->user()->role === 'admin')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.dashboard', true))
        <a class="nav-link {{ request()->is('admin') ? 'active' : '' }}" href="/admin"><span>Dashboard</span></a>
        @endif

        <div class="sidebar-group">
          <div class="sidebar-label" style="margin-top:10px;">USER</div>
          @can('users.view')
            @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.users', true))
            <a class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="/admin/users"><span>User</span></a>
            @endif
          @endcan
          @can('group.view')
            @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.group', true))
            <a class="nav-link {{ request()->is('admin/group*') ? 'active' : '' }}" href="/admin/group"><span>Grup</span></a>
            @endif
          @endcan
          @can('system.roles.manage')
            @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.roles', true))
            <a class="nav-link {{ request()->is('admin/roles*') ? 'active' : '' }}" href="/admin/roles"><span>Roll User</span></a>
            @endif
          @endcan
        </div>

        <div class="sidebar-label" style="margin-top:10px;">MASTER</div>
        @can('sekolah.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.sekolah', true))
          <a class="nav-link {{ request()->is('admin/sekolah*') ? 'active' : '' }}" href="/admin/sekolah"><span>Sekolah</span></a>
          @endif
        @endcan
        @php($isSuperAdmin = \Illuminate\Support\Facades\DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')->where('ur.user_id', auth()->id())->where('r.is_super', 1)->exists())
        @if($isSuperAdmin)
          <a class="nav-link {{ request()->is('admin/queue-settings*') ? 'active' : '' }}" href="/admin/queue-settings"><span>Antrean &amp; OCR</span></a>
        @endif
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
        @can('classes.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.class_roles', true))
          <a class="nav-link {{ request()->is('admin/class-roles*') ? 'active' : '' }}" href="/admin/class-roles"><span>Peran Siswa Kelas</span></a>
          @endif
        @endcan
        @can('organization.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.organization', true))
          <a class="nav-link {{ request()->is('admin/organization*') ? 'active' : '' }}" href="/admin/organization"><span>Organisasi Kelas</span></a>
          @endif
        @endcan
        <a class="nav-link {{ request()->is('admin/school-organizations') ? 'active' : '' }}" href="/admin/school-organizations"><span>Organisasi Sekolah</span></a>
        <a class="nav-link {{ request()->is('admin/school-organizations/roster') ? 'active' : '' }}" href="/admin/school-organizations/roster"><span>Organisasi Siswa</span></a>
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
        @can('timetable.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.timetable', true))
          <a class="nav-link {{ request()->is('admin/timetable*') ? 'active' : '' }}" href="/admin/timetable"><span>Jadwal Pelajaran</span></a>
          @endif
        @endcan
        @can('reports.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.reports', true))
          <a class="nav-link {{ request()->is('admin/reports*') ? 'active' : '' }}" href="/admin/reports"><span>Laporan</span></a>
          @endif
        @endcan
        @can('organization.report.view_sensitive')
          <a class="nav-link {{ request()->is('admin/student-reports*') ? 'active' : '' }}" href="/admin/student-reports"><span>Pelaporan Siswa</span></a>
        @endcan
        @can('announcements.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.announcements', true))
          <a class="nav-link {{ request()->is('admin/announcements*') ? 'active' : '' }}" href="/admin/announcements"><span>Pengumuman</span></a>
          @endif
        @endcan
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.audit_logs', true))
        <a class="nav-link {{ request()->is('admin/audit-logs*') ? 'active' : '' }}" href="/admin/audit-logs"><span>Log Aktivitas</span></a>
        @endif
        @can('menu.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'admin.menu', true))
          <a class="nav-link {{ request()->is('admin/menu*') ? 'active' : '' }}" href="/admin/menu"><span>Menu</span></a>
          @endif
        @endcan

      @elseif (auth()->user()->role === 'teacher' && \Illuminate\Support\Facades\Gate::forUser(auth()->user())->allows('teacher.access'))
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.dashboard', true))
        <a class="nav-link {{ request()->is('teacher') ? 'active' : '' }}" href="/teacher"><span>Dashboard</span></a>
        @endif

        @can('organization.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.organization', true))
          <a class="nav-link {{ request()->is('teacher/organization*') ? 'active' : '' }}" href="/teacher/organization"><span>Organisasi Kelas</span></a>
          @endif
        @endcan
        @can('organization.view')
          <a class="nav-link {{ request()->is('teacher/duty-schedules*') ? 'active' : '' }}" href="/teacher/duty-schedules"><span>Jadwal Piket</span></a>
        @endcan
        @can('teacher.academic-year')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.academic-year', true))
          <a class="nav-link {{ request()->is('teacher/academic-year*') ? 'active' : '' }}" href="/teacher/academic-year"><span>Tahun Ajaran</span></a>
          @endif
        @endcan
        
        @can('teacher.class-promotion')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.class-promotion', true))
          <a class="nav-link {{ request()->is('teacher/class-promotion*') ? 'active' : '' }}" href="/teacher/class-promotion"><span>Kenaikan Kelas</span></a>
          @endif
        @endcan
        
        @can('teacher.lesson-schedule')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.lesson-schedule', true))
          <a class="nav-link {{ request()->is('teacher/lesson-schedule*') ? 'active' : '' }}" href="/teacher/lesson-schedule"><span>Jadwal Pelajaran</span></a>
          @endif
        @endcan
        <a class="nav-link {{ request()->is('teacher/student-reports*') ? 'active' : '' }}" href="/teacher/student-reports"><span>Pelaporan Siswa</span></a>

        @can('attendance.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.attendance', true))
          <a class="nav-link {{ request()->is('teacher/attendance*') && !request()->is('teacher/attendance-approvals*') ? 'active' : '' }}" href="/teacher/attendance"><span>Absensi</span></a>
          @endif
        @endcan
        @can('attendance.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'teacher.attendance_approvals', true))
          <a class="nav-link {{ request()->is('teacher/attendance-approvals*') ? 'active' : '' }}" href="/teacher/attendance-approvals"><span>Persetujuan Absensi</span></a>
          @endif
        @endcan
        <a class="nav-link {{ request()->is('teacher/cash-approvals*') ? 'active' : '' }}" href="/teacher/cash-approvals"><span>Persetujuan Kas</span></a>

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

      @elseif (auth()->user()->role === 'student')
        @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'student.dashboard', true))
        <a class="nav-link {{ request()->is('student') ? 'active' : '' }}" href="/student"><span>Dashboard</span></a>
        @endif

        @can('assignments.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'student.assignments', true))
          <a class="nav-link {{ request()->is('student/assignments*') ? 'active' : '' }}" href="/student/assignments"><span>Tugas &amp; PR</span></a>
          @endif
        @endcan

        @php($isKetuaKelas = \Illuminate\Support\Facades\DB::table('class_student_roles')->where('student_user_id', auth()->id())->where('class_id', auth()->user()->class_id)->where('role_type','ketua_kelas')->where('status','active')->exists())
        @if($isKetuaKelas)
          <a class="nav-link {{ request()->is('student/class-attendance*') ? 'active' : '' }}" href="/student/class-attendance"><span>Absensi Kelas (Ketua Kelas)</span></a>
        @endif

        <a class="nav-link {{ request()->is('student/cash*') ? 'active' : '' }}" href="/student/cash"><span>Kas Kelas</span></a>

        @can('organization.view')
          @if(app(\App\Services\Access\MenuVisibilityService::class)->shouldShowMenu(auth()->user(), 'student.organization', true))
          <a class="nav-link {{ request()->is('student/organization*') ? 'active' : '' }}" href="/student/organization"><span>Organisasi</span></a>
          @endif
        @endcan
        <a class="nav-link {{ request()->is('student/duty-schedule*') ? 'active' : '' }}" href="/student/duty-schedule"><span>Jadwal Piket</span></a>
        <a class="nav-link {{ request()->is('student/reports*') ? 'active' : '' }}" href="/student/reports"><span>Pelaporan Siswa</span></a>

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

      @canany(['library.dashboard.view', 'library.books.view'])
      <div class="sidebar-group">
        <div class="sidebar-label" style="margin-top:10px;">PERPUSTAKAAN</div>
        @can('library.dashboard.view')
          <a class="nav-link {{ request()->is('library') ? 'active' : '' }}" href="{{ route('library.dashboard') }}"><span>Dashboard Perpustakaan</span></a>
        @endcan
        @can('library.books.view')
          <a class="nav-link {{ request()->is('library/books*') ? 'active' : '' }}" href="{{ route('library.books.index') }}"><span>Katalog Buku</span></a>
        @endcan
        @can('library.loans.view')
          <a class="nav-link {{ request()->is('library/loans*') ? 'active' : '' }}" href="{{ route('library.loans.index') }}"><span>Peminjaman</span></a>
        @endcan
        @can('library.fines.view')
          <a class="nav-link {{ request()->is('library/fines*') ? 'active' : '' }}" href="{{ route('library.fines.index') }}"><span>Denda</span></a>
        @endcan
        @can('library.budget.view')
          <a class="nav-link {{ request()->is('library/budget*') ? 'active' : '' }}" href="{{ route('library.budget.index') }}"><span>Anggaran</span></a>
        @endcan
        @can('library.report.view')
          <a class="nav-link {{ request()->is('library/reports*') ? 'active' : '' }}" href="{{ route('library.reports.index') }}"><span>Laporan Perpustakaan</span></a>
        @endcan
        @can('library.access.view')
          <a class="nav-link {{ request()->is('library/access*') ? 'active' : '' }}" href="{{ route('library.access.index') }}"><span>Akses Anggota</span></a>
        @endcan
        @can('library.settings.view')
          <a class="nav-link {{ request()->is('library/settings*') ? 'active' : '' }}" href="{{ route('library.settings.index') }}"><span>Pengaturan Perpustakaan</span></a>
        @endcan
      </div>
      @endcanany

      <div class="sidebar-divider"></div>
      <a class="nav-link" href="/account/change-password"><span>Ubah Password</span></a>
      <a class="nav-link" href="/guide/pdf" target="_blank" rel="noopener"><span>Panduan Aplikasi (PDF)</span></a>
      <div class="sidebar-foot"><span class="status-dot"></span> Sistem aktif <small>Laravel &middot; migrasi bertahap</small></div>
    </aside>
    @endauth

    <main class="main-content {{ auth()->check() ? '' : 'main-auth' }}">
      @if (session('flash'))
        <div class="alert alert-{{ session('flash.type') }}" role="alert"><span>{{ session('flash.message') }}</span><button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button></div>
      @endif
      @if (session('status'))
        <div class="alert alert-success"><span>{{ session('status') }}</span></div>
      @endif
      @if (session('success'))
        <div class="alert alert-success"><span>{{ session('success') }}</span><button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button></div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger"><span>{{ session('error') }}</span><button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button></div>
      @endif
      @if (session('info'))
        <div class="alert alert-info"><span>{{ session('info') }}</span><button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button></div>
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
  @stack('scripts')
  @auth
  <div class="scu-backdrop" id="notifDropdown" hidden style="align-items:center;">
    <div class="scu-dialog" role="dialog" aria-modal="true" aria-label="Notifikasi" style="max-width:460px;">
      <div class="scu-head">
        <h2 style="margin:0;font-size:18px;">Notifikasi</h2>
        <div style="display:flex; gap:10px; align-items:center;">
          <a href="/notifications" class="small">Lihat semua</a>
          <button type="button" class="btn btn-ghost btn-xs" id="notifCloseBtn">Tutup</button>
        </div>
      </div>
      <div id="notifDropdownList" class="notif-dropdown-list">
        <div class="muted small" style="padding:12px;">Memuat...</div>
      </div>
    </div>
  </div>  <script>
  (function(){
    var badge = document.getElementById('notifBadge');
    var bell = document.getElementById('notifBell');
    var dropdown = document.getElementById('notifDropdown');
    var list = document.getElementById('notifDropdownList');
    var wrap = document.getElementById('notifWrap');
    if(!badge) return;
    function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function setBadge(count){
      count = Number(count || 0);
      if(count > 0){ badge.style.display='grid'; badge.textContent = count > 99 ? '99+' : String(count); }
      else { badge.style.display='none'; badge.textContent='0'; }
    }
    async function refreshNotif(){
      try {
        var res = await fetch('/notifications/unread-count', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        if(!res.ok) return;
        var data = await res.json();
        setBadge(data.count || 0);
      } catch(e) {}
    }
    async function loadRecent(){
      if(!list) return;
      list.innerHTML = '<div class="muted small" style="padding:12px;">Memuat...</div>';
      try {
        var res = await fetch('/notifications/recent', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        if(!res.ok) throw new Error('HTTP '+res.status);
        var data = await res.json();
        setBadge(data.count || 0);
        var items = data.items || [];
        if(!items.length){ list.innerHTML = '<div class="muted small" style="padding:12px;">Belum ada notifikasi.</div>'; return; }
        list.innerHTML = items.map(function(n){
          var href = n.link ? esc(n.link) : '/notifications';
          var cls = 'notif-dd-item' + (Number(n.is_read) ? '' : ' unread');
          return '<a class="'+cls+'" href="'+href+'" data-notif-id="'+esc(n.id)+'">'
            + '<div class="notif-dd-title">'+esc(n.title || 'Notifikasi')+'</div>'
            + (n.body ? '<div class="notif-dd-body">'+esc(n.body)+'</div>' : '')
            + '<div class="notif-dd-meta">'+esc(n.created_at || '')+'</div>'
            + '</a>';
        }).join('');
        list.querySelectorAll('[data-notif-id]').forEach(function(a){
          a.addEventListener('click', function(){
            var id = a.getAttribute('data-notif-id');
            try { fetch('/notifications/'+id+'/read', {method:'POST', headers:{'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}','Accept':'application/json'}, credentials:'same-origin'}); } catch(e) {}
          });
        });
      } catch(e) {
        list.innerHTML = '<div class="muted small" style="padding:12px;">Gagal memuat notifikasi.</div>';
      }
    }
    if (bell && dropdown) {
      var closeBtn = document.getElementById('notifCloseBtn');
      function closeNotif(){ dropdown.hidden = true; bell.setAttribute('aria-expanded','false'); }
      function openNotif(){ dropdown.hidden = false; bell.setAttribute('aria-expanded','true'); loadRecent(); }
      bell.addEventListener('click', function(e){
        e.preventDefault();
        if (dropdown.hidden) openNotif(); else closeNotif();
      });
      if (closeBtn) closeBtn.addEventListener('click', closeNotif);
      dropdown.addEventListener('click', function(e){ if(e.target === dropdown) closeNotif(); });
      document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && !dropdown.hidden) closeNotif(); });
    }
    setInterval(refreshNotif, 30000);
  })();
  </script>
  @if(auth()->user()->role === 'teacher')
  <script>
  (function(){
    var sidebar = document.getElementById('appSidebar');
    var toggle = document.getElementById('sidebarToggle');
    if(!sidebar || !toggle) return;
    var timer = null;
    function showMenu(){
      clearTimeout(timer);
      sidebar.classList.remove('sidebar-collapsed');
      toggle.setAttribute('aria-expanded', 'true');
    }
    function hideMenu(){
      sidebar.classList.add('sidebar-collapsed');
      toggle.setAttribute('aria-expanded', 'false');
    }
    function scheduleHide(){
      clearTimeout(timer);
      timer = setTimeout(function(){ hideMenu(); }, 3000);
    }
    sidebar.addEventListener('mouseenter', function(){ clearTimeout(timer); });
    sidebar.addEventListener('mouseleave', function(){ scheduleHide(); });
    sidebar.addEventListener('touchstart', function(){ clearTimeout(timer); }, {passive:true});
    sidebar.addEventListener('touchend', function(){ scheduleHide(); }, {passive:true});
    toggle.addEventListener('click', function(){
      if(sidebar.classList.contains('sidebar-collapsed')) { showMenu(); }
      else { showMenu(); } // klik tombol menu = munculkan
    });
    // auto-tutup 3 detik saat mouse tidak di area menu
    scheduleHide();
  })();
  </script>
  @endif
  @endauth
</body>
</html>

