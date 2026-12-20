@extends('layouts.app')
@section('title', 'Tahun Ajaran')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KONFIGURASI AKADEMIK</div><h1>Tahun Ajaran</h1><p>Gunakan tahun ajaran aktif untuk pembuatan kelas dan daftar siswa.</p></div></div>
<div class="panel"><h2>Tambah tahun ajaran</h2><form method="post" action="/admin/academic-years" class="form-grid">@csrf
<label>Nama tahun ajaran<input name="name" required placeholder="2026/2027"></label>
<label>Tanggal mulai<input name="starts_on" type="date" required></label>
<label>Tanggal selesai<input name="ends_on" type="date" required></label>
<div class="form-actions align-end"><button class="btn btn-primary">Tambah</button></div></form></div>
<div class="panel"><h2>Daftar tahun ajaran</h2><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse ($years as $y)
  <tr><td><b>{{ $y->name }}</b></td><td>{{ \Illuminate\Support\Carbon::parse($y->starts_on)->format('d/m/Y') }}</td><td>{{ \Illuminate\Support\Carbon::parse($y->ends_on)->format('d/m/Y') }}</td>
  <td><span class="status {{ $y->is_active ? 'status-on' : 'status-off' }}">{{ $y->is_active ? 'Aktif' : 'Tidak aktif' }}</span></td>
  <td>@if (! $y->is_active)<form method="post" action="/admin/academic-years/{{ $y->id }}/activate">@csrf<button class="btn btn-light btn-xs">Jadikan aktif</button></form>@else &ndash; @endif</td></tr>
@empty
  <tr><td colspan="5" class="empty-cell">Belum ada tahun ajaran.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
