@extends('layouts.app')
@section('title', 'Flowchart Sistem')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">ALUR SISTEM</div>
    <h1>Flowchart Sistem · {{ $targetLabel }}</h1>
    <p>Alur menu yang tersedia untuk <b>{{ $targetLabel }}</b> ({{ $menuCount }} menu aktif). Pilih role lain untuk melihat alur masing-masing pengguna.</p>
  </div>
  <div class="table-actions">
    @foreach($allowedTargets as $t)
      <a href="{{ route('guide.flowchart', ['role' => $t]) }}" class="btn {{ $t === $target ? 'btn-primary' : 'btn-light' }} btn-sm">{{ $targetLabels[$t] }}</a>
    @endforeach
  </div>
</div>

<div class="panel">
  <div class="flowchart">
    <div class="flow-node flow-start">Masuk Portal (Login)</div>
    <div class="flow-arrow">↓</div>
    @foreach($flowGroups as $gi => $group)
      <div class="flow-group">
        <div class="flow-group-title">{{ $group['title'] }}</div>
        <div class="flow-items">
          @foreach($group['items'] as $item)
            <a class="flow-item" href="{{ $item['path'] }}">
              <b>{{ $item['label'] }}</b>
              <code>{{ $item['key'] }}</code>
            </a>
          @endforeach
        </div>
      </div>
      @if(! $loop->last)<div class="flow-arrow">↓</div>@endif
    @endforeach
    <div class="flow-arrow">↓</div>
    <div class="flow-node flow-end">Selesai / Kembali ke Dashboard</div>
  </div>
</div>

<style>
  .flowchart { display:flex; flex-direction:column; align-items:center; gap:6px; padding:18px 10px; }
  .flow-node { padding:10px 22px; border-radius:999px; font-weight:700; background:#EEF2FF; color:#3730A3; border:1px solid #C7D2FE; }
  .flow-end { background:#ECFDF5; color:#065F46; border-color:#A7F3D0; }
  .flow-arrow { font-size:20px; color:#94A3B8; line-height:1; }
  .flow-group { width:100%; max-width:900px; border:1px solid var(--border-soft); border-radius:14px; background:#FBFCFE; padding:12px 14px; }
  .flow-group-title { font-size:11px; font-weight:800; letter-spacing:.08em; color:var(--text-muted); margin-bottom:8px; text-transform:uppercase; }
  .flow-items { display:flex; flex-wrap:wrap; gap:8px; }
  .flow-item { display:inline-flex; flex-direction:column; gap:2px; padding:8px 12px; border:1px solid var(--border-soft); border-radius:10px; background:#fff; text-decoration:none; color:var(--text-main); min-width:140px; }
  .flow-item:hover { border-color:var(--primary); box-shadow:0 2px 8px rgba(79,70,229,.12); }
  .flow-item code { font-size:10.5px; color:var(--text-muted); }
</style>
@endsection
