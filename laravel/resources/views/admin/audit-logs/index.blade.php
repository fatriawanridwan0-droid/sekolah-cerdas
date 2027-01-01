@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">AUDIT & MONITORING</div>
    <h1>Log Aktivitas</h1>
    <p>Riwayat aktivitas sistem (aksi, user, tabel/entity, link, IP/perangkat, detail JSON). Klik <b>Detail</b> untuk melihat data lengkap.</p>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Filter Log</h2>
      <p>{{ $logs->total() }} log ditemukan.</p>
    </div>
  </div>
  <form method="get" action="/admin/audit-logs" class="form-grid" style="align-items:end;">
    <label>Cari (event/user/IP/detail)
      <input class="input-control" type="text" name="q" value="{{ $q }}" placeholder="contoh: user_created / 127.0.0.1 / nama">
    </label>
    <label>Aksi
      <select class="input-control" name="action">
        <option value="">Semua aksi</option>
        @foreach ($actions as $a)
          <option value="{{ $a }}" @selected($action === $a)>{{ strtoupper($a) }}</option>
        @endforeach
      </select>
    </label>
    <label>Event type
      <input class="input-control" type="text" name="event_type" value="{{ $event }}" placeholder="contoh: admin.user_">
    </label>
    <label>Actor (user)
      <select class="input-control" name="actor_id">
        <option value="">Semua user</option>
        @foreach ($actors as $ac)
          <option value="{{ $ac->id }}" @selected((string)$actor === (string)$ac->id)>{{ $ac->full_name }} ({{ $ac->identifier }})</option>
        @endforeach
      </select>
    </label>
    <label>Dari tanggal
      <input class="input-control" type="date" name="date_from" value="{{ $dateFrom }}">
    </label>
    <label>Sampai tanggal
      <input class="input-control" type="date" name="date_to" value="{{ $dateTo }}">
    </label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Terapkan</button>
      <a class="btn btn-light" href="/admin/audit-logs">Reset</a>
    </div>
  </form>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Daftar Log</h2>
      <p>Menampilkan data terbaru dulu. Kolom detail lengkap dibuka via popup.</p>
    </div>
    <div class="form-actions">
      <a class="btn btn-light btn-sm" href="/admin/queue-settings">Log Cronjob / Antrean</a>
    </div>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>User</th>
          <th>Aksi</th>
          <th>Status/Respon</th>
          <th>Event</th>
          <th>Tabel/Entity</th>
          <th>ID</th>
          <th>Link</th>
          <th>IP / Perangkat</th>
          <th>Detail</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($logs as $log)
          @php
            $d = json_decode($log->details ?? '{}', true);
            if (!is_array($d)) $d = [];
            $act = $d['action'] ?? \App\Support\Audit::inferAction((string) $log->event_type);
            $actClass = match($act) {
              'created' => 'status-on',
              'updated', 'created_or_updated' => 'pill-blue',
              'deleted', 'failed', 'error' => 'status-off',
              'login', 'logout' => 'pill-green',
              default => ''
            };
            $ua = (string) ($d['user_agent'] ?? '');
            $uaShort = $ua !== '' ? (strlen($ua) > 40 ? substr($ua, 0, 40) . '…' : $ua) : '-';
            $path = $d['path'] ?? ($d['url'] ?? '-');
            $pathShort = is_string($path) && strlen($path) > 45 ? substr($path, 0, 45) . '…' : ($path ?: '-');
            $statusCode = $d['status_code'] ?? ($d['response']['status_code'] ?? null);
            $statusText = $d['status_text'] ?? (($statusCode >= 200 && $statusCode < 300) ? 'OK' : ($statusCode ? 'Status '.$statusCode : '-'));
            $statusClass = ($act === 'failed' || $act === 'error' || ($statusCode && $statusCode >= 400)) ? 'status-off' : (( $statusCode && $statusCode >= 200 && $statusCode < 400) ? 'status-on' : '');
          @endphp
          <tr>
            <td class="mono" style="white-space:nowrap;">{{ $log->created_at }}</td>
            <td>
              <b>{{ $log->actor_name ?? 'Sistem/Guest' }}</b>
              <div class="table-sub mono">{{ $log->actor_identifier ?? '-' }} @if($log->actor_role) · {{ $log->actor_role }} @endif</div>
            </td>
            <td><span class="pill {{ $actClass }}">{{ strtoupper($act) }}</span></td>
            <td>
              @if($statusCode || $statusText !== '-')
                <span class="pill {{ $statusClass }}">{{ $statusText }}{{ $statusCode ? ' ('.$statusCode.')' : '' }}</span>
              @else
                <span class="muted">-</span>
              @endif
            </td>
            <td class="mono">{{ $log->event_type }}</td>
            <td>{{ $log->entity_type ?? '-' }}</td>
            <td class="mono">{{ $log->entity_id ?? '-' }}</td>
            <td title="{{ $d['url'] ?? '' }}">
              <span class="mono">{{ $d['method'] ?? '-' }}</span>
              <div class="table-sub mono">{{ $pathShort }}</div>
            </td>
            <td>
              <div class="mono">{{ $log->ip_address ?? '-' }}</div>
              <div class="table-sub" title="{{ e($ua) }}">{{ e($uaShort) }}</div>
            </td>
            <td>
              <button type="button" class="btn btn-light btn-xs" data-audit-detail="{{ $log->id }}">Detail</button>
            </td>
          </tr>
        @empty
          <tr><td colspan="10" class="empty-cell">Belum ada log.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div style="margin-top:14px;">
    {{ $logs->links() }}
  </div>
