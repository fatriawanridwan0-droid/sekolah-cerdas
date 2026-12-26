@extends('layouts.app')
@section('title', 'Persetujuan Kas')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">WALI KELAS / GURU</div>
    <h1>Persetujuan Kas Kelas</h1>
    <p>Setujui rancangan tagihan kas dari bendahara sebelum ditampilkan ke siswa.</p>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Rancangan / Tagihan Kas</h2><p>{{ $plans->count() }} item.</p></div></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Kelas</th><th>Judul</th><th>Nominal</th><th>Jatuh Tempo</th><th>Dibuat oleh</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($plans as $p)
      <tr>
        <td>{{ $p->level_code }} · {{ $p->class_name }}</td>
        <td><b>{{ $p->title }}</b><div class="table-sub">{{ $p->description }}</div></td>
        <td class="mono">Rp {{ number_format((float)$p->amount,0,',','.') }}</td>
        <td>{{ $p->due_date ?? '-' }}</td>
        <td>{{ $p->creator_name }}</td>
        <td><span class="pill {{ $p->status==='approved' ? 'pill-green' : ($p->status==='pending_approval' ? 'pill-blue' : '') }}">{{ $p->status }}</span></td>
        <td>
          @if($p->status === 'pending_approval')
            <div class="table-actions">
              <form method="post" action="/teacher/cash-approvals/{{ $p->id }}/approve">@csrf<button class="btn btn-primary btn-xs" type="submit">Setujui</button></form>
              <form method="post" action="/teacher/cash-approvals/{{ $p->id }}/reject">@csrf<button class="btn btn-danger btn-xs" type="submit">Tolak</button></form>
            </div>
          @else
            <span class="muted small">-</span>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty-cell">Belum ada rancangan kas.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@endsection
