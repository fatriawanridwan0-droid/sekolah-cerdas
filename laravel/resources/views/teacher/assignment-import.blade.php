@extends('layouts.app')
@section('title','Import Soal dari Dokumen')
@section('content')
<div class="page-heading"><div><div class="eyebrow">IMPORT SOAL</div><h1>Import dari Dokumen / Teks</h1><p>Unggah TXT/DOCX/PDF teks (maks 10 MB) atau tempel teks. Gambar/PDF hasil scan belum bisa OCR otomatis — tempel hasil OCR manual pada kolom teks. Hasil akan ditampilkan sebagai pratinjau yang bisa diedit sebelum disimpan.</p></div><div class="form-actions no-print"><a class="btn btn-ghost" href="/teacher/assignments">Kembali</a></div></div>
<div class="panel">
<form method="post" action="/teacher/assignments/import/preview" enctype="multipart/form-data" class="form-grid">@csrf
<label class="span-2">File dokumen<input type="file" name="document" accept=".txt,.md,.csv,.docx,.pdf,.jpg,.jpeg,.png,.gif,.webp,.bmp"></label>
<label class="span-2">Atau tempel teks soal<textarea name="raw_text" rows="14" placeholder="1. Isi pertanyaan...&#10;A. Opsi A&#10;B. Opsi B&#10;Jawaban: A&#10;&#10;2. Pertanyaan esai..."></textarea></label>
<div class="span-2 muted small">Format parsing: nomor soal (1. / 1) ), opsi A./B., baris Jawaban:/Kunci:. Soal tanpa opsi otomatis menjadi esai. Selalu periksa hasil pratinjau sebelum menyimpan.</div>
<div class="form-actions span-2"><button class="btn btn-primary">Buat Pratinjau</button></div>
</form></div>
@endsection
