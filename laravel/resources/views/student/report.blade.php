@extends('layouts.app')
@section('title', 'Laporan Perkembangan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">REKAP BERJALAN</div><h1>Laporan Perkembangan</h1><p>Rekap kehadiran, rata-rata per mata pelajaran, dan status penilaian tugas.</p></div><div class="form-actions no-print"><a class="btn btn-primary" href="/student/report/pdf">Unduh PDF</a><a class="btn btn-light" href="/student/report/print">Cetak Rapor</a></div></div>
<div class="content-grid">
  <section class="panel"><h2>Rekap absensi</h2><div class="table-wrap"><table><thead><tr><th>Status</th><th>Jumlah</th></tr></thead><tbody>
    @forelse ($attendance as $a)
      <tr><td>{{ ['present' => 'Hadir', 'late' => 'Terlambat', 'sick' => 'Sakit', 'permission' => 'Izin', 'absent' => 'Alpa'][$a->status] ?? $a->status }}</td><td><b>{{ $a->total }}</b></td></tr>
    @empty
      <tr><td colspan="2" class="empty-cell">Belum ada catatan absensi.</td></tr>
    @endforelse
  </tbody></table></div></section>
  <section class="panel"><h2>Rata-rata nilai</h2><div class="table-wrap"><table><thead><tr><th>Mata pelajaran</th><th>Rata-rata</th></tr></thead><tbody>
    @forelse ($grades as $g)
      <tr><td>{{ $g->subject_name }}</td><td><b>{{ $g->average_score }}%</b></td></tr>
    @empty
      <tr><td colspan="2" class="empty-cell">Belum ada nilai.</td></tr>
    @endforelse
  </tbody></table></div></section>
</div>
<div class="panel"><h2>Riwayat pengumpulan tugas</h2><div class="table-wrap"><table><thead><tr><th>Tugas</th><th>Mata pelajaran</th><th>Dikirim</th><th>Nilai</th><th>Umpan balik</th></tr></thead><tbody>
@forelse ($submissions as $s)
  <tr><td>{{ $s->title }}</td><td>{{ $s->subject_name }}</td><td>{{ formatDateTime($s->submitted_at) }}</td><td>{{ $s->score === null ? 'Menunggu' : $s->score.' / '.$s->max_score }}</td><td>{{ $s->feedback ?? '-' }}</td></tr>
@empty
  <tr><td colspan="5" class="empty-cell">Belum ada pengumpulan tugas.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
