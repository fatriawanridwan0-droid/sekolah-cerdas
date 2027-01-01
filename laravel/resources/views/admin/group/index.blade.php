@extends('layouts.app')
@section('title', 'Grup Akses')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">AKSES MENU</div>
    <h1>Grup Akses</h1>
    <p>Klik menu untuk melihat daftar user yang memiliki akses, mencari/filter, menghapus akses beberapa user, atau menambahkan user baru (multi-select). Untuk mengatur menu per grup, gunakan panel Daftar Grup di bawah.</p>
  </div>
  <a href="{{ route('admin.group.create') }}" class="btn btn-primary">+ Tambah Grup</a>
</div>

<nav class="panel" aria-label="Navigasi administrasi pengguna" style="padding:12px 16px;margin-bottom:16px;">
  <div style="display:flex;flex-wrap:wrap;gap:8px;">
    <a class="btn btn-light btn-sm" href="/admin/users">User</a>
    <a class="btn btn-primary btn-sm" href="/admin/group">Grup</a>
    @can('system.roles.manage')
      <a class="btn btn-light btn-sm" href="/admin/roles">Roll User</a>
    @endcan
  </div>
</nav>

<div class="panel">
  <div class="panel-head">
    <div><h2>Akses Jenjang per User</h2><p>Tetapkan jenjang yang boleh dikelola user. Staf pusat dapat diberi akses semua jenjang.</p></div>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Nama User</th><th>Role Akun</th><th>Jenjang Aktif</th><th>Akses</th></tr>
      </thead>
      <tbody>
        @forelse($accessUsers as $accessUser)
          @php
            $accessRows = $levelAccess->get($accessUser->id, collect());
            $hasAllLevels = $accessRows->contains(fn ($row) => (bool) $row->all_levels);
            $assignedIds = $accessRows->pluck('level_id')->filter()->map(fn ($id) => (int) $id)->all();
            $accessType = $accessRows->first()?->access_type ?? 'staff';
          @endphp
          <tr>
            <td><strong>{{ $accessUser->full_name }}</strong><span class="table-sub">{{ $accessUser->identifier }}</span></td>
            <td>{{ $accessUser->role }}</td>
            <td>
              @if($hasAllLevels)
                <span class="pill pill-blue">Semua Jenjang</span>
              @else
                {{ $accessRows->pluck('code')->implode(', ') ?: '-' }}
              @endif
            </td>
            <td>
              <form method="POST" action="{{ route('admin.group.user.level-access.sync', $accessUser->id) }}">
                @csrf
                <input type="hidden" name="all_levels" value="0">
                <select name="access_type" aria-label="Jenis akses">
                  <option value="staff" @selected($accessType === 'staff')>Staf</option>
                  <option value="unit_admin" @selected($accessType === 'unit_admin')>Admin Unit</option>
                  <option value="teacher" @selected($accessType === 'teacher')>Guru</option>
                </select>
                <label style="display:inline-flex;gap:6px;align-items:center;margin-left:8px;">
                  <input type="checkbox" name="all_levels" value="1" {{ $hasAllLevels ? 'checked' : '' }}>
                  Semua jenjang
                </label>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin:6px 0;">
                  @foreach($levels as $level)
                    <label style="display:inline-flex;gap:4px;align-items:center;margin:0;">
                      <input type="checkbox" name="level_ids[]" value="{{ $level->id }}" {{ in_array((int) $level->id, $assignedIds, true) ? 'checked' : '' }}>
                      {{ $level->code }}
                    </label>
                  @endforeach
                </div>
                <button type="submit" class="btn btn-light btn-sm">Simpan Jenjang</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="empty-cell">Belum ada user aktif.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ============ MENU INDIVIDUAL (tampil di awal saat klik Grup) ============ --}}
