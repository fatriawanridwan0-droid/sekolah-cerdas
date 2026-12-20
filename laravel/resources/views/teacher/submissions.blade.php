@extends('layouts.app')
@section('title', 'Pengumpulan Tugas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">EVALUASI TUGAS</div><h1>Pengumpulan Tugas</h1><p>Periksa jawaban siswa, unduh lampiran, dan berikan nilai serta umpan balik.</p></div></div>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Siswa</th><th>Kelas / mapel</th><th>Tugas</th><th>Waktu kirim</th><th>Jawaban / file</th><th>Penilaian</th></tr></thead><tbody>
@forelse ($submissions as $s)
  <tr><td><b>{{ $s->student_name }}</b><small class="table-sub">{{ $s->student_number }}</small></td><td>{{ $s->class_name }}<small class="table-sub">{{ $s->subject_name }}</small></td><td>{{ $s->assignment_title }}</td><td>{{ formatDateTime($s->submitted_at) }}</td>
  <td>{{ $s->answer_text ?? '-' }}@if ($s->stored_file_name)<div><a href="/files/{{ urlencode($s->stored_file_name) }}">Unduh lampiran</a></div>@endif</td>
  <td><form method="post" action="/teacher/submissions/{{ $s->id }}/grade" class="grade-inline">@csrf
    <input type="number" name="score" min="0" max="{{ $s->max_score }}" step="0.01" placeholder="Nilai" value="{{ $s->score ?? '' }}" required>
    <input name="feedback" placeholder="Umpan balik" value="{{ $s->feedback ?? '' }}">
    <button class="btn btn-primary btn-xs">Simpan</button></form><small class="table-sub">Maks. {{ $s->max_score }}</small></td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada siswa mengumpulkan tugas.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
