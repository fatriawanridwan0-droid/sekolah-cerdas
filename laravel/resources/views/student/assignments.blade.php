@extends('layouts.app')
@section('title', 'Tugas dan PR')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KEGIATAN BELAJAR</div><h1>Tugas dan PR</h1><p>Tugas dari guru untuk kelas Anda. Perhatikan tanggal batas pengumpulan.</p></div></div>
<div class="assignment-list">
@forelse ($assignments as $a)
  @php($late = strtotime((string) $a->due_at) < time())
  <article class="panel assignment-item">
    <div class="assignment-meta"><span class="pill pill-blue">{{ $a->subject_name }}</span><span class="muted small">Guru: {{ $a->teacher_name }}</span><span class="muted small">Tenggat: {{ formatDateTime($a->due_at) }}</span></div>
    <h2>{{ $a->title }}</h2><p>{{ $a->description ?? 'Tidak ada instruksi tambahan.' }}</p>
    @if ($a->submission_id)
      <div class="alert alert-success compact">Sudah dikumpulkan pada {{ formatDateTime($a->submitted_at) }} &middot; Nilai: {{ $a->score ?? 'Menunggu penilaian' }}
      @if ($a->feedback)<br>Umpan balik: {{ $a->feedback }}@endif
      @if ((int) $a->version_count > 0)<br><a href="/student/assignments/{{ $a->id }}/history">Riwayat versi pengumpulan ({{ $a->version_count }})</a>@endif
      </div>
    @elseif ($late)
      <div class="alert alert-warning compact">Tenggat sudah lewat. Pengiriman dapat dicatat sebagai terlambat.</div>
    @endif
    <form method="post" action="/student/assignments/{{ $a->id }}/submit" enctype="multipart/form-data" class="form-stack">@csrf
      <label>Jawaban / catatan<textarea name="answer_text" rows="2" placeholder="Tuliskan jawaban atau keterangan pengumpulan"></textarea></label>
      <label>Lampiran (opsional)<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.docx,.pptx,.xlsx"></label>
      <div class="form-actions"><button class="btn btn-primary btn-sm">{{ $a->submission_id ? 'Perbarui Pengumpulan' : 'Kirim Tugas' }}</button>
      @if ($a->stored_file_name)<a href="/files/{{ urlencode($a->stored_file_name) }}">Lihat lampiran terkirim</a>@endif
      </div>
    </form>
  </article>
@empty
  <div class="panel empty-state">Belum ada tugas untuk kelas Anda.</div>
@endforelse
</div>
@endsection
