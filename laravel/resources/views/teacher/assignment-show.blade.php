@extends('layouts.app')
@section('title', 'Detail Tugas')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">DETAIL TUGAS</div>
    <h1>{{ $assignment->title }}</h1>
    <p>{{ $assignment->class_name }} · {{ $assignment->subject_name }} · {{ strtoupper($assignment->assignment_type ?? 'legacy') }}</p>
  </div>
  <div class="form-actions no-print">
    <a class="btn btn-light" href="/teacher/assignments/{{ $assignment->id }}/edit">Edit</a>
    <a class="btn btn-ghost" href="/teacher/assignments/{{ $assignment->id }}/regrade">Regrade PG &amp; Esai</a>
    <a class="btn btn-ghost" href="/teacher/assignments">Kembali</a>
  </div>
</div>

<div class="panel">
  <h2>Informasi Tugas</h2>
  <div class="table-wrap"><table><tbody>
    <tr><th style="width:220px;">Jenis</th><td>{{ $assignment->kind ?? 'tugas' }}</td></tr>
    <tr><th>Tipe</th><td>{{ $assignment->assignment_type ?? 'legacy' }}</td></tr>
    <tr><th>Status</th><td>{{ $assignment->is_published ? 'Dipublikasikan' : (($assignment->status ?? '') === 'scheduled' ? 'Terjadwal' : 'Draft') }}</td></tr>
    <tr><th>Mulai</th><td>{{ $assignment->starts_at ? formatDateTime($assignment->starts_at) : '-' }}</td></tr>
    <tr><th>Tenggat</th><td>{{ formatDateTime($assignment->due_at) }}</td></tr>
    <tr><th>Terbit terjadwal</th><td>{{ $assignment->publish_at ? formatDateTime($assignment->publish_at) : '-' }}</td></tr>
    <tr><th>Nilai maksimal</th><td>{{ $assignment->max_score }}</td></tr>
    <tr><th>Acak soal/opsi</th><td>{{ ($assignment->shuffle_questions ?? false) ? 'Soal: Ya' : 'Soal: Tidak' }} · {{ ($assignment->shuffle_options ?? false) ? 'Opsi: Ya' : 'Opsi: Tidak' }}</td></tr>
    <tr><th>Kumpul ulang</th><td>{{ ($assignment->allow_resubmit ?? true) ? 'Diizinkan' : 'Tidak' }}</td></tr>
    <tr><th>Pengumpulan</th><td>{{ $submissionCount }}</td></tr>
    <tr><th>Instruksi</th><td style="white-space:pre-line;">{{ $assignment->description ?? '-' }}</td></tr>
  </tbody></table></div>
</div>

<div class="panel">
  <h2>Penerima</h2>
  @if($recipients->whereNotNull('student_id')->count() > 0)
    <div class="table-wrap"><table><thead><tr><th>Siswa</th><th>No Induk</th></tr></thead><tbody>
      @foreach($recipients->whereNotNull('student_id') as $r)
        <tr><td>{{ $r->student_name }}</td><td class="mono">{{ $r->student_identifier }}</td></tr>
      @endforeach
    </tbody></table></div>
  @else
    <p class="muted">Tujuan: seluruh kelas ({{ $assignment->class_name }}), kecuali yang dikecualikan.</p>
  @endif
</div>

<div class="panel">
  <h2>Soal ({{ $questions->count() }})</h2>
  @forelse($questions as $idx => $q)
    <div style="padding:12px; border:1px solid rgba(15,23,42,.08); border-radius:12px; margin-bottom:10px; background:#F8FAFC;">
      <div style="font-weight:700; margin-bottom:6px;">{{ $idx+1 }}. [{{ strtoupper($q->type) }}] {{ $q->prompt }}</div>
      <div class="muted small" style="margin-bottom:8px;">Bobot: {{ rtrim(rtrim(number_format((float)$q->points,2,'.',''),'0'),'.') }}</div>
      @if($q->type === 'mcq')
        <ul style="margin:0; padding-left:18px;">
          @foreach(($qOptions[$q->id] ?? collect()) as $opt)
            <li style="margin-bottom:4px; {{ $opt->is_correct ? 'font-weight:700;color:#15803D;' : '' }}">
              {{ $opt->option_key }}. {{ $opt->option_text }} @if($opt->is_correct) (Kunci) @endif
            </li>
          @endforeach
        </ul>
      @else
        <div><b>Pedoman/kunci esai:</b> <span style="white-space:pre-line;">{{ $q->rubric ?? '-' }}</span></div>
      @endif
    </div>
  @empty
    <div class="empty-state">Belum ada soal digital (tugas mode sederhana/lampiran).</div>
  @endforelse
</div>
@endsection