@extends('layouts.app')
@section('title', 'Nilai Saya')
@section('content')
<div class="page-heading"><div><div class="eyebrow">HASIL BELAJAR</div><h1>Nilai Saya</h1><p>Nilai ditampilkan setelah guru melakukan pencatatan.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Rata-rata per mata pelajaran</h2><p>Rata-rata persentase berdasarkan penilaian yang sudah dimasukkan.</p></div></div><div class="subject-average-grid">
@foreach ($averages as $a)
  <div class="average-card"><span>{{ $a->subject_name }}</span><strong>{{ $a->average_score }}%</strong><small>{{ $a->total_items }} komponen nilai</small></div>
@endforeach
@if (! count($averages))<div class="empty-state">Belum ada nilai yang dicatat.</div>@endif
</div></div>
<div class="panel"><h2>Riwayat nilai</h2><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Mata pelajaran</th><th>Komponen</th><th>Nilai</th><th>Persentase</th><th>Guru</th></tr></thead><tbody>
@forelse ($grades as $g)
  <tr><td>{{ formatDate($g->recorded_at) }}</td><td>{{ $g->subject_name }}</td><td>{{ $g->title }}<small class="table-sub">{{ ['daily' => 'Harian', 'task' => 'Tugas', 'quiz' => 'Kuis', 'midterm' => 'Tengah semester', 'final' => 'Akhir semester', 'practice' => 'Praktik', 'project' => 'Proyek'][$g->grade_type] ?? $g->grade_type }}</small></td><td><b>{{ $g->score }} / {{ $g->max_score }}</b></td><td><span class="pill pill-green">{{ $g->percentage }}%</span></td><td>{{ $g->teacher_name }}</td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada nilai tersedia.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
