@extends('layouts.app')
@section('title', 'Role & Permission')
@section('content')
<div class="page-heading"><div><div class="eyebrow">OTORISASI</div><h1>Role &amp; Permission</h1><p>Kelola role dinamis dan permission masing-masing. Super Admin dan Admin Sekolah otomatis memiliki seluruh modul (Admin Sekolah tanpa kewenangan sistem inti).</p></div></div>
<nav class="panel" aria-label="Navigasi administrasi pengguna" style="padding:12px 16px;margin-bottom:16px;">
  <div style="display:flex;flex-wrap:wrap;gap:8px;">
    <a class="btn btn-light btn-sm" href="/admin/users">User</a>
    @can('group.view')
      <a class="btn btn-light btn-sm" href="/admin/group">Grup</a>
    @endcan
    <a class="btn btn-primary btn-sm" href="/admin/roles">Roll User</a>
  </div>
</nav>
<div class="panel"><h2>Tambah role</h2><form method="post" action="/admin/roles" class="form-grid">@csrf
<label>Kode role<input name="code" required placeholder="contoh: wakil_kepala_sekolah" pattern="[a-z0-9_]+" title="Huruf kecil, angka, dan garis bawah"></label>
<label>Nama role<input name="name" required maxlength="100"></label>
<label>Data scope<select name="data_scope"><option value="school">school - satu sekolah</option><option value="assigned">assigned - kelas/mapel ditugaskan</option><option value="own">own - data sendiri</option><option value="children">children - anak terverifikasi (belum aktif)</option><option value="position">position - jabatan (belum ada data)</option></select></label>
<div class="form-actions align-end"><button class="btn btn-primary">Buat Role</button></div></form></div>
<div class="panel"><div class="panel-head"><div><h2>Daftar role</h2><p>{{ $roles->count() }} role terdaftar.</p></div></div><div class="table-wrap"><table><thead><tr><th>Role</th><th>Kode</th><th>Scope</th><th>Pengguna</th><th>Permission</th><th>Sistem</th><th>Aksi</th></tr></thead><tbody>
@foreach ($roles as $r)
  <tr><td><b>{{ $r->name }}</b></td><td class="mono">{{ $r->code }}</td><td>{{ $r->data_scope }}</td><td>{{ $r->user_count }}</td><td>{{ $r->permission_count }}</td>
  <td>{!! $r->is_system ? '<span class="pill pill-blue">Sistem</span>' : '<span class="pill">Custom</span>' !!}</td>
  <td><div class="inline-actions"><a class="btn btn-light btn-xs" href="/admin/roles/{{ $r->id }}/edit">Edit</a>
  @if (! $r->is_system && (int) $r->user_count === 0)
    <form method="post" action="/admin/roles/{{ $r->id }}/delete" onsubmit="return confirm('Hapus role ini?')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form>
  @endif
  </div></td></tr>
@endforeach
</tbody></table></div></div>
@endsection
