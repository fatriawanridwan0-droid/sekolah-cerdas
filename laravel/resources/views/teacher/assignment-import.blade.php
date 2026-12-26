@extends('layouts.app')
@section('title','Import Soal dari Dokumen')
@section('content')
<div class="page-heading"><div><div class="eyebrow">IMPORT SOAL</div><h1>Import dari Dokumen / Teks</h1><p>Unggah TXT/DOCX/PDF (maks 10 MB), gambar, atau PDF hasil scan — gambar/PDF scan di-OCR otomatis. Hasil selalu tampil sebagai pratinjau yang bisa diedit sebelum disimpan. Untuk banyak file sekaligus, gunakan OCR Massal (bulk) di bawah.</p></div><div class="form-actions no-print"><a class="btn btn-ghost" href="/teacher/assignments">Kembali</a></div></div>
<div class="panel">
<form method="post" action="/teacher/assignments/import/preview" enctype="multipart/form-data" class="form-grid">@csrf
<label class="span-2">File dokumen<input type="file" name="document" accept=".txt,.md,.csv,.docx,.pdf,.jpg,.jpeg,.png,.gif,.webp,.bmp"></label>
<label class="span-2">Atau tempel teks soal<textarea name="raw_text" rows="14" placeholder="1. Isi pertanyaan...&#10;A. Opsi A&#10;B. Opsi B&#10;Jawaban: A&#10;&#10;2. Pertanyaan esai..."></textarea></label>
<div class="span-2 muted small">Format parsing: nomor soal (1. / 1) ), opsi A./B., baris Jawaban:/Kunci:. Soal tanpa opsi otomatis menjadi esai. Selalu periksa hasil pratinjau sebelum menyimpan.</div>
<div class="form-actions span-2"><button class="btn btn-primary">Buat Pratinjau</button></div>
</form></div>

<div class="panel">
<h2>OCR Massal (Bulk) — Antrean Job</h2>
@if($ocrBulkEnabled ?? true)
<form method="post" action="/teacher/assignments/import/bulk" enctype="multipart/form-data" class="form-grid">@csrf
<label class="span-2">Pilih banyak file sekaligus (maks 20 file, 10 MB/file)<input type="file" name="documents[]" multiple required accept=".txt,.md,.csv,.docx,.pdf,.jpg,.jpeg,.png,.gif,.webp,.bmp"></label>
<div class="span-2 muted small">Setiap file masuk antrean OCR terpisah dan diproses di background. Anda menerima notifikasi saat selesai, lalu klik “Buat Pratinjau” pada barisnya.</div>
<div class="form-actions span-2"><button class="btn btn-primary">Masukkan ke Antrean OCR</button></div>
</form>
@else
<p class="muted">Fitur OCR massal sedang dimatikan oleh Super Admin. Gunakan import satu file di atas.</p>
@endif
</div>

@if(!empty($ocrRuns) && $ocrRuns->isNotEmpty())
<div class="panel">
<h2>Pekerjaan OCR Massal Saya</h2>
<div class="table-wrap"><table><thead><tr><th>#</th><th>File</th><th>Status</th><th>Hasil</th><th>Dibuat</th><th></th></tr></thead><tbody>
@foreach($ocrRuns as $run)
@php($payload = json_decode((string)($run->payload ?? ''), true) ?: [])
@php($result = json_decode((string)($run->result ?? ''), true) ?: [])
<tr class="{{ (int)$run->id === (int)($highlightRun ?? 0) ? 'row-highlight' : '' }}">
<td>{{ $run->id }}</td>
<td>{{ $payload['original_name'] ?? '-' }}</td>
<td><span style="display:inline-flex;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700;background:{{ $run->status==='succeeded' ? '#DCFCE7;color:#166534' : ($run->status==='failed' ? '#FEE2E2;color:#B91C1C' : ($run->status==='processing' ? '#DBEAFE;color:#1D4ED8' : '#FEF3C7;color:#92400E')) }};">{{ $run->status }}</span></td>
<td class="small">@if($run->status==='succeeded'){{ $result['questions'] ?? 0 }} soal terdeteksi@elseif($run->status==='failed')<span style="color:#B91C1C;">{{ \Illuminate\Support\Str::limit($run->error_message ?? 'Gagal', 140) }}</span>@else—@endif</td>
<td class="small">{{ formatDateTime($run->created_at) }}</td>
<td>@if($run->status==='succeeded')<form method="post" action="/teacher/assignments/import/preview">@csrf<input type="hidden" name="run_id" value="{{ $run->id }}"><button class="btn btn-light btn-xs">Buat Pratinjau</button></form>@endif</td>
</tr>
@endforeach
</tbody></table></div>
</div>
@endif
@endsection
