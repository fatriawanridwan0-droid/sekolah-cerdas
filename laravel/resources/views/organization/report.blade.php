@extends('layouts.app')

@section('title', 'Laporan Organisasi - Kelas {{ $classId }}')
@section('content')

<div class="page-heading">
  <div>
    <div class="eyebrow">ORGANISASI &amp; TATA KELAS</div>
    <h1>Laporan Organisasi Kelas {{ $classId }}</h1>
    <p>Status keanggotaan jabatan dan pemegang posisi aktif</p>
  </div>
</div>

@if($canManage)
<div class="panel">
  <div class="panel-head"><div><h2>Ringkasan</h2></div></div>
  <div class="panel-body">
    <p>Jumlah pemegang posisi <strong>Ketua Kelas</strong> aktif: {{ $ketuaCount }}</p>
    <p>Total posisi aktif untuk kelas ini: {{ count($positionData) }}</p>
  </div>
</div>
@endif

@if(count($positionData) > 0)
<div class="panel">
  <div class="panel-head"><div><h2>Posisi & Pemegang</h2></div></div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Posisi</th>
          <th>Kode</th>
          <th>Pemegang</th>
        </tr>
      </thead>
      <tbody>
        @foreach($positionData as $p)
        <tr>
          <td>{{ $p['name'] }} <span class="mono">{{ $p['code'] }}</span></td>
          <td>{{ optional($p['code']) }}</td>
          <td>
            @if(count($p['holders']) > 0)
              @foreach($p['holders'] as $h)
                <span class="pill pill-small pill-blue" style="margin-right: 4px;">{{ $h }}</span>
              @endforeach
            @else
              <span class="muted">Belum ada</span>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

@if($canManage)
<div class="panel">
  <div class="panel-head"><div><h2>Detail Keanggotaan</h2></div></div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Posisi</th>
          <th>Kode</th>
          <th>Pemegang Keanggotaan</th>
        </tr>
      </thead>
      <tbody>
        @foreach($positionData as $p)
        <tr>
          <td>{{ $p['name'] }}</td>
          <td>{{ $p['code'] }}</td>
          <td>
            @if(count($p['holders']) > 0)
              @foreach($p['holders'] as $h)
                <span class="pill pill-small pill-green" style="margin-right: 2px;">{{ $h }}</span>
              @endforeach
            @else
              <span class="muted">Tidak terdaftar</span>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

@endsection