@extends('layouts.app')
@section('title', 'Account Type')
@section('content')
<div class="page-heading"><div><div class="eyebrow">MASTER DATA</div><h1>Account Type</h1><p>Jenis identitas akun (pegawai, siswa, orang tua, eksternal). Satu akun boleh memiliki lebih dari satu jenis. Berbeda dari role (akses aplikasi) dan profesi (jenis pekerjaan).</p></div></div>
<div class="panel"><h2>Tambah account type</h2><form method="post" action="/admin/account-types" class="form-grid">@csrf
<label>Kode<input name="code" required pattern="[a-z0-9_]+" title="Huruf kecil, angka, garis bawah" placeholder="contoh: alumni"></label>
<label>Nama<input name="name" required maxlength="100"></label>
<label class="span-2">Keterangan<input name="description" maxlength="255" placeholder="opsional"></label>
<div class="form-actions align-end"><button class="btn btn-primary">Tambah Account Type</button></div></form></div>
<div class="panel"><div class="panel-head"><div><h2>Daftar account type</h2><p>{{ $accountTypes->count() }} jenis terdaftar.</p></div></div><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Kode</th><th>Akun</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody>
@foreach ($accountTypes as $a)
  <tr><td><b>{{ $a->name }}</b></td><td class="mono">{{ $a->code }}</td><td>{{ $a->user_count }}</td><td class="small muted">{{ $a->description ?? '-' }}</td>
  <td><div class="inline-actions"><details><summary class="btn btn-light btn-xs">Edit</summary>
    <form method="post" action="/admin/account-types/{{ $a->id }}/edit" class="inline-actions">@csrf
      <input name="name" value="{{ $a->name }}" maxlength="100" required>
      <input name="description" value="{{ $a->description }}" maxlength="255" placeholder="Keterangan">
      <button class="btn btn-ghost btn-xs">Simpan</button>
    </form></details>
  @if ((int) $a->user_count === 0)
    <form method="post" action="/admin/account-types/{{ $a->id }}/delete" onsubmit="return confirm('Hapus account type ini?')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form>
  @endif
  </div></td></tr>
@endforeach
</tbody></table></div></div>
@endsection
