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
    <article class="class-card"><span class="pill pill-blue">{{ $a->level_code }} &middot; {{ $a->year_name }}</span><h3>{{ $a->class_name }}</h3><p>{{ $a->subject_name }}</p></article>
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
<div class="panel"><div class="panel-head"><div><h2>Modul sedang dimigrasikan</h2><p>Absensi, tugas, buku nilai, dan pengumpulan tugas masih berjalan di aplikasi Node.js sampai tahap berikutnya selesai.</p></div></div></div>
@endsection
