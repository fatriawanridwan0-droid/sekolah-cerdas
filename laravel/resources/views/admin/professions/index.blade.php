@extends('layouts.app')
@section('title', 'Profesi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">MASTER DATA</div><h1>Profesi</h1><p>Profesi adalah jenis keahlian/pekerjaan (guru, pustakawan, bendahara). Berbeda dari role yang mengatur akses aplikasi. Satu akun boleh memiliki beberapa profesi.</p></div></div>
<div class="panel"><h2>Tambah profesi</h2><form method="post" action="/admin/professions" class="form-grid">@csrf
<label>Kode<input name="code" required pattern="[a-z0-9_]+" title="Huruf kecil, angka, garis bawah" placeholder="contoh: pustakawan"></label>
<label>Nama profesi<input name="name" required maxlength="100"></label>
<div class="form-actions align-end"><button class="btn btn-primary">Tambah Profesi</button></div></form></div>
<div class="panel"><div class="panel-head"><div><h2>Daftar profesi</h2><p>{{ $professions->count() }} profesi terdaftar.</p></div></div><div class="table-wrap"><table><thead><tr><th>Profesi</th><th>Kode</th><th>Pengguna</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@foreach ($professions as $p)
  <tr><td><b>{{ $p->name }}</b></td><td class="mono">{{ $p->code }}</td><td>{{ $p->user_count }}</td>
  <td><span class="status {{ $p->is_active ? 'status-on' : 'status-off' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
  <td><div class="inline-actions"><details><summary class="btn btn-light btn-xs">Edit</summary>
    <form method="post" action="/admin/professions/{{ $p->id }}/edit" class="inline-actions">@csrf
      <input name="name" value="{{ $p->name }}" maxlength="100" required>
      <label class="check-label"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> Aktif</label>
      <button class="btn btn-ghost btn-xs">Simpan</button>
    </form></details>
  @if ((int) $p->user_count === 0)
    <form method="post" action="/admin/professions/{{ $p->id }}/delete" onsubmit="return confirm('Hapus profesi ini?')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form>
  @endif
  </div></td></tr>
@endforeach
</tbody></table></div></div>
@endsection
