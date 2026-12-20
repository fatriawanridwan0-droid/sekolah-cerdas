@extends('layouts.app')
@section('title', 'Riwayat Pengumpulan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">RIWAYAT PENGUMPULAN</div><h1>{{ $assignment->title }}</h1><p>Setiap kali Anda mengirim ulang tugas, versi sebelumnya diarsipkan di halaman ini.</p></div><div class="form-actions no-print"><a class="btn btn-ghost" href="/student/assignments">Kembali ke Tugas</a></div></div>
<div class="panel"><h2>Versi saat ini</h2>
@if (! $current)
  <div class="empty-state">Belum ada pengumpulan.</div>
@else
  <div class="table-wrap"><table><thead><tr><th>Dikirim</th><th>Jawaban</th><th>Lampiran</th><th>Nilai</th><th>Umpan balik</th></tr></thead><tbody><tr><td>{{ formatDateTime($current->submitted_at) }}</td><td>{{ $current->answer_text ?? '-' }}</td><td>@if ($current->stored_file_name)<a href="/files/{{ urlencode($current->stored_file_name) }}">{{ $current->original_file_name ?? 'Lampiran' }}</a>@else - @endif</td><td>{{ $current->score === null ? 'Menunggu' : $current->score.' / '.$current->max_score }}</td><td>{{ $current->feedback ?? '-' }}</td></tr></tbody></table></div>
@endif</div>
<div class="panel"><h2>Versi sebelumnya ({{ $versions->count() }})</h2><div class="table-wrap"><table><thead><tr><th>Dikirim</th><th>Jawaban</th><th>Lampiran</th><th>Nilai</th><th>Umpan balik</th><th>Diarsipkan</th></tr></thead><tbody>
@forelse ($versions as $v)
  <tr><td>{{ formatDateTime($v->submitted_at) }}</td><td>{{ $v->answer_text ?? '-' }}</td><td>@if ($v->stored_file_name)<a href="/files/{{ urlencode($v->stored_file_name) }}">{{ $v->original_file_name ?? 'Lampiran' }}</a>@else - @endif</td><td>{{ $v->score ?? '-' }}</td><td>{{ $v->feedback ?? '-' }}</td><td>{{ formatDateTime($v->archived_at) }}</td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada versi lama. Riwayat muncul setelah Anda mengirim ulang tugas.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
