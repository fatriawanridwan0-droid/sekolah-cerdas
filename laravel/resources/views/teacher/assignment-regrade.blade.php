@extends('layouts.app')
@section('title','Regrade & Rekomendasi Esai')
@section('content')
<div class="page-heading"><div><div class="eyebrow">REGRADE</div><h1>Regrade PG &amp; Rekomendasi Esai</h1><p>{{ $assignment->title }} · {{ $submissionCount }} pengumpulan</p></div><div class="form-actions no-print"><a class="btn btn-ghost" href="/teacher/assignments/{{ $assignment->id }}">Detail Tugas</a><a class="btn btn-ghost" href="/teacher/submissions">Pemeriksaan</a></div></div>
<div class="alert alert-warning">PG dihitung ulang dari kunci di bawah. Pengumpulan yang <b>sudah direview</b> hanya diberi rekomendasi — skor akhir tidak diubah. Esai hanya menghasilkan <b>rekomendasi heuristik kata kunci</b>; nilai akhir tetap ditentukan guru.</div>
<div class="panel">
<form method="post" action="/teacher/assignments/{{ $assignment->id }}/regrade" enctype="multipart/form-data" class="form-grid">@csrf
<div class="span-2"><h3 style="margin:0 0 8px;">Kunci Jawaban PG</h3>
@foreach($questions->where('type','mcq') as $q)
<div style="padding:10px;border:1px solid rgba(15,23,42,.08);border-radius:10px;margin-bottom:8px;background:#F8FAFC;">
<strong>{{ $loop->iteration }}. {{ $q->prompt }}</strong>
<div style="margin-top:6px;display:flex;gap:12px;flex-wrap:wrap;">
@foreach(($options[$q->id] ?? collect()) as $opt)
<label class="check-label"><input type="radio" name="key[{{ $q->id }}]" value="{{ $opt->id }}" {{ $opt->is_correct ? 'checked' : '' }}> {{ $opt->option_key }}. {{ $opt->option_text }}</label>
@endforeach
</div></div>
@endforeach
@if($questions->where('type','mcq')->isEmpty())<p class="muted">Tidak ada soal PG pada tugas ini.</p>@endif
</div>
<label class="span-2">Atau upload kunci CSV (format: nomor huruf, contoh baris: 1,A lalu 2,C — satu per baris)<input type="file" name="key_csv" accept=".csv,.txt"></label>
<div class="span-2"><h3 style="margin:0 0 8px;">Soal Esai (rekomendasi dari rubrik)</h3>
@foreach($questions->where('type','essay') as $q)
<div style="padding:10px;border:1px solid rgba(15,23,42,.08);border-radius:10px;margin-bottom:8px;background:#F8FAFC;"><strong>{{ $loop->iteration }}. {{ $q->prompt }}</strong><div class="small muted" style="margin-top:4px;">Rubrik/kata kunci: {{ $q->rubric ?: '(kosong — rekomendasi tidak tersedia)' }} · Bobot {{ $q->points }}</div></div>
@endforeach
@if($questions->where('type','essay')->isEmpty())<p class="muted">Tidak ada soal esai pada tugas ini.</p>@endif
</div>
<div class="form-actions span-2"><button class="btn btn-primary">Hitung Ulang PG &amp; Buat Rekomendasi Esai</button></div>
</form></div>
@endsection
