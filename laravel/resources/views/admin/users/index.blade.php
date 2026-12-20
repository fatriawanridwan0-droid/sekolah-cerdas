@extends('layouts.app')
@section('title', 'Manajemen Pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRASI AKUN</div><h1>Manajemen Pengguna</h1><p>Admin membuat akun admin dan guru. Akun siswa dibuat melalui aktivasi daftar induk.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Buat akun admin / guru</h2><p>Password sementara wajib diganti pada login pertama.</p></div></div>
<form method="post" action="/admin/users" class="form-grid">@csrf
<label>Nomor induk / NIP<input name="identifier" required></label><label>Nama lengkap<input name="full_name" required></label><label>Email<input type="email" name="email"></label><label>Role<select name="role"><option value="teacher">Guru</option><option value="admin">Administrator</option></select></label><label>Password sementara<input type="password" name="password" minlength="10" required></label><div class="form-actions align-end"><button class="btn btn-primary">Buat Pengguna</button></div></form></div>
<div class="panel">
  <div class="panel-head"><div><h2>Daftar pengguna</h2><p>{{ number_format($users->total(), 0, ',', '.') }} akun terdaftar{{ ($q !== '' || $role !== 'all' || $status !== 'all') ? ' sesuai filter' : '' }} &middot; menampilkan {{ $users->firstItem() ?? 0 }}&ndash;{{ $users->lastItem() ?? 0 }}.</p></div></div>
  <form method="get" action="/admin/users" class="toolbar-form filter-bar">
    <label class="grow">Cari nama / nomor induk / email<input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Contoh: GURU001 atau nama guru"></label>
    <label>Role<select name="role"><option value="all" @selected($role === 'all')>Semua role</option><option value="admin" @selected($role === 'admin')>Administrator</option><option value="teacher" @selected($role === 'teacher')>Guru</option><option value="student" @selected($role === 'student')>Siswa</option></select></label>
    <label>Status<select name="status"><option value="all" @selected($status === 'all')>Semua status</option><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option></select></label>
    <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Cari</button><a class="btn btn-ghost btn-sm" href="/admin/users">Reset</a><a class="btn btn-light btn-sm" href="/admin/users/export?{{ http_build_query(request()->only(['q', 'role', 'status'])) }}">Ekspor CSV</a></div>
  </form>
  <div class="table-wrap"><table><thead><tr><th>Nomor induk</th><th>Nama</th><th>Email</th><th>Role</th><th>Kelas</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
  @forelse ($users as $u)
    <tr>
      <td class="mono">{{ $u->identifier }}</td><td><b>{{ $u->full_name }}</b></td><td>{{ $u->email ?? '-' }}</td><td><span class="pill">{{ $u->role }}</span></td><td>{{ $u->class_name ?? '-' }}</td>
      <td><span class="status {{ $u->is_active ? 'status-on' : 'status-off' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
      <td><div class="inline-actions">
        @php($protectedTarget = in_array((int) $u->id, $superAdminIds, true))
        @if ($canImpersonate && ! session('impersonator_id') && $u->id !== auth()->id() && $u->is_active && ! $protectedTarget)
          <form method="post" action="/impersonate/{{ $u->id }}">@csrf<button class="btn btn-ghost btn-xs">Masuk sebagai</button></form>
        @endif
        @if ($canImpersonate || ! $protectedTarget)
        <a class="btn btn-light btn-xs" href="/admin/users/{{ $u->id }}/edit">Edit</a>
        @if ($u->role === 'student')<a class="btn btn-ghost btn-xs" href="/admin/users/{{ $u->id }}/report" target="_blank" rel="noopener">Rapor</a>@endif
        <form method="post" action="/admin/users/{{ $u->id }}/toggle">@csrf<button class="btn btn-light btn-xs">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
        <details><summary class="btn btn-ghost btn-xs">Reset password</summary>
          <form method="post" action="/admin/users/{{ $u->id }}/reset-password" class="inline-actions" onsubmit="return confirm('Simpan password sementara baru untuk pengguna ini?')">@csrf
            <input type="password" name="password" minlength="10" maxlength="100" placeholder="Password sementara baru" required autocomplete="new-password">
            <input type="password" name="password_confirm" minlength="10" maxlength="100" placeholder="Ulangi password" required autocomplete="new-password">
            <button class="btn btn-ghost btn-xs" type="submit">Simpan</button>
          </form>
        </details>
        @endif
      </div></td>
    </tr>
  @empty
    <tr><td colspan="7" class="empty-cell">Tidak ada pengguna yang cocok dengan pencarian/filter.</td></tr>
  @endforelse
  </tbody></table></div>
  @include('partials.pagination', ['paginator' => $users, 'label' => 'akun'])
</div>
@endsection
