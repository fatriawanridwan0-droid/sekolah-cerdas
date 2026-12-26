@extends('layouts.app')
@section('title', $isStudent ? 'Pelaporan Siswa' : 'Penanganan Laporan Siswa')
@section('content')
<div class="page-heading">
  <div><div class="eyebrow">PELAPORAN SISWA</div><h1>{{ $isStudent ? 'Laporan Saya' : 'Penanganan Laporan Siswa' }}</h1><p>Laporan, tanggapan, banding, dan riwayat penanganan.</p></div>
  @if($isStudent)<a class="btn btn-primary" href="/student/reports/create">Buat laporan</a>@endif
  @if($isAdmin)<a class="btn btn-light" href="/admin/student-reports/settings">Pengaturan SLA</a>@endif
</div>
<section class="panel">
  <div class="table-wrap"><table class="table">
    <caption>Daftar laporan siswa</caption>
    <thead><tr><th scope="col">Laporan</th>@if(!$isStudent)<th scope="col">Pelapor</th><th scope="col">Kelas</th>@endif<th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Diperbarui</th><th scope="col">Tindakan</th></tr></thead>
    <tbody>
    @forelse($reports as $report)
      @php
        $detailPath = $isStudent ? '/student/reports/' . $report->id : ($isAdmin ? '/admin/student-reports/' : '/teacher/student-reports/') . $report->id;
        $categoryLabels = ['issue' => 'Kendala', 'violation' => 'Pelanggaran', 'emergency' => 'Darurat'];
        $statusLabels = ['awaiting_response' => 'Menunggu tanggapan', 'in_progress' => 'Sedang ditangani', 'unanswered' => 'Belum ditanggapi', 'unassigned' => 'Menunggu petugas', 'resolved' => 'Selesai', 'closed' => 'Ditutup'];
      @endphp
      <tr>
        <td><strong>{{ $report->title }}</strong><div class="small muted">#{{ $report->id }}</div></td>
        @if(!$isStudent)<td>{{ $report->reporter_name ?? 'Akun tidak tersedia' }}</td><td>{{ $report->class_name ?? '-' }}</td>@endif
        <td>{{ $categoryLabels[$report->category] ?? $report->category }}</td>
        <td>{{ $statusLabels[$report->status] ?? $report->status }}</td>
        <td>{{ formatDateTime($report->updated_at) }}</td>
        <td><a class="btn btn-light btn-sm" href="{{ $detailPath }}">Buka</a></td>
      </tr>
    @empty
      <tr><td class="empty-cell" colspan="{{ $isStudent ? 5 : 7 }}">Belum ada laporan.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  <div style="margin-top:12px">{{ $reports->links() }}</div>
</section>
@endsection