<div class="panel">
  <div class="panel-head">
    <div><h2>Menu Individual</h2><p>Klik salah satu menu untuk menampilkan tabel nama user yang memiliki akses.</p></div>
    <span class="pill pill-blue">{{ $menus->count() }} menu</span>
  </div>
  <div class="user-menu-access-list">
    @forelse ($menus as $menu)
      <a href="{{ route('admin.group', ['menu_id' => $menu->id]) }}"
         class="user-menu-access-item {{ $menu->required_level ? 'user-menu-access-protected' : '' }} {{ $selectedMenu && (int) $selectedMenu->id === (int) $menu->id ? 'is-selected' : '' }}"
         style="text-decoration:none;color:inherit;cursor:pointer;">
        <span><strong>{{ $menu->label }}</strong><code>{{ $menu->key_code }}</code></span>
        @if($menu->required_level)
          <span class="pill pill-amber">{{ $menu->required_level === 'super_admin' ? 'Hanya Super Admin' : 'Hanya Admin / Super Admin' }}</span>
        @else
          <span class="pill pill-blue">Bisa diatur grup</span>
        @endif
      </a>
    @empty
      <p class="muted">Belum ada master menu aktif.</p>
    @endforelse
  </div>
</div>

{{-- ============ USER YANG MEMILIKI AKSES + FILTER + HAPUS + TAMBAH ============ --}}
@if($selectedMenu)
<div class="panel" id="menu-access-detail">
  <div class="panel-head">
    <div>
      <h2>User dengan akses: {{ $selectedMenu->label }}</h2>
      <p><code>{{ $selectedMenu->key_code }}</code> Â· {{ count($menuUsers) }} user memiliki akses (sumber: Level / Role, Grup, atau Individual).</p>
    </div>
    <a href="{{ route('admin.group') }}" class="btn btn-light btn-sm">Tutup</a>
  </div>

  {{-- Pencarian & filter --}}
  <div class="toolbar-form" style="margin-bottom:14px;">
    <label class="grow">Cari nama / identitas
      <input type="search" id="access-search" placeholder="Ketik nama atau identitasâ€¦" autocomplete="off">
    </label>
    <label>Level akun
      <select id="access-level">
        <option value="">Semua level</option>
        @foreach(['admin' => 'Admin', 'teacher' => 'Guru', 'student' => 'Siswa'] as $code => $label)
          <option value="{{ $code }}">{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <label>Profesi / Role
      <select id="access-profesi">
        <option value="">Semua profesi</option>
        @foreach($professions as $p)
          <option value="{{ $p->code }}">{{ $p->name }}</option>
        @endforeach
      </select>
    </label>
    <label>Jenjang
      <select id="access-jenjang">
        <option value="">Semua jenjang</option>
        @foreach($levels as $l)
          <option value="{{ $l->id }}">{{ $l->code }} Â· {{ $l->name }}</option>
        @endforeach
      </select>
    </label>
    <label>Kelas
      <select id="access-class">
        <option value="">Semua kelas</option>
        @foreach($classes as $c)
          <option value="{{ $c->id }}" data-level-id="{{ $c->level_id }}">{{ $c->name }}</option>
        @endforeach
      </select>
    </label>
    <button type="button" class="btn btn-light" id="access-reset">Reset</button>
  </div>
  <p class="small muted" id="access-filter-status" aria-live="polite" style="margin:0 0 12px;"></p>

  {{-- Tabel user + checkbox hapus massal --}}
  <form method="POST" action="{{ route('admin.group.menu.users.revoke', $selectedMenu->id) }}" id="revoke-form">
    @csrf
    <div class="table-wrap"><table class="table">
      <thead>
        <tr>
          <th scope="col" style="width:42px;"><input type="checkbox" id="revoke-all" title="Tandai semua user yang tampil"></th>
          <th scope="col">No</th>
          <th scope="col">Nama User</th>
          <th scope="col">Identitas</th>
          <th scope="col">Role Akun</th>
          <th scope="col">Sumber Akses</th>
        </tr>
      </thead>
      <tbody>
        @forelse($menuUsers as $i => $row)
          <tr
            data-name="{{ mb_strtolower($row['user']->full_name . ' ' . $row['user']->identifier) }}"
            data-level="{{ $row['user']->role }}"
            data-profesi="{{ $row['profesi'] }}"
            data-jenjang="{{ implode(',', $row['level_ids']) }}"
            data-class="{{ implode(',', $row['class_ids']) }}">
            <td><input type="checkbox" class="revoke-check" name="revoke_user_ids[]" value="{{ $row['user']->id }}"></td>
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $row['user']->full_name }}</strong></td>
            <td class="mono">{{ $row['user']->identifier }}</td>
            <td><span class="pill pill-blue">{{ $row['user']->role }}</span></td>
            <td><span class="pill {{ $row['source'] === 'Individual' ? 'pill-green' : 'pill-amber' }}">{{ $row['source'] }}</span></td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty-cell">Belum ada user yang memiliki akses ke menu ini.</td></tr>
        @endforelse
      </tbody>
    </table></div>
    <div class="form-actions" style="margin-top:10px;">
      <button type="submit" class="btn btn-danger btn-sm" id="revoke-submit" disabled>Hapus akses terpilih (0)</button>
      <span class="small muted">Centang satu atau beberapa user, lalu klik hapus untuk mencabut akses menu ini sekaligus.</span>
    </div>
  </form>

  {{-- Tambah user: search minimal 3 huruf, awal kosong, multi-select --}}
  <form method="POST" action="{{ route('admin.group.menu.users.sync', $selectedMenu->id) }}" style="margin-top:22px;border-top:1px solid var(--border-soft);padding-top:18px;">
    @csrf
    <div id="add-user-hidden"></div>
    <div class="form-grid">
      <label class="grow">Tambah user â€” cari nama / identitas (minimal 3 huruf)
        <input type="search" id="add-user-search" placeholder="Contoh: Budi atau GUR001" autocomplete="off">
      </label>
    </div>
    <div id="add-user-selected" class="small muted" style="margin-top:8px;">Belum ada user dipilih.</div>
    <div id="add-user-results" class="user-menu-access-list" style="margin-top:10px;grid-template-columns:1fr;">
      <p class="small muted">Ketik minimal 3 huruf untuk menampilkan nama user yang cocok.</p>
    </div>
    <div class="form-actions" style="margin-top:12px;">
      <button type="submit" class="btn btn-primary btn-sm" id="add-user-submit" disabled>Tambahkan ke Menu Ini</button>
      <span class="small muted">Boleh memilih beberapa user sekaligus dari hasil pencarian.</span>
    </div>
  </form>
