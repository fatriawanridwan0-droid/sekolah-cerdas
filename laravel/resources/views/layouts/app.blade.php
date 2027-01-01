<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Portal') &middot; {{ config('app.name') }}</title>
  @php
    $schoolBrand = auth()->check()
      ? \Illuminate\Support\Facades\DB::table('sekolah')->where('is_active', 1)->orderByDesc('id')->first()
      : null;
  @endphp
  <link rel="icon" type="image/webp" href="{{ route('school.favicon') }}{{ $schoolBrand && $schoolBrand->vancion ? '?v=' . basename($schoolBrand->vancion) : '' }}">
  <link rel="shortcut icon" type="image/webp" href="{{ route('school.favicon') }}{{ $schoolBrand && $schoolBrand->vancion ? '?v=' . basename($schoolBrand->vancion) : '' }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/styles.css?v=20261229c">
  @php
    $schoolLevelsList = ['PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];
    $studentLevelCode = null;
    $userOwnLevel = null;
    if (auth()->check()) {
      $authUser = auth()->user();
      if ($authUser->role === 'student' && $authUser->class_id) {
        $userOwnLevel = \Illuminate\Support\Facades\DB::table('classes as c')
          ->join('levels as l', 'l.id', '=', 'c.level_id')
          ->where('c.id', $authUser->class_id)
          ->value('l.code');
      } elseif ($authUser->role === 'teacher') {
        $userOwnLevel = \Illuminate\Support\Facades\DB::table('classes as c')
          ->join('levels as l', 'l.id', '=', 'c.level_id')
          ->where('c.homeroom_teacher_id', $authUser->id)
          ->value('l.code')
          ?: \Illuminate\Support\Facades\DB::table('class_teacher_access as cta')
            ->join('classes as c', 'c.id', '=', 'cta.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->where('cta.teacher_id', $authUser->id)->where('cta.status', 'accepted')
            ->value('l.code');
      }
      $sessionLevel = strtoupper((string) session('view_level', ''));
      $effectiveLevel = in_array($sessionLevel, $schoolLevelsList, true)
        ? $sessionLevel
        : ($userOwnLevel ? strtoupper($userOwnLevel) : null);
    } else {
      $effectiveLevel = null;
    }
    $studentLevelCode = (auth()->check() && auth()->user()->role === 'student') ? $effectiveLevel : null;
    $showStudentBackground = $studentLevelCode && $schoolBrand
      && filled($schoolBrand->background_path)
      && in_array(strtoupper($studentLevelCode), array_map('trim', explode(',', (string) $schoolBrand->background_levels)), true);
    $showSchoolIcon = $schoolBrand
      && filled($schoolBrand->icon)
      && (! filled($schoolBrand->icon_levels) || ($effectiveLevel && in_array(
        strtoupper($effectiveLevel),
        array_map('trim', explode(',', (string) $schoolBrand->icon_levels)),
        true
      )));

    // Konten / gambar per level sekolah yang sesuai level efektif & target tampilan
    $levelContent = null;
    if (auth()->check() && $schoolBrand && $effectiveLevel) {
      $targets = ['semua'];
      if (auth()->user()->role === 'student') { $targets[] = 'siswa'; }
      else { $targets[] = 'guru_staf'; }
      $levelContent = \Illuminate\Support\Facades\DB::table('school_level_contents')
        ->where('sekolah_id', $schoolBrand->id)
        ->where('level_code', strtoupper($effectiveLevel))
        ->where('is_active', 1)
        ->whereIn('display_target', $targets)
        ->orderByDesc('id')
        ->first();
    }
  @endphp
  @if($showStudentBackground)
  <style>
    body.student-bg-enabled::before {
      content: "";
      position: fixed;
      inset: 0;
      background: url("{{ route('school.background') }}") center / cover no-repeat fixed;
      opacity: .22;
      z-index: -1;
      pointer-events: none;
    }
  </style>
  @endif
</head>
<body class="{{ $showStudentBackground ? 'student-bg-enabled' : '' }}">
  <div class="ambient-bg" aria-hidden="true">
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>
  </div>

  <!-- Topbar -->
  @php
    $schoolBrand = auth()->check()
      ? \Illuminate\Support\Facades\DB::table('sekolah')->where('is_active', 1)->orderByDesc('id')->first()
      : null;
  @endphp
  <header class="topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      @auth
        @if(auth()->user()->role === 'teacher')
        <button type="button" class="btn btn-ghost btn-sm" id="sidebarToggle" aria-expanded="true" aria-controls="appSidebar" aria-label="Buka/Tutup menu" title="Menu" style="padding:8px 10px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        @endif
      @endauth
      <a class="brand" href="/">
        @if($showSchoolIcon)
          <img class="brand-mark brand-mark-image" src="{{ route('school.logo', ['v' => $schoolBrand->icon]) }}" alt="" width="42" height="42">
        @else
          <span class="brand-mark">SC</span>
        @endif
        <span class="brand-copy">
          <strong>{{ $schoolBrand->nama_sekolah ?? config('app.name') }}</strong>
          <small>{{ $schoolBrand->lokasi ?? 'Sistem Informasi Akademik dan Kesiswaan' }}</small>
        </span>
      </a>
    </div>
    @if(config('app.debug'))
      <span class="pill pill-amber" title="Debug sistem aktif" style="margin-left:12px;">DEBUG ON</span>
    @endif
    @auth
    @php($u = auth()->user())
    @php($unreadNotifCount = \Illuminate\Support\Facades\DB::table('notifications')->where('user_id', $u->id)->where('is_read', 0)->count())
    @php($personProfile = \Illuminate\Support\Facades\DB::table('person_profiles')->where('user_id', $u->id)->first())
    @php($staffProfile = \Illuminate\Support\Facades\DB::table('staff_profiles')->where('user_id', $u->id)->first())
    @php($studentProfileRow = \Illuminate\Support\Facades\DB::table('student_profiles')->where('user_id', $u->id)->first())
    @php($profilePhone = $personProfile->phone ?? $u->phone)
    @php($isTeacherProfession = $u->role === 'teacher' || \Illuminate\Support\Facades\DB::table('user_professions as up')->join('professions as p', 'p.id', '=', 'up.profession_id')->where('up.user_id', $u->id)->where('up.is_active', 1)->where(function ($query) { $query->where('p.code', 'guru')->orWhereRaw('LOWER(p.name) = ?', ['guru']); })->exists())
    @php($missingProfileFields = array_keys(array_filter([
      'nama' => $u->full_name,
      'email' => $u->email,
      'telepon' => $profilePhone,
      'username' => $u->username,
      'foto profil' => $u->avatar_path,
    ], fn ($value) => blank($value))))
    @php($celebration = \App\Support\IndonesiaCalendar::celebrationFor(now('Asia/Jakarta')))
    @if($missingProfileFields)
      <div class="profile-reminder" id="profileReminder" data-event="{{ $celebration['theme'] ?? 'default' }}" data-profession="{{ $isTeacherProfession ? 'guru' : 'lainnya' }}" aria-label="Pengingat kelengkapan profil">
        <div class="profile-reminder-window">
          <p class="profile-reminder-message" id="profileReminderMessage">
            @if($celebration)
              {{ $celebration['name'] }}: lengkapi profil Anda ({{ implode(', ', $missingProfileFields) }}). Klik nama atau foto profil untuk memperbarui.
            @else
              Lengkapi profil Anda ({{ implode(', ', $missingProfileFields) }}). Klik nama atau foto profil untuk memperbarui.
            @endif
          </p>
        </div>
      </div>
    @endif
    <div class="topbar-right">
      <div class="notif-wrap" id="notifWrap">
        <button type="button" class="notif-bell" aria-label="Notifikasi" id="notifBell" aria-haspopup="true" aria-expanded="false">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 7 3 7H3s3 0 3-7"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
          <span class="notif-badge" id="notifBadge" @if($unreadNotifCount <= 0) style="display:none;" @endif>{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
        </button>
      </div>
      @php($isSuperTopbar = app(\App\Services\Access\PermissionService::class)->isSuperAdmin($u))
      @if($isSuperTopbar)
      <form method="get" action="{{ route('guide.flowchart') }}" title="Lihat menu per role user">
        <select name="role" onchange="this.form.submit()" style="padding:5px 8px;border-radius:8px;border:1px solid var(--border-soft);background:#fff;font-size:12px;">
          <option value="own">Lihat Menu: Saya</option>
          <option value="admin">Menu Admin</option>
          @if($isSuperTopbar)<option value="super_admin">Menu Super Admin</option>@endif
          <option value="teacher">Menu Staf / Guru</option>
          <option value="student">Menu Siswa</option>
        </select>
      </form>
      @endif
      @if($u->role !== 'admin')
      <form method="post" action="{{ route('account.view.level') }}" class="topbar-level-form" title="Pilih level sekolah yang ingin dilihat">
        @csrf
        <label style="margin:0;font-size:12px;display:flex;align-items:center;gap:4px;">
          <span>Level</span>
          <select name="view_level" onchange="this.form.submit()" style="padding:5px 8px;border-radius:8px;border:1px solid var(--border-soft);background:#fff;">
            @foreach($schoolLevelsList as $lv)
              <option value="{{ $lv }}" @selected($effectiveLevel === $lv)>{{ $lv }}</option>
            @endforeach
          </select>
        </label>
      </form>
      @endif
      <button type="button" class="user-chip" id="profileOpenButton" aria-haspopup="dialog" aria-controls="accountProfileDialog" aria-label="Lihat dan edit profil {{ $u->full_name }}">
        @if($u->avatar_path)
          <img class="avatar avatar-image" src="{{ route('account.avatar', ['v' => $u->avatar_path]) }}" alt="" width="34" height="34">
        @else
          <span class="avatar">{{ strtoupper(substr($u->full_name, 0, 1)) }}</span>
        @endif
        @php($displayRole = ($u->role === 'teacher' && ! \Illuminate\Support\Facades\Gate::forUser($u)->allows('teacher.access')) ? (\Illuminate\Support\Facades\DB::table('roles as r')->join('user_roles as ur', 'ur.role_id', '=', 'r.id')->where('ur.user_id', $u->id)->whereIn('r.code', ['pustakawan', 'kepala_perpustakaan'])->value('r.name') ?: 'Staf') : (['admin' => 'Admin', 'teacher' => 'Guru', 'student' => 'Siswa'][$u->role] ?? $u->role))
        <span><b>{{ $u->full_name }}</b><small>{{ $displayRole }}</small></span>
      </button>
      <form method="post" action="/logout">@csrf<button class="btn btn-ghost btn-sm" type="submit">Keluar</button></form>
    </div>
    @endauth
  </header>
  @auth
  @if($levelContent)
  <div class="level-content-banner" style="max-width:1180px;margin:14px auto 0;padding:12px 18px;border:1px solid var(--border-soft);border-radius:14px;background:#fff;display:flex;align-items:center;gap:16px;box-shadow:0 4px 16px rgba(15,23,42,.05);">
    @if($levelContent->image_path)
      <img src="{{ route('admin.sekolah.media', ['file' => basename($levelContent->image_path)]) }}" alt="Konten {{ $levelContent->level_code }}" style="max-height:84px;max-width:220px;border-radius:10px;object-fit:cover;">
    @endif
    <div style="flex:1;">
      <span class="pill pill-blue">{{ $levelContent->level_code }}</span>
      @if($levelContent->title) <b style="margin-left:8px;">{{ $levelContent->title }}</b> @endif
      @if($levelContent->body) <div class="small muted" style="margin-top:4px;">{{ $levelContent->body }}</div> @endif
    </div>
  </div>
  @endif
  @endauth
  @auth
  <dialog class="profile-dialog" id="accountProfileDialog" aria-labelledby="accountProfileTitle">
    <div class="profile-dialog-content">
      <div class="profile-dialog-head">
        <div>
          <h2 id="accountProfileTitle">Profil Saya</h2>
          <p>Seluruh data pribadi, akun, pegawai, dan siswa dapat diperbarui langsung di sini. Data sistem (ID, role sistem, status aktif, log) hanya dapat dilihat.</p>
        </div>
        <button type="button" class="btn btn-ghost btn-sm" id="profileCloseButton" aria-label="Tutup profil">Tutup</button>
      </div>

      <section class="profile-details" aria-labelledby="profileDetailsTitle">
        <h3 id="profileDetailsTitle">Seluruh data akun dan profil</h3>
        <p class="profile-details-note">Kata sandi dan metadata internal sistem tidak ditampilkan.</p>
        <p class="profile-details-status" id="profileDetailsStatus" role="status">Memuat data lengkap...</p>
        <div class="profile-details-content" id="profileDetailsContent" data-url="{{ route('account.profile.details') }}"></div>
      </section>

      @if($errors->profile->any())
        <div class="profile-form-error" role="alert">{{ $errors->profile->first() }}</div>
      @endif

      <form method="post" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="profile-form">
        @csrf
        <div class="profile-form-grid">
          <label>Nomor induk
            <input type="text" name="identifier" value="{{ old('identifier', $u->identifier) }}" maxlength="100">
          </label>
          <label>Nama lengkap
            <input type="text" name="full_name" value="{{ old('full_name', $u->full_name) }}" maxlength="150" autocomplete="name" required>
          </label>
          <label>Username
            <input type="text" name="username" value="{{ old('username', $u->username) }}" maxlength="100" autocomplete="username" required>
          </label>
          <label>Email
            <input type="email" name="email" value="{{ old('email', $u->email) }}" maxlength="190" autocomplete="email">
          </label>
          <label>Telepon
            <input type="tel" name="phone" value="{{ old('phone', $profilePhone) }}" maxlength="30" autocomplete="tel">
          </label>
        </div>

        <div class="profile-form-subheading">
          <h3>Data pribadi</h3>
          <p>Perbarui identitas dan alamat pribadi yang tersimpan di profil Anda.</p>
        </div>
        <div class="profile-form-grid">
          <label>NIK
            <input type="text" name="nik" value="{{ old('nik', $personProfile->nik ?? '') }}" maxlength="30">
          </label>
          <label>Jenis kelamin
            <select name="gender">
              <option value="">Pilih jenis kelamin</option>
              <option value="L" @selected(old('gender', $personProfile->gender ?? '') === 'L')>Laki-laki</option>
              <option value="P" @selected(old('gender', $personProfile->gender ?? '') === 'P')>Perempuan</option>
            </select>
          </label>
          <label>Tempat lahir
            <input type="text" name="birth_place" value="{{ old('birth_place', $personProfile->birth_place ?? '') }}" maxlength="100" autocomplete="address-level2">
          </label>
          <label>Tanggal lahir
            <input type="date" name="birth_date" value="{{ old('birth_date', $personProfile->birth_date ?? '') }}" autocomplete="bday">
          </label>
          <label>Agama
            <input type="text" name="religion" value="{{ old('religion', $personProfile->religion ?? '') }}" maxlength="50">
          </label>
          <label>Kewarganegaraan
            <select name="citizenship">
              <option value="WNI" @selected(old('citizenship', $personProfile->citizenship ?? 'WNI') === 'WNI')>WNI</option>
              <option value="WNA" @selected(old('citizenship', $personProfile->citizenship ?? 'WNI') === 'WNA')>WNA</option>
            </select>
          </label>
          <label>Suku
            <input type="text" name="ethnicity" value="{{ old('ethnicity', $personProfile->ethnicity ?? '') }}" maxlength="50">
          </label>
          <label>Alamat
            <input type="text" name="address" value="{{ old('address', $personProfile->address ?? '') }}" maxlength="255" autocomplete="street-address">
          </label>
          <label>RT
            <input type="text" name="rt" value="{{ old('rt', $personProfile->rt ?? '') }}" maxlength="10">
          </label>
          <label>RW
            <input type="text" name="rw" value="{{ old('rw', $personProfile->rw ?? '') }}" maxlength="10">
          </label>
          <label>Kelurahan/Desa
            <input type="text" name="kelurahan" value="{{ old('kelurahan', $personProfile->kelurahan ?? '') }}" maxlength="100" autocomplete="address-level3">
          </label>
          <label>Kecamatan
            <input type="text" name="kecamatan" value="{{ old('kecamatan', $personProfile->kecamatan ?? '') }}" maxlength="100">
          </label>
          <label>Kabupaten/Kota
            <input type="text" name="kabupaten_kota" value="{{ old('kabupaten_kota', $personProfile->kabupaten_kota ?? '') }}" maxlength="100" autocomplete="address-level2">
          </label>
          <label>Provinsi
            <input type="text" name="provinsi" value="{{ old('provinsi', $personProfile->provinsi ?? '') }}" maxlength="100" autocomplete="address-level1">
          </label>
          <label>Kode pos
            <input type="text" name="postal_code" value="{{ old('postal_code', $personProfile->postal_code ?? '') }}" maxlength="10" autocomplete="postal-code">
          </label>
          <label>Telepon profil pribadi
            <input type="tel" name="person_phone" value="{{ old('person_phone', $personProfile->phone ?? '') }}" maxlength="30">
          </label>
          <label>Catatan profil pribadi
            <input type="text" name="person_notes" value="{{ old('person_notes', $personProfile->notes ?? '') }}" maxlength="255">
          </label>
        </div>

        @if($staffProfile || $u->role === 'teacher')
        <div class="profile-form-subheading">
          <h3>Data guru / pegawai</h3>
          <p>Perbarui data kepegawaian yang tersimpan pada profil Anda.</p>
        </div>
        <div class="profile-form-grid">
          <label>NIP <input type="text" name="nip" value="{{ old('nip', $staffProfile->nip ?? '') }}" maxlength="30"></label>
          <label>NUPTK <input type="text" name="nuptk" value="{{ old('nuptk', $staffProfile->nuptk ?? '') }}" maxlength="30"></label>
          <label>Status kepegawaian
            <select name="staff_category">
              <option value="">Pilih</option>
              @foreach(['pns','pppk','non_asn'] as $opt)
                <option value="{{ $opt }}" @selected(old('staff_category', $staffProfile->staff_category ?? '') === $opt)>{{ strtoupper($opt) }}</option>
              @endforeach
            </select>
          </label>
          <label>Jenis kontrak
            <select name="contract_type">
              <option value="">Pilih</option>
              @foreach(['pppk_penuh','pppk_paruh','honorer','gtt','gty','kontrak_sekolah','magang','relawan','lainnya'] as $opt)
                <option value="{{ $opt }}" @selected(old('contract_type', $staffProfile->contract_type ?? '') === $opt)>{{ $opt }}</option>
              @endforeach
            </select>
          </label>
          <label>TMT <input type="date" name="tmt" value="{{ old('tmt', $staffProfile->tmt ?? '') }}"></label>
          <label>Mulai kontrak <input type="date" name="contract_start" value="{{ old('contract_start', $staffProfile->contract_start ?? '') }}"></label>
          <label>Akhir kontrak <input type="date" name="contract_end" value="{{ old('contract_end', $staffProfile->contract_end ?? '') }}"></label>
          <label>Nomor SK <input type="text" name="sk_number" value="{{ old('sk_number', $staffProfile->sk_number ?? '') }}" maxlength="100"></label>
          <label>Mata pelajaran utama <input type="text" name="main_subject" value="{{ old('main_subject', $staffProfile->main_subject ?? '') }}" maxlength="100"></label>
          <label>Catatan data guru/pegawai <input type="text" name="staff_notes" value="{{ old('staff_notes', $staffProfile->notes ?? '') }}" maxlength="255"></label>
        </div>
        @endif

        @if($studentProfileRow || $u->role === 'student')
        <div class="profile-form-subheading">
          <h3>Data siswa</h3>
          <p>Perbarui data pendaftaran siswa yang tersimpan pada profil Anda.</p>
        </div>
        <div class="profile-form-grid">
          <label>NISN <input type="text" name="nisn" value="{{ old('nisn', $studentProfileRow->nisn ?? '') }}" maxlength="30"></label>
          <label>NIS/NISN alternatif <input type="text" name="nis_nisn" value="{{ old('nis_nisn', $studentProfileRow->nis_nisn ?? '') }}" maxlength="30"></label>
          <label>Tahun masuk <input type="number" name="entry_year" value="{{ old('entry_year', $studentProfileRow->entry_year ?? '') }}" min="1900" max="2100"></label>
          <label>Status siswa <input type="text" name="student_status" value="{{ old('student_status', $studentProfileRow->status ?? '') }}" maxlength="30"></label>
          <label>Asal sekolah <input type="text" name="origin_school" value="{{ old('origin_school', $studentProfileRow->origin_school ?? '') }}" maxlength="150"></label>
          <label>Catatan data siswa <input type="text" name="student_notes" value="{{ old('student_notes', $studentProfileRow->notes ?? '') }}" maxlength="255"></label>
        </div>
        @endif

        <div class="profile-photo-row">
          <div class="profile-avatar-preview">
            <span id="profileAvatarPlaceholder" @if($u->avatar_path) hidden @endif>{{ strtoupper(substr($u->full_name, 0, 1)) }}</span>
            <img id="profileAvatarPreview" @if(!$u->avatar_path) hidden @endif src="{{ $u->avatar_path ? route('account.avatar', ['v' => $u->avatar_path]) : '' }}" alt="Pratinjau foto profil" width="96" height="96">
          </div>
          <div>
            <label for="profileAvatarInput">Foto profil</label>
            <input type="file" id="profileAvatarInput" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp,image/bmp" aria-describedby="profileAvatarHelp">
            <small id="profileAvatarHelp">Gambar JPEG, PNG, GIF, WebP, atau BMP; maks. 5 MB. Foto akan dikompres ke WebP saat disimpan.</small>
          </div>
        </div>

        <div class="profile-signature-row">
          <div>
            <label for="profileSignatureCanvas">Tanda tangan</label>
            <canvas id="profileSignatureCanvas" width="600" height="180" aria-label="Area tanda tangan" style="width:100%;max-width:600px;height:180px;border:1px solid #cbd5e1;border-radius:12px;background:#fff;touch-action:none;"></canvas>
            <input type="hidden" name="signature_data" id="profileSignatureData">
            <input type="hidden" name="signature_delete" id="profileSignatureDelete" value="0">
            <div style="display:flex;gap:8px;margin-top:8px;">
              <button type="button" class="btn btn-light btn-sm" id="profileSignatureClear">Hapus tanda tangan</button>
            </div>
            <small>Gambar tanda tangan ulang jika ingin memperbarui. Tanda tangan akan disimpan sebagai WebP.</small>
          </div>
        </div>

        <div class="profile-form-actions">
          <button type="submit" class="btn btn-primary">Simpan Profil</button>
          <button type="button" class="btn btn-ghost" id="profileCancelButton">Batal</button>
        </div>
      </form>
    </div>
  </dialog>
  @endauth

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
          <a class="nav-link {{ request()->is('admin/alp-downloads*') ? 'active' : '' }}" href="/admin/alp-downloads"><span>Download ALP</span></a>
        @endif
        @if(app(\App\Services\Access\PermissionService::class)->isSuperAdmin(auth()->user())
          || auth()->user()->can('alp.registration.siswa.approve')
          || auth()->user()->can('alp.registration.staff_guru.approve')
          || auth()->user()->can('alp.registration.admin.approve')
          || auth()->user()->can('alp.registration.orang_tua.approve'))
          <a class="nav-link {{ request()->is('alp-registration-requests*') ? 'active' : '' }}" href="/alp-registration-requests"><span>Penerimaan Pendaftaran ALP</span></a>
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
      <a class="nav-link" href="{{ route('guide.flowchart') }}"><span>Flowchart Sistem</span></a>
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
  <script>
  (function(){
    var trigger = document.getElementById('profileOpenButton');
    var dialog = document.getElementById('accountProfileDialog');
    var closeButton = document.getElementById('profileCloseButton');
    var cancelButton = document.getElementById('profileCancelButton');
    if (trigger && dialog) {
      trigger.addEventListener('click', function(){ dialog.showModal(); });
      [closeButton, cancelButton].forEach(function(button){
        if (button) button.addEventListener('click', function(){ dialog.close(); });
      });

      var fileInput = document.getElementById('profileAvatarInput');
      var preview = document.getElementById('profileAvatarPreview');
      var placeholder = document.getElementById('profileAvatarPlaceholder');
      var signatureCanvas = document.getElementById('profileSignatureCanvas');
      var signatureContext = signatureCanvas ? signatureCanvas.getContext('2d') : null;
      var signatureData = document.getElementById('profileSignatureData');
      var signatureDelete = document.getElementById('profileSignatureDelete');
      var signatureClear = document.getElementById('profileSignatureClear');
      var signatureDrawing = false;
      var signatureHasStroke = false;
      var signatureLastPoint = null;

      if (signatureCanvas && signatureContext) {
        signatureContext.lineWidth = 3;
        signatureContext.lineCap = 'round';
        signatureContext.lineJoin = 'round';
        signatureContext.strokeStyle = '#0f172a';

        var signatureImage = new Image();
        signatureImage.onload = function() {
          signatureContext.drawImage(signatureImage, 0, 0, signatureCanvas.width, signatureCanvas.height);
        };
        signatureImage.src = '{{ route('account.signature') }}';

        function signaturePoint(event) {
          var rect = signatureCanvas.getBoundingClientRect();
          return {
            x: (event.clientX - rect.left) * (signatureCanvas.width / rect.width),
            y: (event.clientY - rect.top) * (signatureCanvas.height / rect.height)
          };
        }

        signatureCanvas.addEventListener('pointerdown', function(event) {
          signatureDrawing = true;
          signatureHasStroke = true;
          signatureDelete.value = '0';
          signatureLastPoint = signaturePoint(event);
          signatureCanvas.setPointerCapture(event.pointerId);
        });
        signatureCanvas.addEventListener('pointermove', function(event) {
          if (!signatureDrawing) return;
          var point = signaturePoint(event);
          signatureContext.beginPath();
          signatureContext.moveTo(signatureLastPoint.x, signatureLastPoint.y);
          signatureContext.lineTo(point.x, point.y);
          signatureContext.stroke();
          signatureLastPoint = point;
        });
        function stopSignature(event) {
          if (!signatureDrawing) return;
          signatureDrawing = false;
          signatureLastPoint = null;
          if (event && signatureCanvas.hasPointerCapture(event.pointerId)) {
            signatureCanvas.releasePointerCapture(event.pointerId);
          }
        }
        signatureCanvas.addEventListener('pointerup', stopSignature);
        signatureCanvas.addEventListener('pointercancel', stopSignature);
        signatureClear.addEventListener('click', function() {
          signatureContext.clearRect(0, 0, signatureCanvas.width, signatureCanvas.height);
          signatureData.value = '';
          signatureDelete.value = '1';
          signatureHasStroke = false;
        });

        var profileForm = document.querySelector('.profile-form');
        if (profileForm) {
          profileForm.addEventListener('submit', function() {
            if (signatureHasStroke) {
              signatureData.value = signatureCanvas.toDataURL('image/webp', 0.85);
            }
          });
        }
      }
      var initialPreview = preview ? preview.getAttribute('src') : '';
      var previewWasHidden = preview ? preview.hidden : true;
      var objectUrl = null;
      if (fileInput && preview && placeholder) {
        fileInput.addEventListener('change', function(){
          var file = fileInput.files && fileInput.files[0];
          if (!file) return;
          if (objectUrl) URL.revokeObjectURL(objectUrl);
          objectUrl = URL.createObjectURL(file);
          preview.src = objectUrl;
          preview.hidden = false;
          placeholder.hidden = true;
        });
        dialog.addEventListener('close', function(){
          if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
          }
          preview.src = initialPreview;
          preview.hidden = previewWasHidden;
          placeholder.hidden = !previewWasHidden;
          fileInput.value = '';
        });
      }

      @if($errors->profile->any())
        dialog.showModal();
      @endif
    }

    var reminder = document.getElementById('profileReminder');
    var message = document.getElementById('profileReminderMessage');
    if (trigger && dialog) {
      var detailsStatus = document.getElementById('profileDetailsStatus');
      var detailsContent = document.getElementById('profileDetailsContent');
      var detailsLoaded = false;

      function renderProfileDetails(sections) {
        detailsContent.replaceChildren();
        sections.forEach(function(sectionData){
          var section = document.createElement('section');
          section.className = 'profile-detail-section';
          var heading = document.createElement('h4');
          heading.textContent = sectionData.title;
          var list = document.createElement('dl');
          list.className = 'profile-detail-list';
          sectionData.fields.forEach(function(fieldData){
            var item = document.createElement('div');
            var term = document.createElement('dt');
            var value = document.createElement('dd');
            term.textContent = fieldData.label;
            value.textContent = fieldData.value;
            item.append(term, value);
            list.append(item);
          });
          section.append(heading, list);
          detailsContent.append(section);
        });
        detailsStatus.textContent = '';
      }

      function loadProfileDetails() {
        if (!detailsContent || detailsLoaded) return;
        detailsStatus.textContent = 'Memuat data lengkap...';
        fetch(detailsContent.getAttribute('data-url'), {
          headers: { 'Accept': 'application/json' }
        }).then(function(response){
          if (!response.ok) throw new Error('HTTP ' + response.status);
          return response.json();
        }).then(function(payload){
          if (!Array.isArray(payload.sections)) throw new Error('Respons data profil tidak valid.');
          renderProfileDetails(payload.sections);
          detailsLoaded = true;
        }).catch(function(error){
          console.error('Gagal memuat data profil.', error);
          detailsStatus.textContent = 'Data lengkap gagal dimuat. Periksa koneksi lalu coba lagi.';
          var retry = document.createElement('button');
          retry.type = 'button';
          retry.className = 'btn btn-ghost btn-sm';
          retry.textContent = 'Coba lagi';
          retry.addEventListener('click', loadProfileDetails, { once: true });
          detailsContent.replaceChildren(retry);
        });
      }

      trigger.addEventListener('click', loadProfileDetails);
      if (dialog.open) loadProfileDetails();
    }

    if (!reminder || !message) return;

    var motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    var animation = null;
    var hideTimer = null;
    function hideReminder() {
      reminder.hidden = true;
    }
    function showReminderOnce() {
      if (reminder.hidden) return;
      if (animation) animation.cancel();
      if (hideTimer) window.clearTimeout(hideTimer);
      if (motionPreference.matches) {
        message.style.transform = 'none';
        hideTimer = window.setTimeout(hideReminder, 10000);
        return;
      }
      animation = message.animate(
        [{ transform: 'translateX(100%)' }, { transform: 'translateX(-100%)' }],
        { duration: 10000, easing: 'linear' }
      );
      animation.addEventListener('finish', hideReminder, { once: true });
    }
    showReminderOnce();
    motionPreference.addEventListener('change', function(){
      showReminderOnce();
    });
  })();
  </script>
  @endauth
</body>
</html>

