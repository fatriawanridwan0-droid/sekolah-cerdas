@extends('layouts.app')
@section('title', 'Laporan Perpustakaan')
@section('content')
@php($u = auth()->user())
@php($queryString = http_build_query(request()->only(['date_from', 'date_to', 'loan_type', 'status'])))
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN</div>
    <h1>Laporan Perpustakaan</h1>
    <p>Rekap koleksi, peminjaman, keterlambatan, dan denda. Ekspor laporan dalam format PDF atau Excel.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.dashboard') }}">Dashboard</a>
    @can('library.report.export')
      <a class="btn btn-light btn-sm" href="{{ route('library.reports.exportPdf') }}{{ $queryString ? '?' . $queryString : '' }}">Ekspor PDF</a>
      <a class="btn btn-primary btn-sm" href="{{ route('library.reports.exportExcel') }}{{ $queryString ? '?' . $queryString : '' }}">Ekspor Excel</a>
    @endcan
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <span class="stat-label">Total Koleksi Aktif</span>
    <strong>{{ number_format($totalBooks, 0, ',', '.') }}</strong>
    <small>{{ $totalPhysicalBooks }} fisik &middot; {{ $totalDigitalBooks }} digital</small>
  </div>
  <div class="stat-card">
    <span class="stat-label">Salinan Fisik</span>
    <strong>{{ number_format($totalCopies, 0, ',', '.') }}</strong>
    <small>{{ number_format($totalDigitalLicenses, 0, ',', '.') }} lisensi digital</small>
  </div>
  <div class="stat-card">
    <span class="stat-label">Peminjaman Aktif</span>
    <strong>{{ number_format($activeLoans, 0, ',', '.') }}</strong>
    <small>{{ $overdueLoans }} terlambat &middot; {{ $returnedLoans }} sudah kembali</small>
  </div>
  <div class="stat-card">
    <span class="stat-label">Denda</span>
    <strong>Rp {{ number_format($unpaidFines, 0, ',', '.') }}</strong>
    <small>Belum lunas &middot; lunas Rp {{ number_format($paidFines, 0, ',', '.') }}</small>
  </div>
</div>

<div class="panel">
  <h2>Filter Laporan</h2>
  <form method="get" action="{{ route('library.reports.index') }}" class="toolbar-form">
    <label>Dari tanggal pinjam
      <input type="date" name="date_from" value="{{ $dateFrom }}">
    </label>
    <label>Sampai tanggal pinjam
      <input type="date" name="date_to" value="{{ $dateTo }}">
    </label>
    <label>Jenis peminjaman
      <select name="loan_type">
        <option value="">Semua</option>
        <option value="fisik" @selected(request('loan_type') === 'fisik')>Fisik</option>
        <option value="digital" @selected(request('loan_type') === 'digital')>Digital</option>
      </select>
    </label>
    <label>Status
      <select name="status">
        <option value="">Semua</option>
        @foreach (['active' => 'Aktif', 'overdue' => 'Terlambat', 'returned' => 'Sudah Kembali', 'lost' => 'Hilang'] as $value => $label)
          <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <button class="btn btn-primary" type="submit">Terapkan</button>
    <a class="btn btn-light" href="{{ route('library.reports.index') }}">Reset</a>
  </form>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Status Koleksi</h2>
      <p>Jumlah buku berdasarkan status katalog.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Status Buku</th><th>Jumlah</th></tr></thead>
      <tbody>
      @forelse ($booksByStatus as $status => $count)
        <tr><td>{{ $library->getBookStatusLabel($status) }}</td><td>{{ number_format($count, 0, ',', '.') }}</td></tr>
      @empty
        <tr><td colspan="2" class="empty-cell">Belum ada data buku.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Daftar Peminjaman (10 Terbaru)</h2>
      <p>Gunakan tombol ekspor untuk mengunduh seluruh data sesuai filter.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Siswa</th><th>Buku</th><th>Jenis</th><th>Tanggal Pinjam</th><th>Jatuh Tempo / Berakhir</th><th>Tanggal Kembali</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($loans as $loan)
        @php($book = $loan->resolvedBook())
        <tr>
          <td>{{ $loan->student?->full_name ?? '-' }}<br><span class="muted small">{{ $loan->student?->identifier }}</span></td>
          <td>{{ $book?->title ?? '-' }}</td>
          <td><span class="badge">{{ $loan->loan_type === 'digital' ? 'Digital' : 'Fisik' }}</span></td>
          <td>{{ $loan->loan_date?->format('d M Y') ?? '-' }}</td>
          <td>
            @if ($loan->loan_type === 'digital')
              {{ $loan->expires_at?->format('d M Y H:i') ?? '-' }}
            @else
              {{ $loan->due_date?->format('d M Y') ?? 'Tanpa jatuh tempo' }}
            @endif
          </td>
          <td>{{ $loan->return_date?->format('d M Y') ?? '-' }}</td>
          <td>{{ $library->getLoanStatusLabel($loan->status) }}</td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty-cell">Belum ada data peminjaman.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
