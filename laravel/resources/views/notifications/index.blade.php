@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PUSAT NOTIFIKASI</div>
    <h1>Notifikasi</h1>
    <p>Persetujuan, pengumuman, dan pembaruan aktivitas Anda.</p>
  </div>
  <form method="post" action="/notifications/read-all">@csrf<button class="btn btn-light btn-sm" type="submit">Tandai semua dibaca</button></form>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Daftar Notifikasi</h2><p>{{ $unread }} belum dibaca.</p></div></div>
  @forelse ($notifications as $n)
    @php
      $data = json_decode($n->data ?? '{}', true);
      if (!is_array($data)) $data = [];
    @endphp
    <div class="notif-item {{ $n->is_read ? '' : 'unread' }}">
      <div style="display:flex; gap:12px; align-items:flex-start;">
        <div class="notif-dot" style="{{ $n->is_read ? 'background:#CBD5E1;' : '' }}"></div>
        <div>
          <div class="notif-title">{{ $n->title }}</div>
          @if($n->body)<div class="muted" style="margin-bottom:6px; white-space:pre-line;">{{ $n->body }}</div>@endif
          <div class="notif-meta">
            <span class="mono">{{ $n->created_at }}</span>
            @if($n->type) Â· <span>{{ $n->type }}</span> @endif
            @if($n->link) Â· <a href="{{ $n->link }}">Buka</a> @endif
          </div>
        </div>
      </div>
      <div>
        @if(!$n->is_read)
          <form method="post" action="/notifications/{{ $n->id }}/read">@csrf<button class="btn btn-ghost btn-xs" type="submit">Tandai dibaca</button></form>
        @else
          <span class="muted small">Dibaca</span>
        @endif
      </div>
    </div>
  @empty
    <div class="empty-state">Belum ada notifikasi.</div>
  @endforelse
</div>
@endsection
