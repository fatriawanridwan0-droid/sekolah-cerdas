@extends('layouts.app')
@section('title', 'Laporan Sekolah')
@section('content')
<div class="page-heading"><div><div class="eyebrow">MONITORING AKADEMIK</div><h1>Laporan Sekolah</h1><p>Ringkasan absensi 30 hari terakhir dan nilai 90 hari terakhir.</p></div></div>
<div class="panel"><h2>Rekap kehadiran</h2><div class="table-wrap"><table><thead><tr><th>Status</th><th>Jumlah catatan</th></tr></thead><tbody>
@forelse ($attendance as $a)
  <tr><td>{{ ['present' => 'Hadir', 'late' => 'Terlambat', 'sick' => 'Sakit', 'permission' => 'Izin', 'absent' => 'Alpa'][$a->status] ?? $a->status }}</td><td><b>{{ $a->total }}</b></td></tr>
@empty
  <tr><td colspan="2" class="empty-cell">Belum ada catatan absensi 30 hari terakhir.</td></tr>
@endforelse
</tbody></table></div></div>
<div class="panel"><h2>Rata-rata nilai per jenjang dan mata pelajaran</h2><div class="table-wrap"><table><thead><tr><th>Jenjang</th><th>Mata pelajaran</th><th>Rata-rata (%)</th><th>Jumlah nilai</th></tr></thead><tbody>
@forelse ($grades as $g)
  <tr><td><span class="pill pill-blue">{{ $g->level_code }}</span></td><td>{{ $g->subject_name }}</td><td><b>{{ $g->average_score }}</b></td><td>{{ $g->total_scores }}</td></tr>
@empty
  <tr><td colspan="4" class="empty-cell">Belum ada nilai 90 hari terakhir.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
