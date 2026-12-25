@extends('layouts.app')
@section('title', 'Profesi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">MASTER DATA</div><h1>Profesi</h1><p>Profesi adalah jenis keahlian/pekerjaan (guru, pustakawan, bendahara). Berbeda dari role yang mengatur akses aplikasi. Satu akun boleh memiliki beberapa profesi.</p></div></div>
<div class="panel"><h2>Tambah profesi</h2><form method="post" action="/admin/professions" class="form-grid">@csrf
<label>Kode<input name="code" required pattern="[a-z0-9_]+" title="Huruf kecil, angka, garis bawah" placeholder="contoh: pustakawan"></label>
<label>Nama profesi<input name="name" required maxlength="100"></label>
<label>Jenis akun<select name="form_kind" required><option value="pegawai">Pegawai</option><option value="siswa">Siswa</option><option value="orang_tua">Orang Tua/Wali</option></select></label>
<label>Awalan nomor<input name="id_prefix" maxlength="20" pattern="[A-Za-z0-9]*" placeholder="contoh: GUR"></label>
<label>Jumlah angka<input name="id_digits" type="number" min="1" max="12" value="3" required></label>
<label>Nomor mulai<input name="id_next" type="number" min="1" value="1" required></label>
<label class="check-label"><input type="checkbox" name="id_reset_yearly" value="1"> Reset tiap tahun</label>
<div class="form-actions align-end"><button class="btn btn-primary">Tambah Profesi</button></div></form></div>
<div class="panel"><div class="panel-head"><div><h2>Daftar profesi</h2><p>{{ $professions->count() }} profesi terdaftar.</p></div></div><div class="table-wrap"><table><thead><tr><th>Profesi</th><th>Kode</th><th>Jenis</th><th>Contoh ID</th><th>Nomor berikutnya</th><th>Terpakai</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@foreach ($professions as $p)
  <tr><td><b>{{ $p->name }}</b></td><td class="mono">{{ $p->code }}</td>
  <td>{{ ucfirst($p->form_kind ?? 'pegawai') }}</td>
  <td class="mono">{{ $p->example_id }}</td>
  <td><div class="inline-actions">
    <form method="post" action="/admin/professions/{{ $p->id }}/number">@csrf<input type="hidden" name="delta" value="-1"><button class="btn btn-light btn-xs" title="Kurangi nomor berikutnya">-1</button></form>
    <span class="mono">{{ (int) $p->id_next }}</span>
    <form method="post" action="/admin/professions/{{ $p->id }}/number">@csrf<input type="hidden" name="delta" value="1"><button class="btn btn-light btn-xs" title="Tambah nomor berikutnya">+1</button></form>
  </div></td>
  <td>{{ $p->user_count }}</td>
  <td><span class="status {{ $p->is_active ? 'status-on' : 'status-off' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
  <td><div class="inline-actions"><details><summary class="btn btn-light btn-xs">Atur</summary>
    <form method="post" action="/admin/professions/{{ $p->id }}/edit" class="inline-actions">@csrf
      <input name="name" value="{{ $p->name }}" maxlength="100" required>
      <select name="form_kind"><option value="pegawai" @selected(($p->form_kind ?? 'pegawai') === 'pegawai')>Pegawai</option><option value="siswa" @selected(($p->form_kind ?? '') === 'siswa')>Siswa</option><option value="orang_tua" @selected(($p->form_kind ?? '') === 'orang_tua')>Orang Tua/Wali</option></select>
      <input name="id_prefix" value="{{ $p->id_prefix }}" maxlength="20" pattern="[A-Za-z0-9]*" placeholder="Awalan ID" title="Awalan nomor identitas">
      <input name="id_digits" type="number" min="1" max="12" value="{{ $p->id_digits ?? 3 }}" title="Jumlah angka">
      <label class="check-label"><input type="checkbox" name="id_reset_yearly" value="1" @checked($p->id_reset_yearly)> Reset tahunan</label>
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