</div>

<div id="auditDetailModal" class="scu-backdrop" hidden>
  <div class="scu-dialog" role="dialog" aria-modal="true" aria-labelledby="auditDetailTitle" style="max-width:980px;">
    <div class="scu-head">
      <h2 id="auditDetailTitle">Detail Log Aktivitas</h2>
      <button type="button" class="btn btn-ghost btn-xs" id="auditDetailClose">Tutup</button>
    </div>
    <div id="auditDetailBody" class="small muted">Memuat detail...</div>
  </div>
</div>

<style>
#auditDetailModal.scu-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:1200;display:flex;align-items:center;justify-content:center;padding:20px;overflow:auto;}
#auditDetailModal.scu-backdrop[hidden]{display:none !important;}
#auditDetailModal .scu-dialog{background:#fff;border-radius:20px;border:1px solid var(--border-soft);box-shadow:var(--shadow-lg);width:min(980px,100%);max-height:calc(100vh - 40px);overflow:auto;padding:20px 22px;margin:auto;}
#auditDetailModal .scu-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--border-soft);}
#auditDetailModal .scu-head h2{margin:0;font-size:1.2rem;}
.audit-detail-grid { display:grid; grid-template-columns: 190px 1fr; gap:8px 14px; margin-bottom:14px; }
.audit-detail-grid .k { color: var(--text-muted); font-weight:700; font-size:12px; text-transform:uppercase; letter-spacing:.04em; }
.audit-detail-grid .v { color: var(--text-main); word-break: break-word; }
.audit-json { background:#0F172A; color:#E2E8F0; border-radius:14px; padding:14px; overflow:auto; max-height:45vh; font-size:12px; line-height:1.6; border:1px solid rgba(15,23,42,.2); }
.audit-section-title { font-size:13px; font-weight:800; margin:14px 0 8px; color:var(--text-main); }
@media (max-width: 700px){ .audit-detail-grid{ grid-template-columns: 1fr; } #auditDetailModal .scu-dialog{padding:16px;} }
</style>

@push('scripts')
<script>
(function(){
  var modal = document.getElementById('auditDetailModal');
  var body = document.getElementById('auditDetailBody');
  var closeBtn = document.getElementById('auditDetailClose');
  function close(){ modal.hidden = true; body.innerHTML = ''; }
  function esc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
  function row(k,v){ return '<div class="k">'+esc(k)+'</div><div class="v">'+(v||'-')+'</div>'; }
  closeBtn.addEventListener('click', close);
  modal.addEventListener('click', function(e){ if(e.target === modal) close(); });
  document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && !modal.hidden) close(); });

  document.querySelectorAll('[data-audit-detail]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var id = btn.getAttribute('data-audit-detail');
      modal.hidden = false;
      body.innerHTML = '<span class="muted">Memuat detail...</span>';
      fetch('/admin/audit-logs/' + encodeURIComponent(id), { headers: { 'Accept': 'application/json' }})
        .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
        .then(function(d){
          var actor = d.actor || {};
          var actorText = (actor.name || 'Sistem/Guest') + (actor.identifier ? ' ('+actor.identifier+')' : '') + (actor.role ? ' · '+actor.role : '') + (actor.email ? ' · '+actor.email : '');
          var details = d.details || {};
          var statusCode = d.status_code || details.status_code || (details.response && details.response.status_code) || '';
          var statusText = d.status_text || details.status_text || (statusCode ? (statusCode >= 200 && statusCode < 400 ? 'OK' : 'Error/Failed') : '-');
          var validation = details.validation_errors || (details.response && details.response.validation_errors) || [];
          var html = '';
          html += '<div class="audit-detail-grid">';
          html += row('ID Log', esc(d.id));
          html += row('Waktu', esc(d.created_at));
          html += row('Aksi', '<span class="pill">'+esc(String(d.action||'').toUpperCase())+'</span>');
          html += row('Status / Respon Server', '<span class="pill">'+esc(statusText + (statusCode ? ' ('+statusCode+')' : ''))+'</span>');
          html += row('Event', '<span class="mono">'+esc(d.event_type)+'</span>');
          html += row('User / Actor', esc(actorText));
          html += row('Actor ID', esc(actor.id));
          html += row('Tabel/Entity', esc(d.entity_type));
          html += row('Entity ID', esc(d.entity_id));
          html += row('Method', '<span class="mono">'+esc(d.method || details.method || '-')+'</span>');
          html += row('Route', '<span class="mono">'+esc(d.route || details.route || '-')+'</span>');
          html += row('Path', '<span class="mono">'+esc(d.path || details.path || '-')+'</span>');
          html += row('URL / Link', '<span class="mono">'+esc(d.url || details.url || '-')+'</span>');
          html += row('IP Address', '<span class="mono">'+esc(d.ip_address || details.ip_address || '-')+'</span>');
          html += row('Perangkat / User Agent', esc(d.user_agent || details.user_agent || '-'));
          html += row('Referrer', '<span class="mono">'+esc(d.referrer || details.referrer || '-')+'</span>');
          html += '</div>';
          if (validation && validation.length) {
            html += '<div class="audit-section-title">Validation / Error Message</div>';
            html += '<div class="alert alert-danger" style="margin-bottom:12px;"><span>'+esc(validation.join(' | '))+'</span></div>';
          }
          if (details.error && details.error.message) {
            html += '<div class="audit-section-title">Error</div>';
            html += '<div class="alert alert-danger" style="margin-bottom:12px;"><span>'+esc((details.error.type||'Error')+': '+details.error.message)+'</span></div>';
          }
          html += '<div class="audit-section-title">Detail JSON (semua data tercatat)</div>';
          html += '<pre class="audit-json">'+esc(d.details_pretty || JSON.stringify(details || {}, null, 2))+'</pre>';
          if (!d.method && !details.method) {
            html += '<p class="small muted" style="margin-top:10px;">Catatan: field request/response lengkap belum ada pada log lama (sebelum pembaruan logging).</p>';
          }
          body.innerHTML = html;
        })
        .catch(function(err){
          body.innerHTML = '<div class="alert alert-danger"><span>Gagal memuat detail log: '+esc(err.message)+'</span></div>';
        });
    });
  });
})();
</script>
@endpush
@endsection
