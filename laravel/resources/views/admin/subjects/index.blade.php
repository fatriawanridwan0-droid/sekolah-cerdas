@extends('layouts.app')
@section('title', 'Mata Pelajaran')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KURIKULUM</div><h1>Mata Pelajaran</h1><p>Atur mata pelajaran per jenjang sekolah.</p></div></div>
<div class="panel"><h2>Tambah mata pelajaran</h2><form method="post" action="/admin/subjects" class="form-grid">@csrf
<label>Kode<input name="code" required></label><label>Nama mata pelajaran<input name="name" required></label>
<label>Jenjang<select name="level_id"><option value="">Semua jenjang</option>@foreach ($levels as $l)<option value="{{ $l->id }}">{{ $l->code }}</option>@endforeach</select></label>
<label>Jurusan<select name="jurusan"><option value="">Tidak ada / Semua jurusan</option>@foreach(['IPA','IPS','Akuntansi','Pemasaran','TKJ','Otodidak','Bahasa','Matematika','Seni','Kesenian'] as $major)<option value="{{ $major }}">{{ $major }}</option>@endforeach</select></label>
<div class="form-actions align-end"><button class="btn btn-primary">Simpan</button></div></form></div>
<div class="panel"><h2>Daftar mata pelajaran</h2><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Mata pelajaran</th><th>Jenjang</th><th>Jurusan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse ($subjects as $s)
  <tr><td class="mono">{{ $s->code }}</td><td><b>{{ $s->name }}</b></td><td>{{ $s->level_code ?? 'Semua' }}</td><td>{{ $s->jurusan ?? '-' }}</td><td><span class="status {{ $s->is_active ? 'status-on' : 'status-off' }}">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
  <td><div class="inline-actions"><a class="btn btn-light btn-xs" href="/admin/subjects/{{ $s->id }}/edit">Edit</a>
  <form method="post" action="/admin/subjects/{{ $s->id }}/delete" onsubmit="return confirm('Hapus mata pelajaran ini? Hanya berhasil jika belum dipakai.')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form></div></td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada mata pelajaran.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
