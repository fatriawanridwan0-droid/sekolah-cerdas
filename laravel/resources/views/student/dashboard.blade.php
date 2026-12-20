@extends('layouts.app')
@section('title', 'Dashboard Siswa')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PORTAL SISWA &middot; {{ $class->level_code ?? 'SEKOLAH' }} &middot; {{ $class->year_name ?? '' }}</div><h1>Halo, {{ explode(' ', auth()->user()->full_name)[0] }}!</h1><p>Ini ringkasan pembelajaran dan aktivitas sekolah Anda.</p></div><span class="pill pill-blue">{{ $class->name ?? 'Kelas belum ditentukan' }}</span></div>
<div class="stats-grid stats-three">
  <div class="stat-card"><span class="stat-label">Catatan absensi bulan ini</span><strong>{{ $summary['attendance_month'] }}</strong><small>rekam kehadiran</small></div>
  <div class="stat-card"><span class="stat-label">Tugas belum dikumpulkan</span><strong>{{ $summary['pending_assignments'] }}</strong><small>perlu diselesaikan</small></div>
  <div class="stat-card"><span class="stat-label">Kelas</span><strong>{{ $class->name ?? '-' }}</strong><small>{{ $class->year_name ?? 'tahun ajaran belum ditentukan' }}</small></div>
</div>
<div class="panel"><div class="panel-head"><div><h2>Migrasi ke Laravel</h2><p>Tahap 1: login, hak akses role, dan dashboard.</p></div></div><p class="small muted">Halaman tugas, nilai, dan laporan masih tersedia di aplikasi Node.js (port 3000) dan akan dipindahkan bertahap.</p></div>
@endsection
