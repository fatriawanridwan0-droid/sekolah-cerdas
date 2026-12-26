@extends('layouts.app')
@section('title', 'Organisasi Siswa')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KESISWAAN</div><h1>Organisasi Siswa</h1><p>Keanggotaan organisasi sekolah per siswa.</p></div></div>
<section class="panel">
  <div class="panel-head"><div><h2>Daftar siswa</h2></div><a class="btn btn-light" href="/admin/school-organizations">Kelola organisasi</a></div>
  <div class="table-wrap"><table class="table">
    <caption>Organisasi yang diikuti setiap siswa</caption>
    <thead><tr><th scope="col">ID siswa</th><th scope="col">Nama siswa</th><th scope="col">Organisasi</th></tr></thead>
    <tbody>
    @forelse($students as $student)
      @php($studentOrganizations = $organizationsByStudent->get($student->id, collect())->pluck('name'))
      <tr><td>{{ $student->identifier }}</td><td>{{ $student->full_name }}</td><td>{{ $studentOrganizations->isNotEmpty() ? $studentOrganizations->implode(', ') : '-' }}</td></tr>
    @empty
      <tr><td colspan="3" class="empty-cell">Belum ada data siswa.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@endsection
