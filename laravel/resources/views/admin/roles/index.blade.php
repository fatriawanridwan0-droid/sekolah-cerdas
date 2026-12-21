@extends('layouts.app')
@section('title', 'Role & Izin')
@section('content')
@php
  $scopeLabel = ['all' => 'Semua data', 'school' => 'Seluruh sekolah', 'assigned' => 'Yang ditugaskan', 'own' => 'Data sendiri', 'children' => 'Data anak'];
@endphp
<div class="page-heading"><div><div class="eyebrow">PENGATURAN AKUN</div><h1>Role &amp; Izin</h1><p>Role menentukan apa yang boleh dilakukan pengguna. Buat role sendiri, lalu pilih izinnya. Hanya super admin yang dapat membuka halaman ini.</p></div></div>
<div class="panel"><h2>Buat role baru</h2><form method="post" action="/admin/roles" class="form-grid">@csrf
<label>Nama role<input name="name" required minlength="3" maxlength="100" placeholder="mis. Operator Data Siswa"></label>
<label>Keterangan<input name="description" maxlength="255" placeholder="opsional"></label>
<label>Cakupan data<select name="data_scope" required>
  <option value="assigned">Yang ditugaskan (mis. kelas tertentu)</option>
  <option value="school">Seluruh sekolah</option>
  <option value="own">Data sendiri</option></select></label>
<label>Level (11-89, makin kecil makin tinggi)<input type="number" name="level" min="11" max="89" value="60" required></label>
<div class="form-actions align-end"><button class="btn btn-primary">Buat &amp; atur izin</button></div></form>
<p class="small muted">Izin khusus super admin (konfigurasi inti, kelola role, masuk sebagai) tidak dapat diberikan ke role lain.</p></div>
<div class="panel"><h2>Daftar role</h2><div class="table-wrap"><table><thead><tr><th>Role</th><th>Kode</th><th>Cakupan data</th><th>Level</th><th>Izin</th><th>Pengguna aktif</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@foreach ($roles as $r)
  @php $isLocked = in_array($r->code, $locked, true); @endphp
  <tr><td><b>{{ $r->name }}</b>@if ($r->description)<br><span class="small muted">{{ $r->description }}</span>@endif<br><span class="small muted">{{ $r->is_system ? 'Bawaan' : 'Buatan sendiri' }}</span></td>
  <td class="mono">{{ $r->code }}</td>
  <td>{{ $scopeLabel[$r->data_scope] ?? $r->data_scope }}</td>
  <td>{{ $r->level }}</td>
  <td>@if ($isLocked)<span class="small muted">{{ $r->code === 'super_admin' ? 'Semua izin' : 'Semua kecuali khusus super admin' }}</span>@else{{ $r->permission_count }}@endif</td>
  <td>{{ $r->user_count }}</td>
  <td><span class="status {{ $r->is_active ? 'status-on' : 'status-off' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
  <td><div class="inline-actions">
    @if ($isLocked)<span class="small muted">Dikunci</span>@else<a class="btn btn-light btn-xs" href="/admin/roles/{{ $r->id }}/edit">Atur</a>@endif
    @unless ($r->is_system)
    <form method="post" action="/admin/roles/{{ $r->id }}/delete" onsubmit="return confirm('Hapus role ini? Hanya berhasil jika belum pernah dipakai pengguna.')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form>
    @endunless
  </div></td></tr>
@endforeach
</tbody></table></div></div>
@endsection
