@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<div class="page-heading"><div><div class="eyebrow">RINGKASAN SEKOLAH</div><h1>Dashboard Admin</h1><p>Pantau aktivitas akademik dan administrasi sekolah.</p></div><span class="pill pill-blue">{{ now()->translatedFormat('d F Y') }}</span></div>
<div class="stats-grid">
  <div class="stat-card"><span class="stat-label">Siswa aktif</span><strong>{{ number_format($stats['students'], 0, ',', '.') }}</strong><small>akun siswa</small></div>
  <div class="stat-card"><span class="stat-label">Guru aktif</span><strong>{{ number_format($stats['teachers'], 0, ',', '.') }}</strong><small>akun guru</small></div>
  <div class="stat-card"><span class="stat-label">Kelas</span><strong>{{ number_format($stats['classes'], 0, ',', '.') }}</strong><small>semua tahun ajaran</small></div>
  <div class="stat-card"><span class="stat-label">Tugas terbit</span><strong>{{ number_format($stats['assignments'], 0, ',', '.') }}</strong><small>tugas dipublikasikan</small></div>
  <div class="stat-card"><span class="stat-label">Absensi hari ini</span><strong>{{ number_format($stats['attendance_today'], 0, ',', '.') }}</strong><small>catatan kehadiran</small></div>
</div>
<div class="panel"><div class="panel-head"><div><h2>Aktivitas terbaru</h2><p>Delapan catatan audit terakhir.</p></div></div><div class="table-wrap"><table><thead><tr><th>Event</th><th>Pelaku</th><th>Waktu</th></tr></thead><tbody>
@forelse ($recent as $row)
  <tr><td class="mono">{{ $row->event_type }}</td><td>{{ $row->full_name ?? 'Sistem' }}</td><td>{{ $row->created_at ? \Illuminate\Support\Carbon::parse($row->created_at)->format('d/m/Y H:i') : '-' }}</td></tr>
@empty
  <tr><td colspan="3" class="empty-cell">Belum ada aktivitas.</td></tr>
@endforelse
</tbody></table></div></div>
<div class="panel"><div class="panel-head"><div><h2>Migrasi ke Laravel</h2><p>Tahap 1: login, hak akses role, dan dashboard.</p></div></div><p class="small muted">Modul lain masih tersedia di aplikasi Node.js (port 3000) dan akan dipindahkan bertahap dengan uji paritas. Database Laravel memakai salinan terpisah agar aplikasi yang berjalan tidak terganggu.</p></div>
@endsection
