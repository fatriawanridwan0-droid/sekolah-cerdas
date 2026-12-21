@extends('layouts.app')
@section('title', 'Profesi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PENGATURAN AKUN</div><h1>Profesi</h1><p>Profesi adalah jenis pekerjaan (guru, bendahara, pustakawan, dan sebagainya) dan hanya untuk pencatatan. Hak akses diatur lewat <b>Role</b>. Menambah profesi tidak membuat akun baru.</p></div></div>
<div class="panel"><h2>Tambah profesi</h2><form method="post" action="/admin/professions" class="form-grid">@csrf
<label>Nama profesi<input name="name" required minlength="2" maxlength="100"></label>
<label>Keterangan<input name="description" maxlength="255" placeholder="opsional"></label>
<div class="form-actions align-end"><button class="btn btn-primary">Simpan</button></div></form></div>
<div class="panel"><h2>Daftar profesi</h2><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Kode</th><th>Pengguna aktif</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse ($professions as $p)
  <tr><td><b>{{ $p->name }}</b>@if ($p->description)<br><span class="small muted">{{ $p->description }}</span>@endif</td>
  <td class="mono">{{ $p->code }}</td><td>{{ $p->user_count }}</td>
  <td>{{ $p->is_system ? 'Bawaan' : 'Buatan sendiri' }}</td>
  <td><span class="status {{ $p->is_active ? 'status-on' : 'status-off' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
  <td><div class="inline-actions"><a class="btn btn-light btn-xs" href="/admin/professions/{{ $p->id }}/edit">Edit</a>
  @unless ($p->is_system)
  <form method="post" action="/admin/professions/{{ $p->id }}/delete" onsubmit="return confirm('Hapus profesi ini? Hanya berhasil jika belum pernah dipakai.')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form>
  @endunless
  </div></td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada profesi.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
