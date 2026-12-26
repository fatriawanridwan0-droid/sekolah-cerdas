@extends('layouts.app')
@section('title', 'Riwayat Pengumpulan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">RIWAYAT PENGUMPULAN</div><h1>{{ $assignment->title }}</h1><p>Setiap kali Anda mengirim ulang tugas, versi sebelumnya diarsipkan di halaman ini.</p></div><div class="form-actions no-print"><a class="btn btn-ghost" href="/student/assignments">Kembali ke Tugas</a></div></div>

<div class="panel"><h2>Status Tugas Saat Ini</h2>
@if (! $current)
  <div class="empty-state">Belum ada pengumpulan.</div>
@else
  @php
    $status = $current->status ?? 'submitted';
    $statusMap = [
      'submitted' => ['label' => 'Menunggu Pemeriksaan', 'bg' => '#EFF6FF', 'color' => '#1D4ED8', 'note' => 'Tugasmu sudah terkirim dan sedang menunggu pemeriksaan guru.'],
      'accepted' => ['label' => 'Diterima', 'bg' => '#ECFDF5', 'color' => '#15803D', 'note' => 'Tugasmu telah diperiksa dan diterima oleh guru.'],
      'revision' => ['label' => 'Perlu Revisi', 'bg' => '#FFFBEB', 'color' => '#B45309', 'note' => 'Tugasmu perlu diperbaiki sesuai arahan guru.'],
      'rejected' => ['label' => 'Ditolak', 'bg' => '#FEF2F2', 'color' => '#B91C1C', 'note' => 'Tugasmu belum dapat diterima oleh guru.'],
    ];
    $st = $statusMap[$status] ?? $statusMap['submitted'];
    $scoreVal = $current->score !== null ? (float)$current->score : null;
    $cat = null;
    if ($status === 'accepted' && $scoreVal !== null) {
      if ($scoreVal <= 60) $cat = ['label'=>'Perlu Bimbingan','color'=>'#DC2626','bg'=>'#FEF2F2','msg'=>'Nilaimu masih perlu ditingkatkan. Yuk, diskusikan kembali materi ini bersama guru agar kamu lebih memahami bagian yang belum dikuasai.'];
      elseif ($scoreVal <= 75) $cat = ['label'=>'Cukup','color'=>'#D97706','bg'=>'#FFFBEB','msg'=>'Bagus, kamu sudah berusaha! Namun, masih ada beberapa hal yang perlu ditingkatkan. Yuk, lakukan latihan mandiri kembali agar hasil belajarmu semakin memuaskan.'];
      elseif ($scoreVal <= 80) $cat = ['label'=>'Baik','color'=>'#16A34A','bg'=>'#F0FDF4','msg'=>'Kerja bagus! Kamu sudah memahami materi dengan baik. Pertahankan hasil belajarmu dan terus tingkatkan kemampuanmu, ya!'];
      else $cat = ['label'=>'Sangat Baik','color'=>'#2563EB','bg'=>'#EFF6FF','msg'=>'Luar biasa! Kamu berhasil memperoleh hasil yang sangat baik. Pertahankan prestasimu dan jangan berhenti belajar. Teruslah berkembang!'];
    }
  @endphp
  <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:12px;">
    <span style="display:inline-flex; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:700; background:{{ $st['bg'] }}; color:{{ $st['color'] }};">Status: {{ $st['label'] }}</span>
    @if($cat)
      <span style="display:inline-flex; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:700; background:{{ $cat['bg'] }}; color:{{ $cat['color'] }};">{{ $cat['label'] }} ({{ rtrim(rtrim(number_format($scoreVal,2,'.',''),'0'),'.') }})</span>
    @elseif($status === 'accepted' && $scoreVal !== null)
      <span style="display:inline-flex; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:700; background:#ECFDF5; color:#15803D;">Nilai: {{ rtrim(rtrim(number_format($scoreVal,2,'.',''),'0'),'.') }} / {{ $current->max_score }}</span>
    @endif
  </div>
  <p class="muted" style="margin-bottom:12px;">{{ $st['note'] }}</p>
  @if($cat)
    <div style="padding:12px 14px; border-radius:12px; background:{{ $cat['bg'] }}; border:1px solid rgba(15,23,42,0.06); margin-bottom:12px; color:{{ $cat['color'] }}; font-weight:600;">{{ $cat['msg'] }}</div>
  @endif
  <div class="table-wrap"><table><tbody>
    <tr><th style="width:220px;">Dikirim</th><td>{{ formatDateTime($current->submitted_at) }}</td></tr>
    <tr><th>Jawaban</th><td>{{ $current->answer_text ?? '-' }}</td></tr>
    <tr><th>Lampiran</th><td>@if ($current->stored_file_name)<a href="/files/{{ urlencode($current->stored_file_name) }}">{{ $current->original_file_name ?? 'Lampiran' }}</a>@else - @endif</td></tr>
    <tr><th>Nilai</th><td>{{ $scoreVal === null ? ($status === 'accepted' ? 'Belum dinilai' : '-') : rtrim(rtrim(number_format($scoreVal,2,'.',''),'0'),'.') . ' / ' . $current->max_score }}</td></tr>
    @if($current->review_reason)<tr><th>{{ $status === 'rejected' ? 'Alasan Penolakan' : 'Alasan / Bagian yang Perlu Diperbaiki' }}</th><td>{{ $current->review_reason }}</td></tr>@endif
    <tr><th>Catatan Guru</th><td>{{ $current->feedback ?? '-' }}</td></tr>
    <tr><th>Guru</th><td>{{ $current->teacher_name ?? '-' }}</td></tr>
    <tr><th>Diperiksa pada</th><td>{{ $current->reviewed_at ? formatDateTime($current->reviewed_at) : '-' }}</td></tr>
  </tbody></table></div>
  @if(in_array($status, ['revision','rejected'], true))
    <div style="margin-top:12px; padding:12px 14px; border-radius:12px; background:#FFFBEB; border:1px solid #FDE68A; color:#92400E;">
      @if($status === 'revision')
        Silakan perbaiki tugasmu sesuai arahan guru, kemudian kumpulkan kembali dari halaman Tugas.
      @elseif(($current->allow_resubmit ?? true))
        Silakan perhatikan alasan penolakan dan arahan dari guru. Jika pengumpulan ulang diizinkan, kamu dapat memperbaiki tugas dan mengumpulkannya kembali.
      @else
        Pengumpulan ulang untuk tugas ini tidak diizinkan.
      @endif
    </div>
  @endif
@endif
</div>

@if(isset($questions) && $questions->count() > 0)
<div class="panel"><h2>Jawaban Digital</h2>
  <div class="stack" style="gap:10px;">
    @foreach($questions as $idx => $q)
      @php($a = $answers[$q->id] ?? null)
      <div style="padding:12px; border:1px solid rgba(15,23,42,.08); border-radius:12px; background:#F8FAFC;">
        <div style="font-weight:700; margin-bottom:4px;">{{ $idx+1 }}. {{ $q->prompt }}</div>
        <div class="muted small" style="margin-bottom:6px;">{{ $q->type === 'mcq' ? 'Pilihan ganda' : 'Esai' }} · Bobot {{ rtrim(rtrim(number_format((float)$q->points,2,'.',''),'0'),'.') }}</div>
        @if($q->type === 'mcq')
          <div>Jawaban: <b>{{ $a ? (($a->option_key ? $a->option_key.'. ' : '').($a->option_text ?? '-')) : '-' }}</b>
            @if($a && !is_null($a->is_correct))
              <span style="margin-left:6px; font-weight:700; color:{{ $a->is_correct ? '#15803D' : '#B91C1C' }};">{{ $a->is_correct ? 'Benar' : 'Salah' }}</span>
            @endif
          </div>
        @else
          <div style="white-space:pre-line;">Jawaban: {{ $a->answer_text ?? '-' }}</div>
        @endif
        @if(!is_null($a->score ?? null))<div class="small muted" style="margin-top:4px;">Skor: {{ rtrim(rtrim(number_format((float)$a->score,2,'.',''),'0'),'.') }} / {{ rtrim(rtrim(number_format((float)$q->points,2,'.',''),'0'),'.') }}</div>@endif
      </div>
    @endforeach
  </div>
</div>
@endif

<div class="panel"><h2>Versi sebelumnya ({{ $versions->count() }})</h2><div class="table-wrap"><table><thead><tr><th>Dikirim</th><th>Status</th><th>Jawaban</th><th>Lampiran</th><th>Nilai</th><th>Catatan/Alasan</th><th>Diarsipkan</th></tr></thead><tbody>
@forelse ($versions as $v)
  @php
    $vs = $v->status ?? 'submitted';
    $vmap = ['submitted'=>'Menunggu','accepted'=>'Diterima','revision'=>'Perlu Revisi','rejected'=>'Ditolak'];
  @endphp
  <tr><td>{{ formatDateTime($v->submitted_at) }}</td><td>{{ $vmap[$vs] ?? $vs }}</td><td>{{ $v->answer_text ?? '-' }}</td><td>@if ($v->stored_file_name)<a href="/files/{{ urlencode($v->stored_file_name) }}">{{ $v->original_file_name ?? 'Lampiran' }}</a>@else - @endif</td><td>{{ $v->score ?? '-' }}</td><td>{{ $v->review_reason ? ('Alasan: '.$v->review_reason) : ($v->feedback ?? '-') }}</td><td>{{ formatDateTime($v->archived_at) }}</td></tr>
@empty
  <tr><td colspan="7" class="empty-cell">Belum ada versi lama. Riwayat muncul setelah Anda mengirim ulang tugas.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection