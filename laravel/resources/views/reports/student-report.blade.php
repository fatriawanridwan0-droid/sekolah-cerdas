@extends('layouts.app')
@section('title', 'Rapor Peserta Didik')
@section('content')
<div class="page-heading no-print">
  <div><div class="eyebrow">DOKUMEN AKADEMIK</div><h1>Rapor Peserta Didik</h1><p>Ringkasan hasil belajar, kehadiran, dan penilaian tugas. Gunakan tombol cetak untuk menyimpan sebagai PDF.</p></div>
  <div class="form-actions">@isset($pdfUrl)<a class="btn btn-primary" href="{{ $pdfUrl }}">Unduh PDF</a>@endisset<button class="btn btn-light" type="button" onclick="window.print()">Cetak / Simpan PDF</button><a class="btn btn-ghost" href="{{ $backUrl }}">Kembali</a></div>
</div>
<div class="panel report-sheet">
  <div class="report-head">
    <div><div class="eyebrow">RAPOR PESERTA DIDIK</div><h1>Sekolah Cerdas</h1><p>Ringkasan hasil belajar, kehadiran, dan penilaian tugas.</p></div>
    <div class="report-meta"><span class="pill pill-blue">{{ $student->level_code ?? 'SEKOLAH' }}</span><span class="pill">{{ $student->year_name ?? '-' }}</span></div>
  </div>
  <table class="report-identity"><tbody>
    <tr><th>Nama peserta didik</th><td><b>{{ $student->full_name }}</b></td><th>NIS / Nomor induk</th><td class="mono">{{ $student->identifier }}</td></tr>
    <tr><th>Kelas</th><td>{{ $student->class_name ?? '-' }}</td><th>Wali kelas</th><td>{{ $student->homeroom_teacher ?? '-' }}</td></tr>
    <tr><th>Tahun ajaran</th><td>{{ $student->year_name ?? '-' }}</td><th>Email</th><td>{{ $student->email ?? '-' }}</td></tr>
  </tbody></table>
  <div class="report-section"><h2>A. Rekap kehadiran</h2>
    <div class="table-wrap"><table><thead><tr><th>Status</th><th>Jumlah catatan</th></tr></thead><tbody>
      @forelse ($attendance as $a)<tr><td>{{ ['present' => 'Hadir', 'late' => 'Terlambat', 'sick' => 'Sakit', 'permission' => 'Izin', 'absent' => 'Alpa'][$a->status] ?? $a->status }}</td><td><b>{{ $a->total }}</b></td></tr>
      @empty<tr><td colspan="2" class="empty-cell">Belum ada catatan absensi.</td></tr>@endforelse
    </tbody></table></div></div>
  <div class="report-section"><h2>B. Nilai per mata pelajaran</h2>
    <div class="table-wrap"><table><thead><tr><th>Mata pelajaran</th><th>Rata-rata (%)</th><th>Jumlah nilai</th></tr></thead><tbody>
      @forelse ($grades as $g)<tr><td>{{ $g->subject_name }}</td><td><b>{{ $g->average_score }}</b></td><td>{{ $g->total_items }}</td></tr>
      @empty<tr><td colspan="3" class="empty-cell">Belum ada nilai.</td></tr>@endforelse
    </tbody></table></div></div>
  <div class="report-section"><h2>C. Riwayat pengumpulan tugas</h2>
    <div class="table-wrap"><table><thead><tr><th>Tugas</th><th>Mata pelajaran</th><th>Dikirim</th><th>Nilai</th><th>Umpan balik</th></tr></thead><tbody>
      @forelse ($submissions as $s)<tr><td>{{ $s->title }}</td><td>{{ $s->subject_name }}</td><td>{{ formatDateTime($s->submitted_at) }}</td><td>{{ $s->score === null ? 'Menunggu' : $s->score.' / '.$s->max_score }}</td><td>{{ $s->feedback ?? '-' }}</td></tr>
      @empty<tr><td colspan="5" class="empty-cell">Belum ada pengumpulan tugas.</td></tr>@endforelse
    </tbody></table></div></div>
  <div class="report-sign">
    <div><span>Wali kelas</span><div class="sign-space"></div><b>{{ $student->homeroom_teacher ?? '................' }}</b></div>
    <div><span>Kepala sekolah</span><div class="sign-space"></div><b>................</b></div>
  </div>
  <p class="report-note">Dicetak dari Sistem Informasi Sekolah Cerdas pada {{ now()->locale('id')->translatedFormat('j F Y H:i') }}. Dokumen ini dihasilkan otomatis oleh sistem.</p>
</div>
@endsection
