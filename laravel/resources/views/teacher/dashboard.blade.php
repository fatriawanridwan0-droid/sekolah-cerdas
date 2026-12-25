@extends('layouts.app')
@section('title', 'Dashboard Guru')
@section('content')
<div class="page-heading"><div><div class="eyebrow">RUANG KERJA GURU</div><h1>Selamat datang, {{ explode(' ', auth()->user()->full_name)[0] }}</h1><p>Kelola kelas, presensi, tugas, dan perkembangan belajar siswa.</p></div><span class="pill pill-green">Akun Guru</span></div>
<div class="panel"><div class="panel-head"><div><h2>Kelas dan mata pelajaran saya</h2><p>Penugasan dari administrator pada tahun ajaran aktif.</p></div></div>
@if ($assignments->isEmpty())
  <div class="empty-state">Belum ada penugasan. Hubungi admin untuk menghubungkan akun Anda dengan kelas dan mata pelajaran.</div>
@else
  <div class="assignment-grid">
  @foreach ($assignments as $a)
    <article class="class-card"><span class="pill pill-blue">{{ $a->level_code }} &middot; {{ $a->year_name }}</span><h3>{{ $a->class_name }}</h3><p>{{ $a->subject_name }}</p>
      <div class="class-actions">
        @can('attendance.view')<a class="btn btn-primary btn-sm" href="/teacher/attendance/{{ $a->class_id }}?subject_id={{ $a->subject_id }}">Absensi</a>@endcan
        @can('assignments.view')<a class="btn btn-light btn-sm" href="/teacher/assignments">Tugas</a>@endcan
        @can('grades.view')<a class="btn btn-light btn-sm" href="/teacher/gradebook?class_id={{ $a->class_id }}&amp;subject_id={{ $a->subject_id }}">Buku Nilai</a>@endcan
      </div>
    </article>
  @endforeach
  </div>
@endif
</div>
<div class="panel"><div class="panel-head"><div><h2>Pengumuman</h2><p>Informasi terbaru dari administrator sekolah.</p></div></div>
@if ($announcements->isEmpty())
  <div class="empty-state">Belum ada pengumuman.</div>
@else
  <div class="activity-list">
  @foreach ($announcements as $a)
    <div class="announcement"><b>{{ $a->title }}</b><p>{{ $a->body }}</p><small>{{ formatDateTime($a->published_at) }} &middot; {{ $a->creator_name }}</small></div>
  @endforeach
  </div>
@endif
</div>
<div class="panel"><div class="panel-head"><div><h2>Akses cepat</h2><p>Pilih modul yang dapat diakses akun Anda.</p></div></div>
  <div class="class-actions">
    @can('attendance.view')<a class="btn btn-light btn-sm" href="/teacher/attendance">Daftar Absensi</a>@endcan
    @can('assignments.view')<a class="btn btn-light btn-sm" href="/teacher/assignments">Tugas &amp; PR</a>@endcan
    @can('grades.view')<a class="btn btn-light btn-sm" href="/teacher/gradebook">Buku Nilai</a>@endcan
    @can('submissions.grade')<a class="btn btn-light btn-sm" href="/teacher/submissions">Pengumpulan Tugas</a>@endcan
  </div>
</div>
@endsection
