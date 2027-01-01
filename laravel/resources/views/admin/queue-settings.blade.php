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
<form method="get" action="/admin/queue-settings" class="form-grid" style="align-items:end;margin-bottom:12px;">
<label>Status<select name="status"><option value="">Semua status</option>@foreach(['queued','processing','succeeded','failed'] as $s)<option value="{{ $s }}" {{ $statusFilter===$s?'selected':'' }}>{{ $s }}</option>@endforeach</select></label>
<label>Jenis pekerjaan<select name="job_type"><option value="">Semua jenis</option>@foreach(['similarity','regrade','ocr_import'] as $t)<option value="{{ $t }}" {{ $typeFilter===$t?'selected':'' }}>{{ $t }}</option>@endforeach</select></label>
<label>Dari tanggal<input type="date" name="date_from" value="{{ $dateFrom }}"></label>
<label>Sampai tanggal<input type="date" name="date_to" value="{{ $dateTo }}"></label>
<div class="form-actions"><button class="btn btn-light btn-sm">Filter</button><a class="btn btn-ghost btn-sm" href="/admin/queue-settings">Reset</a></div>
</form>
<div class="table-wrap"><table><thead><tr><th>#</th><th>Jenis</th><th>Status</th><th>Oleh</th><th>Percobaan</th><th>Mulai</th><th>Selesai</th><th>Info ringkas</th><th>Detail</th></tr></thead><tbody>
@forelse($runs as $r)
@php($payload = json_decode((string)($r->payload ?? ''), true) ?: [])
@php($result = json_decode((string)($r->result ?? ''), true) ?: [])
<tr data-payload="{{ e(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}" data-result="{{ e(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}">
<td>{{ $r->id }}</td><td class="mono">{{ $r->job_type }}</td>
<td><span style="display:inline-flex;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700;background:{{ $r->status==='succeeded' ? '#DCFCE7;color:#166534' : ($r->status==='failed' ? '#FEE2E2;color:#B91C1C' : ($r->status==='processing' ? '#DBEAFE;color:#1D4ED8' : '#FEF3C7;color:#92400E')) }};">{{ $r->status }}</span></td>
<td>{{ $r->actor_name ?? '-' }}<div class="small muted">{{ $r->actor_identifier ?? '' }}</div></td>
<td>{{ $r->attempts }}</td>
<td class="small">{{ $r->started_at ? formatDateTime($r->started_at) : '-' }}</td>
<td class="small">{{ $r->finished_at ? formatDateTime($r->finished_at) : '-' }}</td>
<td class="small">
@if($r->job_type === 'ocr_import'){{ $payload['original_name'] ?? '-' }}@if(!empty($result['questions']))<div>Soal terdeteksi: {{ $result['questions'] }}</div>@endif
@elseif($r->job_type === 'regrade')Tugas #{{ $r->assignment_id }}
@elseif($r->job_type === 'similarity')Pengumpulan #{{ $r->submission_id }}
@endif
@if($r->error_message)<div style="color:#B91C1C;">{{ \Illuminate\Support\Str::limit($r->error_message, 120) }}</div>@endif
</td>
<td>
  <button type="button" class="btn btn-light btn-xs" data-job-detail="{{ $r->id }}">Detail</button>
  @if($r->status === 'failed')<form method="post" action="/admin/queue-settings/runs/{{ $r->id }}/retry" style="margin-top:6px;">@csrf<button class="btn btn-ghost btn-xs">Antrekan Ulang</button></form>@endif
</td>
</tr>
@empty
<tr><td colspan="9"><div class="empty-state">Belum ada pekerjaan.</div></td></tr>
@endforelse
</tbody></table></div>
<div style="margin-top:12px;">{{ $runs->links() }}</div>
</div>

<div id="jobDetailModal" class="scu-backdrop" hidden>
  <div class="scu-dialog" role="dialog" aria-modal="true" aria-labelledby="jobDetailTitle" style="max-width:980px;">
    <div class="scu-head"><h2 id="jobDetailTitle">Detail Cronjob / Pekerjaan</h2><button type="button" class="btn btn-ghost btn-xs" id="jobDetailClose">Tutup</button></div>
    <div id="jobDetailBody" class="small muted">Memuat detail...</div>
  </div>
</div>

<style>
#jobDetailModal.scu-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:1200;display:flex;align-items:center;justify-content:center;padding:20px;overflow:auto}
#jobDetailModal.scu-backdrop[hidden]{display:none!important}
#jobDetailModal .scu-dialog{background:#fff;border-radius:20px;border:1px solid var(--border-soft);box-shadow:var(--shadow-lg);width:min(980px,100%);max-height:calc(100vh - 40px);overflow:auto;padding:20px 22px;margin:auto}
#jobDetailModal .scu-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--border-soft)}
#jobDetailModal .scu-head h2{margin:0;font-size:1.2rem}
.job-detail-grid{display:grid;grid-template-columns:190px 1fr;gap:8px 14px;margin-bottom:14px}
.job-detail-grid .k{color:var(--text-muted);font-weight:700;font-size:12px;text-transform:uppercase}
.job-detail-grid .v{word-break:break-word}
.job-json{background:#0F172A;color:#E2E8F0;border-radius:14px;padding:14px;overflow:auto;max-height:45vh;font-size:12px;line-height:1.6}
@media(max-width:700px){.job-detail-grid{grid-template-columns:1fr}}
</style>

<script>
(function(){
  var modal=document.getElementById('jobDetailModal'),body=document.getElementById('jobDetailBody'),closeButton=document.getElementById('jobDetailClose');
  function close(){modal.hidden=true;body.innerHTML='';}
  function esc(value){return String(value==null?'':value).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  function row(label,value){return '<div class="k">'+esc(label)+'</div><div class="v">'+esc(value==null||value=== ''?' - ':value)+'</div>'; }
  closeButton.addEventListener('click',close);
  modal.addEventListener('click',function(e){if(e.target===modal)close();});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!modal.hidden)close();});
  document.querySelectorAll('[data-job-detail]').forEach(function(button){
    button.addEventListener('click',function(){
      var id=button.getAttribute('data-job-detail'),rowElement=button.closest('tr');
      modal.hidden=false;
      var html='<div class="job-detail-grid">';
      html+=row('ID',id);
      html+=row('Jenis',rowElement.cells[1].textContent.trim());
      html+=row('Status',rowElement.cells[2].textContent.trim());
      html+=row('Oleh',rowElement.cells[3].textContent.trim());
      html+=row('Percobaan',rowElement.cells[4].textContent.trim());
      html+=row('Mulai',rowElement.cells[5].textContent.trim());
      html+=row('Selesai',rowElement.cells[6].textContent.trim());
      html+=row('Pesan/Error',rowElement.cells[7].textContent.trim());
      html+='</div>';
      html+='<h3>Payload JSON</h3><pre class="job-json">'+esc(rowElement.dataset.payload || '{}')+'</pre>';
      html+='<h3>Response / Result JSON</h3><pre class="job-json">'+esc(rowElement.dataset.result || '{}')+'</pre>';
      body.innerHTML=html;
    });
  });
})();
</script>
@endsection
