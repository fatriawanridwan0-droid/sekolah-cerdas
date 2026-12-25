@extends('layouts.app')
@section('title', 'Absensi Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PRESENSI PEMBELAJARAN</div><h1>Absensi Kelas</h1><p>Pilih kelas dan mata pelajaran yang ditugaskan kepada Anda untuk mengisi atau mengubah presensi.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Kelas dan mata pelajaran saya</h2><p>Tahun ajaran aktif.</p></div></div>
@if ($assignments->isEmpty())
  <div class="empty-state">Belum ada penugasan. Hubungi admin untuk menghubungkan akun Anda dengan kelas dan mata pelajaran.</div>
@else
  <div class="assignment-grid">
  @foreach ($assignments as $a)
    <article class="class-card"><span class="pill pill-blue">{{ $a->level_code }} &middot; {{ $a->year_name }}</span><h3>{{ $a->class_name }}</h3><p>{{ $a->subject_name }}</p>
      @can('attendance.view')<a class="btn btn-primary btn-sm" href="/teacher/attendance/{{ $a->class_id }}?subject_id={{ $a->subject_id }}">Isi Absensi</a>@endcan
    </article>
  @endforeach
  </div>
@endif
</div>
@endsection
