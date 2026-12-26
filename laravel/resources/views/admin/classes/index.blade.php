@extends('layouts.app')
@section('title', 'Kelas dan Jenjang')
@section('content')
<div class="page-heading"><div><div class="eyebrow">STRUKTUR AKADEMIK</div><h1>Kelas dan Jenjang</h1><p>Satu sistem mendukung jenjang SD, SMP, dan SMA dengan kelas per tahun ajaran.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Tambah kelas</h2><p>Aturan tingkat: SD 1&ndash;6, SMP 7&ndash;9, SMA 10&ndash;12.</p></div></div>
<form method="post" action="/admin/classes" class="form-grid">@csrf
<label>Jenjang<select name="level_id" required><option value="">Pilih</option>@foreach ($levels as $l)<option value="{{ $l->id }}">{{ $l->code }}</option>@endforeach</select></label>
<label>Tahun ajaran<select name="academic_year_id" required><option value="">Pilih</option>@foreach ($years as $y)<option value="{{ $y->id }}">{{ $y->name }}{{ $y->is_active ? ' (Aktif)' : '' }}</option>@endforeach</select></label>
<label>Nomor tingkat<input type="number" name="grade_number" min="1" max="12" required placeholder="Contoh: 7"></label>
<label>Rombel / bagian<input name="section" maxlength="12" value="A" required></label>
<label>Wali kelas (bisa memilih beberapa guru)<select name="homeroom_teacher_ids[]" multiple size="5">@foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></label>
<div class="form-actions align-end"><button class="btn btn-primary">Simpan Kelas</button></div></form></div>
<div class="panel"><div class="panel-head"><div><h2>Daftar kelas</h2><p>{{ $classes->count() }} kelas terdaftar.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Jenjang</th><th>Kelas</th><th>Tahun ajaran</th><th>Wali kelas</th><th>Aksi</th></tr></thead><tbody>
@forelse ($classes as $c)
  <tr><td><span class="pill pill-blue">{{ $c->level_code }}</span></td><td><b>{{ $c->name }}</b></td><td>{{ $c->year_name }}</td><td>{{ $c->homeroom_teachers ?? '-' }}</td>
  <td><div class="inline-actions"><a class="btn btn-light btn-xs" href="/admin/classes/{{ $c->id }}/edit">Edit</a>
  <form method="post" action="/admin/classes/{{ $c->id }}/delete" onsubmit="return confirm('Hapus kelas ini? Hanya berhasil jika tidak punya data terkait.')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form></div></td></tr>
@empty
  <tr><td colspan="5" class="empty-cell">Belum ada kelas.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
