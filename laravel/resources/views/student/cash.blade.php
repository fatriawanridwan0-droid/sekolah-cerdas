@extends('layouts.app')
@section('title', 'Kas Kelas')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">KAS KELAS</div>
    <h1>Kas Kelas</h1>
    <p>{{ $isBendahara ? 'Kelola rancangan tagihan kas kelas. Rancangan butuh persetujuan guru sebelum tampil ke siswa.' : 'Lihat tagihan kas kelas Anda.' }}</p>
  </div>
  @if($isBendahara)<span class="pill pill-green">Bendahara</span>@endif
</div>

@if($isBendahara)
<div class="panel">
  <div class="panel-head"><div><h2>Buat Rancangan Tagihan</h2><p>Status awal: pending persetujuan wali kelas/guru.</p></div></div>
  <form method="post" action="/student/cash/plans" class="form-grid">@csrf
    <label>Judul tagihan<input class="input-control" name="title" required maxlength="180" placeholder="Contoh: Kas bulan Januari"></label>
    <label>Nominal (Rp)<input class="input-control" type="number" name="amount" min="0" step="1000" required></label>
    <label>Jatuh tempo<input class="input-control" type="date" name="due_date"></label>
    <label class="span-2">Keterangan<textarea class="input-control" name="description" rows="2"></textarea></label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Kirim untuk Persetujuan</button></div>
  </form>
</div>
@endif

@php
$totalPlans = $plans->count();
$myPaid = $myCharges->where('status','paid')->count();
$myUnpaid = $myCharges->where('status','unpaid')->count();
@endphp
<div class="stats-grid stats-three" style="margin-bottom:18px;">
  <div class="stat-card"><span class="stat-label">Total Tagihan</span><strong>{{ $totalPlans }}</strong><small>item</small></div>
  <div class="stat-card"><span class="stat-label">Lunas (saya)</span><strong>{{ $myPaid }}</strong><small>tagihan</small></div>
  <div class="stat-card"><span class="stat-label">Belum Bayar (saya)</span><strong>{{ $myUnpaid }}</strong><small>tagihan</small></div>
</div>
<div class="panel">
  <div class="panel-head"><div><h2>Daftar Tagihan / Rancangan</h2><p>{{ $plans->count() }} item.</p></div><a class="btn btn-light btn-sm" href="/student/cash/export">Ekspor CSV</a></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Judul</th><th>Nominal</th><th>Jatuh Tempo</th><th>Status</th><th>Pembuat</th><th>{{ $isBendahara ? 'Aksi/Status Bayar' : 'Status Saya' }}</th></tr></thead><tbody>
    @forelse($plans as $p)
      @php($my = $myCharges->get($p->id))
      <tr>
        <td><b>{{ $p->title }}</b><div class="table-sub">{{ $p->description }}</div></td>
        <td class="mono">Rp {{ number_format((float)$p->amount,0,',','.') }}</td>
        <td>{{ $p->due_date ?? '-' }}</td>
        <td><span class="pill {{ $p->status==='approved' ? 'pill-green' : ($p->status==='pending_approval' ? 'pill-blue' : '') }}">{{ $p->status }}</span></td>
        <td>{{ $p->creator_name }}</td>
        <td>
          @if($isBendahara)
            @if($p->status === 'approved')
              <details>
                <summary class="btn btn-light btn-xs">Kelola pembayaran</summary>
                <div style="margin-top:8px;">
                  @foreach(($allChargesByPlan[$p->id] ?? collect()) as $c)
                    @php($stu = $students->firstWhere('id', $c->student_id))
                    <div style="display:flex;gap:8px;align-items:center;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border-soft);">
                      <span>{{ $stu->full_name ?? 'Siswa #'.$c->student_id }} <small class="mono">{{ $stu->identifier ?? '' }}</small></span>
                      <span>
                        @if($c->status==='paid')
                          <span class="status status-on">Lunas</span>
                          <form method="post" action="/student/cash/charges/{{ $c->id }}/unpaid" style="display:inline;">@csrf<button class="btn btn-ghost btn-xs" type="submit">Batal Lunas</button></form>
                        @else
                          <form method="post" action="/student/cash/charges/{{ $c->id }}/paid" style="display:inline;">@csrf<button class="btn btn-primary btn-xs" type="submit">Tandai Lunas</button></form>
                        @endif
                      </span>
                    </div>
                  @endforeach
                </div>
              </details>
            @else
              <span class="muted small">Menunggu persetujuan</span>
            @endif
          @else
            @if($my)
              <span class="status {{ $my->status==='paid' ? 'status-on' : 'status-off' }}">{{ $my->status==='paid' ? 'Lunas' : 'Belum bayar' }}</span>
            @else
              <span class="muted">-</span>
            @endif
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty-cell">Belum ada data kas.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@endsection
