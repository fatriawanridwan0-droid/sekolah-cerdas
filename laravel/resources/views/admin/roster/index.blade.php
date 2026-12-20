@extends('layouts.app')
@section('title', 'Daftar Induk Siswa')
@section('content')
<div class="page-heading"><div><div class="eyebrow">DATA INDUK</div><h1>Daftar Induk Siswa</h1><p>Admin mendaftarkan identitas dan kelas siswa. Siswa hanya dapat membuat akun jika datanya cocok.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Daftarkan siswa</h2><p>Email di sini menjadi email verifikasi dan pemulihan password.</p></div></div>
<form method="post" action="/admin/roster" class="form-grid">@csrf
<label>NIS / NISN<input name="student_number" required></label><label>Nama lengkap<input name="full_name" required></label>
<label>Kelas<select name="class_id" required><option value="">Pilih kelas</option>@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
<label>Email siswa / wali<input type="email" name="email" required></label>
<div class="form-actions align-end"><button class="btn btn-primary">Tambahkan ke Daftar Induk</button></div></form></div>
<div class="panel">
  <div class="panel-head"><div><h2>Daftar siswa</h2><p>{{ number_format($roster->total(), 0, ',', '.') }} record daftar induk{{ ($q !== '' || $classId || $status !== 'all') ? ' sesuai filter' : '' }} &middot; menampilkan {{ $roster->firstItem() ?? 0 }}&ndash;{{ $roster->lastItem() ?? 0 }}.</p></div></div>
  <form method="get" action="/admin/roster" class="toolbar-form filter-bar">
    <label class="grow">Cari NIS/NISN, nama, atau email<input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Contoh: SD001 atau nama siswa"></label>
    <label>Kelas<select name="class_id"><option value="">Semua kelas</option>@foreach ($filterClasses as $c)<option value="{{ $c->id }}" @selected((int) $classId === (int) $c->id)>{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
    <label>Status aktivasi<select name="status"><option value="all" @selected($status === 'all')>Semua status</option><option value="claimed" @selected($status === 'claimed')>Sudah aktivasi</option><option value="unclaimed" @selected($status === 'unclaimed')>Menunggu aktivasi</option></select></label>
    <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Cari</button><a class="btn btn-ghost btn-sm" href="/admin/roster">Reset</a><a class="btn btn-light btn-sm" href="/admin/roster/export?{{ http_build_query(request()->only(['q', 'class_id', 'status'])) }}">Ekspor CSV</a></div>
  </form>
  <div class="table-wrap"><table><thead><tr><th>NIS/NISN</th><th>Nama</th><th>Jenjang</th><th>Kelas</th><th>Email</th><th>Aktivasi akun</th></tr></thead><tbody>
  @forelse ($roster as $s)
    <tr><td class="mono">{{ $s->student_number }}</td><td><b>{{ $s->full_name }}</b></td><td><span class="pill pill-blue">{{ $s->level_code }}</span></td><td>{{ $s->class_name }}</td><td>{{ $s->email }}</td><td><span class="status {{ $s->is_claimed ? 'status-on' : 'status-pending' }}">{{ $s->is_claimed ? 'Sudah aktivasi' : 'Menunggu aktivasi' }}</span></td></tr>
  @empty
    <tr><td colspan="6" class="empty-cell">Tidak ada record daftar induk yang cocok dengan pencarian/filter.</td></tr>
  @endforelse
  </tbody></table></div>
  @include('partials.pagination', ['paginator' => $roster, 'label' => 'record'])
</div>
@endsection
