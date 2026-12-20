@extends('layouts.app')
@section('title', 'Tugas dan PR')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PEMBELAJARAN</div><h1>Tugas dan Pekerjaan Rumah</h1><p>Buat tugas untuk kelas sesuai mata pelajaran yang ditugaskan.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Buat tugas baru</h2><p>Setelah dipublikasikan, tugas dapat dilihat siswa pada dashboard.</p></div></div>
@if (! count($options))
  <div class="empty-state">Belum ada penugasan mengajar untuk akun ini.</div>
@else
<form method="post" action="/teacher/assignments" class="form-grid">@csrf
<label>Kelas dan mata pelajaran<select name="class_id" id="class_id" required><option value="">Pilih kelas</option>@foreach ($options as $o)<option value="{{ $o->class_id }}" data-subject="{{ $o->subject_id }}">{{ $o->class_name }} &middot; {{ $o->subject_name }}</option>@endforeach</select></label>
<input type="hidden" name="subject_id" id="subject_id">
<label>Judul tugas<input name="title" required maxlength="180"></label>
<label>Batas pengumpulan<input type="datetime-local" name="due_at" required></label>
<label>Nilai maksimal<input type="number" name="max_score" min="1" max="1000" value="100" required></label>
<label class="span-2">Instruksi / deskripsi<textarea name="description" rows="3"></textarea></label>
<label class="check-label"><input type="checkbox" name="is_published" checked> Publikasikan langsung</label>
<div class="form-actions align-end"><button class="btn btn-primary">Buat Tugas</button></div></form>
<script>document.getElementById('class_id').addEventListener('change',e=>{document.getElementById('subject_id').value=e.target.selectedOptions[0]?.dataset.subject||''});</script>
@endif</div>
<div class="panel"><div class="panel-head"><div><h2>Daftar tugas</h2><p>{{ $assignments->count() }} tugas tersimpan.</p></div></div><div class="table-wrap"><table><thead><tr><th>Tugas</th><th>Kelas</th><th>Mapel</th><th>Tenggat</th><th>Pengumpulan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse ($assignments as $a)
  <tr><td><b>{{ $a->title }}</b><small class="table-sub">{{ $a->description ?? '' }}</small></td><td>{{ $a->class_name }}</td><td>{{ $a->subject_name }}</td><td>{{ formatDateTime($a->due_at) }}</td><td>{{ $a->submission_count }}</td><td><span class="status {{ $a->is_published ? 'status-on' : 'status-off' }}">{{ $a->is_published ? 'Dipublikasikan' : 'Draft' }}</span></td>
  <td><form method="post" action="/teacher/assignments/{{ $a->id }}/delete" onsubmit="return confirm('Hapus tugas ini beserta seluruh pengumpulan dan lampirannya?')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form></td></tr>
@empty
  <tr><td colspan="7" class="empty-cell">Belum ada tugas.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