</div>
@endif

@if($isSuperAdmin)
<div class="panel">
  <div class="panel-head">
    <div><h2>Akses Menu per User</h2><p>Menampilkan 10 user per halaman. Pilih kode user untuk menyaring, lalu klik Atur Menu.</p></div>
    <form method="get" action="{{ route('admin.group') }}" class="toolbar-form" style="margin:0;">
      @if($selectedMenu)<input type="hidden" name="menu_id" value="{{ $selectedMenu->id }}">@endif
      <label>Kode user
        <select name="group_code" onchange="this.form.submit()">
          <option value="">Semua kode (5)</option>
          @foreach($groupCodes as $gc)
            <option value="{{ $gc->code }}" @selected($groupCode === $gc->code)>{{ $gc->code }} â€” {{ $gc->nama }}</option>
          @endforeach
        </select>
      </label>
      @if($groupCode)<a href="{{ route('admin.group', array_filter(['menu_id' => $selectedMenu->id ?? null])) }}" class="btn btn-light">Reset</a>@endif
    </form>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th scope="col">No</th><th scope="col">Nama User</th><th scope="col">Identitas</th><th scope="col">Role Akun</th><th scope="col">Aksi</th></tr>
      </thead>
      <tbody>
        @forelse ($accessUsers as $index => $user)
          <tr>
            <td>{{ $accessUsers->firstItem() + $index }}</td>
            <td><strong>{{ $user->full_name }}</strong></td>
            <td class="mono">{{ $user->identifier }}</td>
            <td><span class="pill pill-amber">{{ $user->role }}</span></td>
            <td><a href="{{ route('admin.group.user.menus', $user->id) }}" class="btn btn-primary btn-xs">Atur Menu</a></td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty-cell">Belum ada user aktif untuk kode ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $accessUsers, 'label' => 'user'])
