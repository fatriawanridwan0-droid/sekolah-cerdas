@extends('layouts.app')
@section('title', 'Tugas dan PR')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KEGIATAN BELAJAR</div><h1>Tugas dan PR</h1><p>Tugas dari guru untuk Anda. Kerjakan soal digital atau kirim jawaban/lampiran sesuai instruksi.</p></div></div>
<div class="assignment-list">
@forelse ($assignments as $a)
  @php
    $late = strtotime((string) $a->due_at) < time();
    $status = $a->submission_status ?? ($a->submission_id ? 'submitted' : null);
    $statusMap = [
      'submitted' => ['label' => 'Menunggu Pemeriksaan', 'bg' => '#EFF6FF', 'color' => '#1D4ED8'],
      'accepted' => ['label' => 'Diterima', 'bg' => '#ECFDF5', 'color' => '#15803D'],
      'revision' => ['label' => 'Perlu Revisi', 'bg' => '#FFFBEB', 'color' => '#B45309'],
      'rejected' => ['label' => 'Ditolak', 'bg' => '#FEF2F2', 'color' => '#B91C1C'],
    ];
    $st = $status ? ($statusMap[$status] ?? $statusMap['submitted']) : null;
    $scoreVal = $a->score !== null ? (float)$a->score : null;
    $cat = null;
    if ($status === 'accepted' && $scoreVal !== null) {
      if ($scoreVal <= 60) $cat = ['label'=>'Perlu Bimbingan','color'=>'#DC2626','bg'=>'#FEF2F2'];
      elseif ($scoreVal <= 75) $cat = ['label'=>'Cukup','color'=>'#D97706','bg'=>'#FFFBEB'];
      elseif ($scoreVal <= 80) $cat = ['label'=>'Baik','color'=>'#16A34A','bg'=>'#F0FDF4'];
      else $cat = ['label'=>'Sangat Baik','color'=>'#2563EB','bg'=>'#EFF6FF'];
    }
    $allowResubmit = (bool)($a->allow_resubmit ?? true);
    $canResubmit = true;
    if ($status === 'accepted') $canResubmit = false;
    if ($status === 'rejected' && !$allowResubmit) $canResubmit = false;
    $questions = ($questionsByAssignment[$a->id] ?? collect());
    $isDigital = in_array(($a->assignment_type ?? 'legacy'), ['mcq','essay','mixed'], true) && $questions->count() > 0;
  @endphp
  <article class="panel assignment-item">
    <div class="assignment-meta">
      <span class="pill pill-blue">{{ $a->subject_name }}</span>
      <span class="muted small">Guru: {{ $a->teacher_name }}</span>
      <span class="muted small">Tenggat: {{ formatDateTime($a->due_at) }}</span>
      @if(($a->assignment_type ?? 'legacy') !== 'legacy')<span class="pill" style="background:#F1F5F9;color:#334155;">{{ strtoupper($a->assignment_type) }}</span>@endif
      @if(($a->kind ?? '') === 'pr')<span class="pill" style="background:#FEF3C7;color:#92400E;">PR</span>@endif
    </div>
    <h2>{{ $a->title }}</h2><p>{{ $a->description ?? 'Tidak ada instruksi tambahan.' }}</p>

    @if ($a->submission_id)
      <div class="alert {{ $status==='accepted' ? 'alert-success' : ($status==='rejected' ? 'alert-danger' : ($status==='revision' ? 'alert-warning' : 'alert-info')) }} compact">
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:6px;">
          <strong>Status:</strong>
          <span style="display:inline-flex; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:700; background:{{ $st['bg'] }}; color:{{ $st['color'] }};">{{ $st['label'] }}</span>
          @if($cat)
            <span style="display:inline-flex; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:700; background:{{ $cat['bg'] }}; color:{{ $cat['color'] }};">{{ $cat['label'] }}</span>
          @endif
        </div>
        <div>Dikumpulkan pada {{ formatDateTime($a->submitted_at) }}.</div>
        <div>Nilai: {{ $scoreVal !== null ? rtrim(rtrim(number_format($scoreVal,2,'.',''),'0'),'.') : ($status === 'accepted' ? 'Belum dinilai' : 'Menunggu penilaian') }}</div>
        @if ($a->review_reason)<div>{{ $status === 'rejected' ? 'Alasan penolakan' : 'Alasan revisi' }}: {{ $a->review_reason }}</div>@endif
        @if ($a->feedback)<div>Catatan guru: {{ $a->feedback }}</div>@endif
        <div style="margin-top:6px;"><a href="/student/assignments/{{ $a->id }}/history">Lihat detail / riwayat pengumpulan</a></div>
      </div>
    @elseif ($late)
      <div class="alert alert-warning compact">Tenggat sudah lewat. Pengiriman dapat dicatat sebagai terlambat.</div>
    @endif

    @if($canResubmit)
      <form method="post" action="/student/assignments/{{ $a->id }}/submit" enctype="multipart/form-data" class="form-stack">@csrf
        @if($isDigital)
          <div style="padding:12px; border:1px solid rgba(15,23,42,.08); border-radius:14px; background:#F8FAFC;">
            <strong>Soal Digital ({{ $questions->count() }} soal)</strong>
            <div class="stack" style="gap:12px; margin-top:10px;">
              @foreach($questions as $idx => $q)
                @php($ans = $a->submission_id ? ($myAnswers[$a->submission_id.'-'.$q->id] ?? null) : null)
                <div style="padding:12px; border:1px solid rgba(15,23,42,.06); border-radius:12px; background:#fff;">
                  <div style="font-weight:700; margin-bottom:6px;">{{ $idx+1 }}. <span style="font-weight:600;">{{ $q->prompt }}</span></div>
                  <div class="muted small" style="margin-bottom:8px;">{{ $q->type === 'mcq' ? 'Pilihan ganda' : 'Esai' }} · Bobot {{ rtrim(rtrim(number_format((float)$q->points,2,'.',''),'0'),'.') }}</div>
                  @if($q->type === 'mcq')
                    @foreach(($optionsByQuestion[$q->id] ?? collect()) as $opt)
                      <label class="check-label" style="display:flex; gap:8px; align-items:flex-start; margin-bottom:6px;">
                        <input type="radio" name="answers[{{ $q->id }}][option_id]" value="{{ $opt->id }}" {{ ($ans && (int)$ans->option_id === (int)$opt->id) ? 'checked' : '' }}>
                        <span><b>{{ $opt->option_key }}.</b> {{ $opt->option_text }}</span>
                      </label>
                    @endforeach
                  @else
                    <textarea name="answers[{{ $q->id }}][text]" rows="4" placeholder="Tulis jawaban Anda">{{ $ans->answer_text ?? '' }}</textarea>
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <label>Jawaban / catatan {{ $isDigital ? '(opsional tambahan)' : '' }}<textarea name="answer_text" rows="2" placeholder="Tuliskan jawaban atau keterangan pengumpulan"></textarea></label>
        <label>Lampiran (opsional)<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.docx,.pptx,.xlsx"></label>
        <div class="form-actions"><button class="btn btn-primary btn-sm">{{ $a->submission_id ? 'Kumpulkan Ulang / Perbarui' : 'Kirim Tugas' }}</button>
        @if ($a->stored_file_name)<a href="/files/{{ urlencode($a->stored_file_name) }}">Lihat lampiran terkirim</a>@endif
        </div>
      </form>
    @else
      <div class="muted small" style="margin-top:10px;">
        @if($status === 'accepted') Tugas sudah diterima. Pengumpulan ulang tidak diperlukan. @else Pengumpulan ulang tidak diizinkan untuk tugas ini. @endif
      </div>
      @if ($a->stored_file_name)<div style="margin-top:8px;"><a href="/files/{{ urlencode($a->stored_file_name) }}">Lihat lampiran terkirim</a></div>@endif
    @endif
  </article>
@empty
  <div class="panel empty-state">Belum ada tugas untuk kelas Anda.</div>
@endforelse
</div>
@endsection