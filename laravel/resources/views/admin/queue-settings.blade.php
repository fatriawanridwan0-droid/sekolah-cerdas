@extends('layouts.app')
@section('title','Pengaturan Antrean & OCR')
@section('content')
<div class="page-heading"><div><div class="eyebrow">SUPER ADMIN</div><h1>Pengaturan Antrean &amp; OCR</h1><p>Halaman ini hanya untuk Super Admin. Saklar di bawah mengontrol fitur OCR (langsung & massal/bulk) dan deteksi kemiripan.</p></div></div>

<div class="panel">
<h2>Saklar Fitur</h2>
<form method="post" action="/admin/queue-settings" class="form-grid">@csrf
<label class="check-label"><input type="checkbox" name="ocr_enabled" value="1" {{ $settings['ocr_enabled'] ? 'checked' : '' }}> OCR aktif (gambar & PDF scan)</label>
<label class="check-label"><input type="checkbox" name="ocr_bulk_enabled" value="1" {{ $settings['ocr_bulk_enabled'] ? 'checked' : '' }}> OCR massal / bulk upload aktif</label>
<label class="check-label"><input type="checkbox" name="similarity_enabled" value="1" {{ $settings['similarity_enabled'] ? 'checked' : '' }}> Deteksi kemiripan jawaban aktif</label>
<div class="form-actions span-2"><button class="btn btn-primary">Simpan Pengaturan</button></div>
</form>
<p class="muted small" style="margin-top:8px;">Saat saklar dimatikan: import gambar/PDF scan tidak di-OCR (guru diminta tempel teks manual), bulk upload ditolak, dan pengumpulan siswa tidak memicu cek kemiripan baru.</p>
</div>

<div class="panel">
<h2>Status Antrean</h2>
<div class="table-wrap"><table><tbody>
<tr><th style="width:240px;">Menunggu (queued)</th><td><strong>{{ (int)($counts->queued_count ?? 0) }}</strong></td></tr>
<tr><th>Sedang diproses</th><td><strong>{{ (int)($counts->processing_count ?? 0) }}</strong></td></tr>
<tr><th>Berhasil (succeeded)</th><td><strong>{{ (int)($counts->succeeded_count ?? 0) }}</strong></td></tr>
<tr><th>Gagal (failed)</th><td><strong>{{ (int)($counts->failed_count ?? 0) }}</strong></td></tr>
<tr><th>Baris di tabel jobs Laravel</th><td>{{ $jobsInQueue }}</td></tr>
</tbody></table></div>
</div>

<div class="panel">
<h2>Riwayat Pekerjaan (assignment_job_runs)</h2>
<form method="get" action="/admin/queue-settings" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
<select name="status"><option value="">Semua status</option>@foreach(['queued','processing','succeeded','failed'] as $s)<option value="{{ $s }}" {{ $statusFilter===$s?'selected':'' }}>{{ $s }}</option>@endforeach</select>
<select name="job_type"><option value="">Semua jenis</option>@foreach(['similarity','regrade','ocr_import'] as $t)<option value="{{ $t }}" {{ $typeFilter===$t?'selected':'' }}>{{ $t }}</option>@endforeach</select>
<button class="btn btn-light btn-sm">Filter</button>
</form>
<div class="table-wrap"><table><thead><tr><th>#</th><th>Jenis</th><th>Status</th><th>Oleh</th><th>Percobaan</th><th>Info</th><th>Dibuat</th><th></th></tr></thead><tbody>
@forelse($runs as $r)
<tr>
<td>{{ $r->id }}</td><td class="mono">{{ $r->job_type }}</td>
<td><span style="display:inline-flex;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700;background:{{ $r->status==='succeeded' ? '#DCFCE7;color:#166534' : ($r->status==='failed' ? '#FEE2E2;color:#B91C1C' : ($r->status==='processing' ? '#DBEAFE;color:#1D4ED8' : '#FEF3C7;color:#92400E')) }};">{{ $r->status }}</span></td>
<td>{{ $r->actor_name ?? '-' }}<div class="small muted">{{ $r->actor_identifier ?? '' }}</div></td>
<td>{{ $r->attempts }}</td>
<td class="small">
@php($payload = json_decode((string)($r->payload ?? ''), true) ?: [])
@php($result = json_decode((string)($r->result ?? ''), true) ?: [])
@if($r->job_type === 'ocr_import'){{ $payload['original_name'] ?? '-' }}@if(!empty($result['questions']))<div>Soal terdeteksi: {{ $result['questions'] }}</div>@endif
@elseif($r->job_type === 'regrade')Tugas #{{ $r->assignment_id }}
@elseif($r->job_type === 'similarity')Pengumpulan #{{ $r->submission_id }}
@endif
@if($r->error_message)<div style="color:#B91C1C;">{{ \Illuminate\Support\Str::limit($r->error_message, 120) }}</div>@endif
</td>
<td class="small">{{ formatDateTime($r->created_at) }}</td>
<td>@if($r->status === 'failed')<form method="post" action="/admin/queue-settings/runs/{{ $r->id }}/retry">@csrf<button class="btn btn-light btn-xs">Antrekan Ulang</button></form>@endif</td>
</tr>
@empty
<tr><td colspan="8"><div class="empty-state">Belum ada pekerjaan.</div></td></tr>
@endforelse
</tbody></table></div>
<div style="margin-top:12px;">{{ $runs->links() }}</div>
</div>
@endsection
