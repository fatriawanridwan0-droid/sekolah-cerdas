@extends('layouts.app')
@section('title', 'Buku Nilai')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PENILAIAN</div><h1>Buku Nilai</h1><p>Input nilai per kelas dan mata pelajaran. Nilai langsung tersedia pada laporan siswa.</p></div></div>
<div class="panel"><form method="get" action="/teacher/gradebook" class="toolbar-form"><label>Kelas &amp; mapel<select name="assignment" id="assignment"><option value="">Pilih penugasan</option>@foreach ($options as $o)<option value="{{ $o->class_id }}|{{ $o->subject_id }}" @selected($classId === (int) $o->class_id && $subjectId === (int) $o->subject_id)>{{ $o->class_name }} &middot; {{ $o->subject_name }}</option>@endforeach</select></label><input type="hidden" name="class_id" id="class_id" value="{{ $classId ?: '' }}"><input type="hidden" name="subject_id" id="subject_id" value="{{ $subjectId ?: '' }}"><button class="btn btn-light">Tampilkan Siswa</button></form></div>
@if (count($students))
<div class="panel"><form method="post" action="/teacher/gradebook" class="form-stack">@csrf
<input type="hidden" name="class_id" value="{{ $classId }}"><input type="hidden" name="subject_id" value="{{ $subjectId }}">
<div class="form-grid">
<label>Jenis penilaian<select name="grade_type"><option value="daily">Harian</option><option value="task">Tugas</option><option value="quiz">Kuis</option><option value="midterm">UTS / Tengah semester</option><option value="final">UAS / Akhir semester</option><option value="practice">Praktik</option><option value="project">Proyek</option></select></label>
<label>Nama penilaian<input name="title" required placeholder="Contoh: Kuis Bab 1"></label>
<label>Nilai maksimal<input name="max_score" type="number" min="1" max="1000" value="100" required></label>
<label>Tanggal penilaian<input name="recorded_at" type="date" value="{{ now()->toDateString() }}" required></label>
</div>
<div class="table-wrap"><table><thead><tr><th>No</th><th>Nomor induk</th><th>Nama siswa</th><th>Rata-rata saat ini</th><th>Nilai baru</th></tr></thead><tbody>
@foreach ($students as $i => $s)
  <tr><td>{{ $i + 1 }}</td><td class="mono">{{ $s->identifier }}</td><td><b>{{ $s->full_name }}</b></td><td>{{ $s->average_score ?? '-' }}</td><td><input type="number" name="score[id_{{ $s->id }}]" min="0" max="1000" step="0.01" placeholder="Nilai" class="score-input"></td></tr>
@endforeach
</tbody></table></div>
<button class="btn btn-primary">Simpan Nilai Siswa</button></form></div>
@else
<div class="panel empty-state">Pilih kelas dan mata pelajaran untuk mulai menginput nilai.</div>
@endif
<script>const pick=document.getElementById('assignment');pick.addEventListener('change',()=>{const [c,s]=(pick.value||'|').split('|');document.getElementById('class_id').value=c;document.getElementById('subject_id').value=s;});</script>
@endsection
