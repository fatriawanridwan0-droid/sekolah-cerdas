@extends('layouts.app')
@section('title', 'Organisasi Sekolah')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KESISWAAN</div><h1>Organisasi Sekolah</h1><p>Kelola daftar organisasi dan persetujuan pendaftaran siswa.</p></div></div>

<section class="panel" aria-labelledby="create-organization-heading">
  <div class="panel-head"><div><h2 id="create-organization-heading">Tambah organisasi</h2></div></div>
  <form method="post" action="/admin/school-organizations" class="form-grid">@csrf
    <label>Nama organisasi
      <input type="text" name="name" maxlength="120" required>
    </label>
    <label>Deskripsi
      <textarea name="description" maxlength="2000"></textarea>
    </label>
    <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Tambahkan</button></div>
  </form>
</section>

<section class="panel" aria-labelledby="organizations-heading">
  <div class="panel-head"><div><h2 id="organizations-heading">Daftar organisasi</h2><p>{{ $organizations->count() }} organisasi.</p></div><a class="btn btn-light" href="/admin/school-organizations/roster">Lihat organisasi siswa</a></div>
  <div class="table-wrap"><table class="table">
    <caption>Daftar organisasi sekolah</caption>
    <thead><tr><th scope="col">Organisasi</th><th scope="col">Deskripsi</th><th scope="col">Anggota</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse($organizations as $organization)
      <tr>
        <td>{{ $organization->name }}</td><td>{{ $organization->description ?? '-' }}</td>
        <td>{{ $organization->member_count }}</td>
        <td>{{ $organization->is_active ? 'Aktif' : 'Nonaktif' }}</td>
        <td><form method="post" action="/admin/school-organizations/{{ $organization->id }}/toggle">@csrf
          <button class="btn btn-light btn-xs" type="submit">{{ $organization->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
        </form></td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty-cell">Belum ada organisasi sekolah.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>

<section class="panel" aria-labelledby="pending-enrollments-heading">
  <div class="panel-head"><div><h2 id="pending-enrollments-heading">Pendaftaran menunggu persetujuan</h2><p>{{ $pending->count() }} pendaftaran.</p></div></div>
  <div class="table-wrap"><table class="table">
    <caption>Pendaftaran siswa ke organisasi sekolah</caption>
    <thead><tr><th scope="col">ID siswa</th><th scope="col">Nama siswa</th><th scope="col">Organisasi</th><th scope="col">Diajukan</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse($pending as $enrollment)
      <tr><td>{{ $enrollment->identifier }}</td><td>{{ $enrollment->full_name }}</td><td>{{ $enrollment->organization_name }}</td><td>{{ $enrollment->created_at }}</td>
        <td><form method="post" action="/admin/school-organizations/enrollments/{{ $enrollment->id }}">@csrf
          <button class="btn btn-primary btn-xs" type="submit" name="decision" value="approve">Setujui</button>
          <button class="btn btn-ghost btn-xs" type="submit" name="decision" value="reject">Tolak</button>
        </form></td></tr>
    @empty
      <tr><td colspan="5" class="empty-cell">Tidak ada pendaftaran yang menunggu.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@endsection
