@extends('layouts.app')
@section('title', 'Anggaran Perpustakaan')
@section('content')
@php($u = auth()->user())
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN</div>
    <h1>Anggaran Perpustakaan</h1>
    <p>Alur usulan: Kepala Perpustakaan &rarr; verifikasi TU/Sarana &rarr; persetujuan Kepala Sekolah &rarr; realisasi Keuangan.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.dashboard') }}">Dashboard</a>
    @can('library.budget.export')
      <a class="btn btn-light btn-sm" href="{{ route('library.budget.export', request()->only(['status', 'date_from', 'date_to'])) }}">Ekspor Excel Transaksi</a>
    @endcan
    @can('library.budget.create')
      <a class="btn btn-primary btn-sm" href="{{ route('library.budget.create') }}">Ajukan Usulan</a>
    @endcan
  </div>
</div>

<div class="panel">
  <h2>Cari &amp; Filter</h2>
  <form method="get" action="{{ route('library.budget.index') }}" class="toolbar-form">
    <label>Cari judul / deskripsi
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Mis. buku paket">
    </label>
    <label>Status
      <select name="status">
        <option value="">Semua</option>
        @foreach (['pending' => 'Pending', 'verified' => 'Terverifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)
          <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <label>Jenis usulan
      <select name="type">
        <option value="">Semua</option>
        @foreach (['buku_baru' => 'Buku Baru', 'penggantian' => 'Penggantian', 'nonaktifan' => 'Nonaktifan', 'sarana' => 'Sarana'] as $value => $label)
          <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn btn-light" href="{{ route('library.budget.index') }}">Reset</a>
  </form>
</div>

<div class="panel">
  <h2>Usulan Anggaran</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Judul</th><th>Jenis</th><th>Nominal</th><th>Pengusul</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
      <tbody>
      @forelse ($proposals as $proposal)
        <tr>
          <td><b>{{ $proposal->title }}</b></td>
          <td>{{ ['buku_baru' => 'Buku Baru', 'penggantian' => 'Penggantian', 'nonaktifan' => 'Nonaktifan', 'sarana' => 'Sarana'][$proposal->proposal_type] ?? $proposal->proposal_type }}</td>
          <td>Rp {{ number_format((float) $proposal->amount, 0, ',', '.') }}</td>
          <td>{{ $proposal->proposedBy?->full_name ?? '-' }}</td>
          <td>
            <span class="status {{ $proposal->status === 'approved' ? 'status-success' : ($proposal->status === 'rejected' ? 'status-danger' : 'status-pending') }}">
              {{ ['pending' => 'Pending', 'verified' => 'Terverifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$proposal->status] ?? $proposal->status }}
            </span>
          </td>
          <td>{{ $proposal->created_at?->format('d M Y') ?? '-' }}</td>
          <td><a class="btn btn-light btn-xs" href="{{ route('library.budget.show', $proposal) }}">Detail</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty-cell">Belum ada usulan anggaran.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $proposals, 'label' => 'usulan'])
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Transaksi Anggaran Terbaru</h2>
      <p>Realisasi dibuat otomatis setelah usulan disetujui, lalu ditandai selesai oleh bagian keuangan.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Usulan</th><th>Jenis Transaksi</th><th>Nominal</th><th>Status</th><th>Disetujui</th><th>Selesai</th><th>Aksi</th></tr></thead>
      <tbody>
      @forelse ($transactions as $trx)
        <tr>
          <td>{{ $trx->proposal?->title ?? '-' }}</td>
          <td>{{ $trx->transaction_type }}</td>
          <td>Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}</td>
          <td>
            <span class="status {{ $trx->status === 'completed' ? 'status-success' : ($trx->status === 'rejected' ? 'status-danger' : 'status-pending') }}">{{ $trx->status }}</span>
          </td>
          <td>{{ $trx->approved_at?->format('d M Y') ?? '-' }}</td>
          <td>{{ $trx->completed_at?->format('d M Y') ?? '-' }}</td>
          <td>
            @can('library.budget.realize')
              @if (in_array($trx->status, ['approved', 'verified'], true))
                <form method="post" action="{{ route('library.budget.realize', $trx) }}" onsubmit="return confirm('Tandai transaksi ini sudah direalisasikan?')">
                  @csrf
                  <button class="btn btn-primary btn-xs" type="submit">Realisasikan</button>
                </form>
              @else
                -
              @endif
            @else
              -
            @endcan
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty-cell">Belum ada transaksi anggaran.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