</div>

<div class="panel">
  <div class="panel-head">
    <div><h2>Daftar Grup</h2><p>{{ $groups->total() }} grup Â· khusus Super Admin.</p></div>
  </div>
  <div class="table-wrap"><table class="table">
    <thead>
      <tr>
        <th>No</th>
        <th>Kode</th>
        <th>Nama Grup</th>
        <th>Level</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($groups as $index => $g)
      <tr>
        <td>{{ $groups->firstItem() ? $groups->firstItem() + $index : $index + 1 }}</td>
        <td class="mono">{{ $g->code ?? '-' }}</td>
        <td>{{ $g->nama }}</td>
        <td><span class="pill {{ $g->group_level === 'admin' ? 'pill-amber' : 'pill-blue' }}">{{ $g->group_level ?? 'user_biasa' }}</span></td>
        <td>
          <div class="table-actions">
            <a href="{{ route('admin.group.menus', $g->id) }}" class="btn btn-primary btn-xs">Atur Menu</a>
            <a href="{{ route('admin.group.edit', $g->id) }}" class="btn btn-ghost btn-xs">Edit</a>
            <form action="{{ route('admin.group.destroy', $g->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin menghapus grup ini?')">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
      @empty
      <tr><td colspan="5" class="empty-cell">Belum ada grup.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  @include('partials.pagination', ['paginator' => $groups, 'label' => 'grup'])
