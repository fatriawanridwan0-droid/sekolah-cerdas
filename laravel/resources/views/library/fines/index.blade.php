@extends('layouts.app')
@section('title', 'Denda Perpustakaan')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN</div>
    <h1>Denda Keterlambatan</h1>
    <p>Denda hanya berlaku untuk buku fisik dengan kebijakan returnable dan fitur denda aktif. Peminjam hanya melihat denda atas peminjamannya sendiri.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.dashboard') }}">Dashboard</a>
  </div>
</div>

<div class="stats-grid stats-three">
  <div class="stat-card">
    <span class="stat-label">Total Belum Lunas</span>
    <strong>Rp {{ number_format((float) $unpaidTotal, 0, ',', '.') }}</strong>
    <small>seluruh denda berstatus unpaid</small>
  </div>
  <div class="stat-card">
    <span class="stat-label">Total Sudah Lunas</span>
    <strong>Rp {{ number_format((float) $paidTotal, 0, ',', '.') }}</strong>
    <small>denda berstatus paid</small>
  </div>
</div>

<div class="panel">
  <h2>Cari &amp; Filter</h2>
  <form method="get" action="{{ route('library.fines.index') }}" class="toolbar-form">
    @if ($canManageFines ?? true)
      <label>Cari peminjam (nama / kode)
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau kode peminjam">
      </label>
    @endif
    <label>Status
      <select name="status">
        <option value="">Semua</option>
        <option value="unpaid" @selected(request('status') === 'unpaid')>Belum Lunas</option>
        <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
        <option value="waived" @selected(request('status') === 'waived')>Dibebaskan</option>
      </select>
    </label>
    <label>Dari tanggal
      <input type="date" name="date_from" value="{{ request('date_from') }}">
    </label>
    <label>Sampai tanggal
      <input type="date" name="date_to" value="{{ request('date_to') }}">
    </label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn btn-light" href="{{ route('library.fines.index') }}">Reset</a>
  </form>
</div>

<div class="panel">
  <h2>Daftar Denda</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Peminjam</th><th>Buku</th><th>Jatuh Tempo</th><th>Nominal</th><th>Status</th><th>Tanggal Bayar</th><th>Aksi</th></tr></thead>
      <tbody>
      @forelse ($fines as $fine)
        @php($loan = $fine->loan)
        @php($book = $loan?->resolvedBook())
        <tr>
          <td>{{ $loan?->student?->full_name ?? '-' }}<br><span class="muted small">{{ $loan?->student?->identifier }}</span></td>
          <td>{{ $book?->title ?? '-' }}</td>
          <td>{{ $fine->due_date?->format('d M Y') ?? $loan?->due_date?->format('d M Y') ?? '-' }}</td>
          <td><b>Rp {{ number_format((float) $fine->amount, 0, ',', '.') }}</b></td>
          <td>
            <span class="status {{ $fine->status === 'paid' ? 'status-success' : ($fine->status === 'unpaid' ? 'status-danger' : 'status-inactive') }}">
              {{ ['unpaid' => 'Belum Lunas', 'paid' => 'Lunas', 'waived' => 'Dibebaskan'][$fine->status] ?? $fine->status }}
            </span>
          </td>
          <td>{{ $fine->paid_at?->format('d M Y') ?? '-' }}</td>
          <td>
            <div class="inline-actions" style="margin-top:0;">
              <a class="btn btn-light btn-xs" href="{{ route('library.fines.show', $fine) }}">Detail</a>
              @if ($loan)
                <a class="btn btn-light btn-xs" href="{{ route('library.loans.show', $loan) }}">Peminjaman</a>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty-cell">Belum ada data denda.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $fines, 'label' => 'denda'])
</div>
@endsection
