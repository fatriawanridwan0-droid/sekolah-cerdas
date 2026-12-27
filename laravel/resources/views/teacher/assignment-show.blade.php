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
    <a class="btn btn-ghost" href="/teacher/assignments?{{ http_build_query(request()->except(['submission_status', 'page'])) }}">Kembali</a>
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
    <tr><th>Total siswa target</th><td>{{ $targetCount }}</td></tr>
    <tr><th>Belum mengumpulkan</th><td>{{ max(0, $targetCount - $submissionCount) }}</td></tr>
    <tr><th>Instruksi</th><td style="white-space:pre-line;">{{ $assignment->description ?? '-' }}</td></tr>
  </tbody></table></div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Pengumpulan siswa</h2><p>{{ $submissionCount }} dari {{ $targetCount }} siswa target telah mengumpulkan.</p></div></div>
  <search>
    <form method="get" action="/teacher/assignments/{{ $assignment->id }}" class="form-actions" aria-label="Filter pengumpulan siswa">
      @foreach(request()->except(['submission_status', 'page']) as $key => $value)
        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
      @endforeach
      <label>Filter status
        <select name="submission_status">
          @foreach(['all'=>'Semua siswa','submitted'=>'Sudah mengumpulkan','missing'=>'Belum mengumpulkan','late'=>'Terlambat','pending_review'=>'Menunggu penilaian','graded'=>'Sudah dinilai','revision'=>'Perlu perbaikan'] as $value => $label)
            <option value="{{ $value }}" {{ $submissionFilter === $value ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </label>
      <button class="btn btn-primary" type="submit">Terapkan</button>
    </form>
  </search>
  <div class="table-wrap" role="region" aria-label="Rincian pengumpulan per siswa" tabindex="0">
    <table>
      <caption>Rincian pengumpulan tugas per siswa</caption>
      <thead><tr><th scope="col">Nama Siswa</th><th scope="col">NIS/NISN</th><th scope="col">Waktu Kumpul</th><th scope="col">File/Jawaban</th><th scope="col">Status</th><th scope="col">Nilai</th><th scope="col">Penilaian</th><th scope="col">Kumpul Ulang</th><th scope="col">Aksi</th></tr></thead>
      <tbody>
      @forelse($studentRows as $student)
        @php
          $status = $student->submission_status ?? null;
          $isLate = $student->submitted_at && strtotime($student->submitted_at) > strtotime($assignment->due_at);
          $statusLabel = !$student->submission_id ? 'Belum mengumpulkan' : ($isLate ? 'Terlambat' : (['submitted'=>'Sudah mengumpulkan','accepted'=>'Diterima','revision'=>'Perlu perbaikan','rejected'=>'Ditolak'][$status] ?? 'Sudah mengumpulkan'));
        @endphp
        <tr>
          <td>{{ $student->student_name }}</td>
          <td>{{ $student->student_identifier ?: '-' }}</td>
          <td>{{ $student->submitted_at ? formatDateTime($student->submitted_at) : '-' }}</td>
          <td>
            @if($student->answer_text)<div style="white-space:pre-line;">{{ $student->answer_text }}</div>@endif
            @if($student->stored_file_name)
              <a class="btn btn-ghost btn-xs" href="/files/{{ rawurlencode($student->stored_file_name) }}" target="_blank" rel="noopener">{{ $student->original_file_name ?: 'Buka lampiran' }}</a>
            @endif
            @php($digitalAnswers = $student->submission_id ? ($answersBySubmission[$student->submission_id] ?? collect()) : collect())
            @if($digitalAnswers->isNotEmpty())
              <details style="margin-top:6px;">
                <summary>Jawaban digital ({{ $digitalAnswers->count() }} soal)</summary>
                @foreach($digitalAnswers as $answer)
                  <div class="small" style="margin-top:6px;">
                    <b>{{ $answer->prompt }}</b><br>
                    {{ $answer->type === 'mcq' ? trim(($answer->option_key ? $answer->option_key.'. ' : '').($answer->option_text ?? '-')) : ($answer->answer_text ?? '-') }}
                    @if(!is_null($answer->is_correct))<span> · {{ $answer->is_correct ? 'Benar' : 'Salah' }}</span>@endif
                  </div>
                @endforeach
              </details>
            @endif
            @if(!$student->answer_text && !$student->stored_file_name && $digitalAnswers->isEmpty())<span class="muted">-</span>@endif
          </td>
          <td>{{ $statusLabel }}@if($student->review_reason)<small class="table-sub">{{ $student->review_reason }}</small>@endif</td>
          <td>{{ $student->score === null ? '-' : rtrim(rtrim(number_format((float)$student->score, 2, '.', ''), '0'), '.') }}</td>
          <td>{{ !$student->submission_id ? '-' : ($student->graded_at ? 'Sudah dinilai' : ($status === 'submitted' ? 'Menunggu penilaian' : 'Belum dinilai')) }}</td>
          <td>{{ (int)$student->resubmission_count }}</td>
          <td>@if($student->submission_id)<a class="btn btn-light btn-xs" href="/teacher/submissions?assignment_id={{ $assignment->id }}&amp;highlight={{ $student->submission_id }}">Periksa</a>@else<span class="muted">-</span>@endif</td>
        </tr>
      @empty
        <tr><td colspan="9" class="empty-cell">Tidak ada siswa yang cocok dengan filter ini.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $studentRows, 'label' => 'siswa'])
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