</div>
@endif
@endsection
@if($selectedMenu)
@push('scripts')
<script>
(function () {
  // ---------- FILTER TABEL USER BERAKSES ----------
  var search = document.getElementById('access-search');
  var levelSel = document.getElementById('access-level');
  var profSel = document.getElementById('access-profesi');
  var jenjangSel = document.getElementById('access-jenjang');
  var classSel = document.getElementById('access-class');
  var resetBtn = document.getElementById('access-reset');
  var statusEl = document.getElementById('access-filter-status');
  var allBox = document.getElementById('revoke-all');
  var revokeBtn = document.getElementById('revoke-submit');
  if (!search) return;

  var table = document.querySelector('#menu-access-detail table.table');
  var rows = table ? Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-name]')) : [];
  var checks = rows.map(function (r) { return r.querySelector('.revoke-check'); }).filter(Boolean);

  function tokens(v) {
    return v.toLowerCase().split(/[\s,]+/).map(function (t) { return t.trim(); }).filter(Boolean);
  }
  function vals(s) { return (s || '').split(',').filter(Boolean); }

  function syncSelectAll() {
    var vis = checks.filter(function (c) { return !c.closest('tr').classList.contains('is-hidden'); });
    var selected = checks.filter(function (c) { return c.checked; }).length;
    allBox.checked = vis.length > 0 && vis.every(function (c) { return c.checked; });
    allBox.indeterminate = vis.some(function (c) { return c.checked; }) && !allBox.checked;
    revokeBtn.textContent = 'Hapus akses terpilih (' + selected + ')';
    revokeBtn.disabled = selected === 0;
  }

  function syncClassOptions() {
    var j = jenjangSel.value;
    Array.prototype.slice.call(classSel.options).forEach(function (opt) {
      if (!opt.value) return;
      opt.hidden = !!j && opt.getAttribute('data-level-id') !== j;
    });
    if (j && classSel.options[classSel.selectedIndex] && classSel.options[classSel.selectedIndex].hidden) {
      classSel.value = '';
    }
  }

  function applyFilter() {
    var toks = tokens(search.value);
    var lvl = levelSel.value, prof = profSel.value, jenj = jenjangSel.value, cls = classSel.value;
    var shown = 0;
    rows.forEach(function (r) {
      var hay = r.getAttribute('data-name') || '';
      var ok = (toks.length === 0 || toks.some(function (t) { return hay.indexOf(t) !== -1; }))
        && (!lvl || r.getAttribute('data-level') === lvl)
        && (!prof || vals(r.getAttribute('data-profesi')).indexOf(prof) !== -1)
        && (!jenj || vals(r.getAttribute('data-jenjang')).indexOf(jenj) !== -1)
        && (!cls || vals(r.getAttribute('data-class')).indexOf(cls) !== -1);
      r.classList.toggle('is-hidden', !ok);
      if (ok) shown++;
    });
    statusEl.textContent = 'Menampilkan ' + shown + ' dari ' + rows.length + ' user.';
    syncSelectAll();
  }

  search.addEventListener('input', applyFilter);
  [levelSel, profSel, jenjangSel, classSel].forEach(function (el) {
    el.addEventListener('change', function () { syncClassOptions(); applyFilter(); });
  });
  resetBtn.addEventListener('click', function () {
    search.value = '';
    levelSel.value = ''; profSel.value = ''; jenjangSel.value = ''; classSel.value = '';
    syncClassOptions();
    applyFilter();
  });
  allBox.addEventListener('change', function () {
    checks.forEach(function (c) {
      if (!c.closest('tr').classList.contains('is-hidden')) c.checked = allBox.checked;
    });
    syncSelectAll();
  });
  checks.forEach(function (c) { c.addEventListener('change', syncSelectAll); });

  document.getElementById('revoke-form').addEventListener('submit', function (e) {
    var n = checks.filter(function (c) { return c.checked; }).length;
    if (!n || !confirm('Cabut akses menu ini untuk ' + n + ' user?')) e.preventDefault();
  });

  syncClassOptions();
  applyFilter();

  // ---------- TAMBAH USER: SEARCH MIN 3 HURUF, MULTI-SELECT ----------
  var addSearch = document.getElementById('add-user-search');
  var addResults = document.getElementById('add-user-results');
  var addSelected = document.getElementById('add-user-selected');
  var addHidden = document.getElementById('add-user-hidden');
  var addSubmit = document.getElementById('add-user-submit');
  var searchUrl = @json(route('admin.group.menu.users.search', $selectedMenu->id));
  var chosen = new Map();
  var timer = null;

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    });
  }
  function syncChosen() {
    addHidden.innerHTML = Array.from(chosen.keys()).map(function (id) {
      return '<input type="hidden" name="user_ids[]" value="' + esc(id) + '">';
    }).join('');
    addSubmit.disabled = chosen.size === 0;
    addSelected.textContent = chosen.size ? chosen.size + ' user dipilih untuk ditambahkan.' : 'Belum ada user dipilih.';
  }
  function renderResults(items) {
    if (!items || !items.length) {
      addResults.innerHTML = '<p class="small muted">Tidak ada user cocok yang belum memiliki akses.</p>';
      return;
    }
    addResults.innerHTML = items.map(function (u) {
      return '<label class="user-menu-access-item"><input type="checkbox" class="add-user-check" value="' + esc(u.id) + '"'
        + (chosen.has(String(u.id)) ? ' checked' : '') + '>'
        + '<span><strong>' + esc(u.full_name) + '</strong><code>' + esc(u.identifier) + ' â€” ' + esc(u.role) + '</code></span></label>';
    }).join('');
    Array.prototype.slice.call(addResults.querySelectorAll('.add-user-check')).forEach(function (cb) {
      cb.addEventListener('change', function () {
        if (cb.checked) {
          var span = cb.parentElement.querySelector('span');
          chosen.set(cb.value, span ? span.innerText.trim() : cb.value);
        } else {
          chosen.delete(cb.value);
        }
        syncChosen();
      });
    });
  }

  addSearch.addEventListener('input', function () {
    var q = addSearch.value.trim();
    clearTimeout(timer);
    if (q.length < 3) {
      addResults.innerHTML = '<p class="small muted">Ketik minimal 3 huruf untuk menampilkan nama user yang cocok.</p>';
      return;
    }
    timer = setTimeout(function () {
      addResults.innerHTML = '<p class="small muted">Mencariâ€¦</p>';
      fetch(searchUrl + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) { renderResults(data.items || []); })
        .catch(function () { addResults.innerHTML = '<p class="small muted">Gagal mencari user. Coba lagi.</p>'; });
    }, 250);
  });
  syncChosen();
})();
</script>
@endpush
@endif

