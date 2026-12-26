@extends('layouts.app')
@section('title', 'Perbandingan Kemiripan Jawaban')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">DETEKSI KEMIRIPAN</div>
    <h1>Perbandingan Jawaban</h1>
    <p>{{ $sub->student_name }} ({{ ($sub->level_code ? $sub->level_code.' ' : '').$sub->class_name }}) · {{ $sub->assignment_title }}</p>
  </div>
  <div class="form-actions no-print"><a class="btn btn-ghost" href="/teacher/submissions?highlight={{ $sub->id }}">Kembali</a></div>
</div>

<div class="panel">
  <h2>Catatan Penting</h2>
  <p class="muted" style="margin:0;">Hasil ini hanya <b>indikasi kemiripan</b>, bukan bukti kecurangan. Guru tetap menentukan keputusan akhir. Tugas pilihan ganda tidak dibandingkan sebagai teks kemiripan.</p>
</div>

<div class="panel">
  <h2>Urutan Pengumpulan (Tugas Sama, Lintas Kelas)</h2>
  <div class="table-wrap"><table><thead><tr><th>#</th><th>Siswa</th><th>Kelas</th><th>Waktu Kumpul</th></tr></thead><tbody>
    @foreach($order as $i => $o)
      <tr class="{{ (int)$o->id === (int)$sub->id ? 'row-highlight' : '' }}">
        <td>{{ $i+1 }}</td>
        <td>{{ $o->student_name }} @if((int)$o->id === (int)$sub->id)<span class="muted">(sedang dilihat)</span>@endif</td>
        <td>{{ ($o->level_code ? $o->level_code.' ' : '').$o->class_name }}</td>
        <td>{{ formatDateTime($o->submitted_at) }}</td>
      </tr>
    @endforeach
  </tbody></table></div>
</div>

<div class="panel">
  <h2>Hasil Perbandingan</h2>
  @forelse($checks as $ck)
    <div style="padding:14px; border:1px solid {{ (float)$ck->similarity_percent > 75 ? '#FCA5A5' : 'rgba(15,23,42,.08)' }}; border-radius:14px; margin-bottom:12px; background:{{ (float)$ck->similarity_percent > 75 ? '#FEF2F2' : '#F8FAFC' }};">
      <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:8px;">
        <strong>{{ $ck->other_name }}</strong>
        <span class="muted small">{{ ($ck->other_level ? $ck->other_level.' ' : '').$ck->other_class }}</span>
        <span class="muted small">Kumpul: {{ formatDateTime($ck->other_submitted_at) }}</span>
        <span style="display:inline-flex; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; background:{{ (float)$ck->similarity_percent > 75 ? '#DC2626' : '#E2E8F0' }}; color:{{ (float)$ck->similarity_percent > 75 ? '#fff' : '#334155' }};">{{ number_format((float)$ck->similarity_percent,2) }}%</span>
        @if((float)$ck->similarity_percent > 75)<span class="small" style="color:#B91C1C; font-weight:700;">Perlu pemeriksaan</span>@endif
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div>
          <div class="small" style="font-weight:700; margin-bottom:4px;">Jawaban {{ $sub->student_name }}</div>
          <div style="white-space:pre-line; background:#fff; border:1px solid rgba(15,23,42,.08); border-radius:10px; padding:10px; min-height:80px;">{{ $text ?: '-' }}</div>
        </div>
        <div>
          <div class="small" style="font-weight:700; margin-bottom:4px;">Jawaban {{ $ck->other_name }}</div>
          <div style="white-space:pre-line; background:#fff; border:1px solid rgba(15,23,42,.08); border-radius:10px; padding:10px; min-height:80px;">{{ $otherTexts[$ck->compared_submission_id] ?? '-' }}</div>
        </div>
      </div>
    </div>
  @empty
    <div class="empty-state">Belum ada data pembanding. Kemiripan dihitung saat siswa mengumpulkan (jawaban teks/esai, minimal 30 karakter normalisasi).</div>
  @endforelse
</div>
@endsection