@extends('layouts.app')
@section('title', 'Perpustakaan')
@section('content')
@php($u = auth()->user())
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN</div>
    <h1>Dashboard Perpustakaan</h1>
    <p>Ringkasan katalog, peminjaman, denda, dan anggaran perpustakaan sekolah.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    @can('library.books.view')
      <a class="btn btn-light btn-sm" href="{{ route('library.books.index') }}">Katalog Buku</a>
    @endcan
    @can('library.loans.create')
      <a class="btn btn-primary btn-sm" href="{{ route('library.loans.create') }}">Pinjam Buku</a>
    @endcan
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <span class="stat-label">Koleksi Aktif</span>
    <strong>{{ number_format($stats['total_books'], 0, ',', '.') }}</strong>
    <small>{{ $stats['physical_books'] }} fisik &middot; {{ $stats['digital_books'] }} digital</small>
  </div>
  @if ($personalView ?? $isStudent)
    <div class="stat-card">
      <span class="stat-label">Pinjaman Aktif Saya</span>
      <strong>{{ number_format($stats['my_active_loans'], 0, ',', '.') }}</strong>
      <small>Maksimal 3 peminjaman aktif</small>
    </div>
    <div class="stat-card">
      <span class="stat-label">Denda Belum Lunas Saya</span>
      <strong>Rp {{ number_format($stats['my_unpaid_fines'], 0, ',', '.') }}</strong>
      <small>Bayar melalui petugas perpustakaan</small>
    </div>
  @else
    <div class="stat-card">
      <span class="stat-label">Peminjaman Aktif</span>
      <strong>{{ number_format($stats['active_loans'], 0, ',', '.') }}</strong>
      <small>{{ $stats['overdue_loans'] }} terlambat</small>
    </div>
    <div class="stat-card">
      <span class="stat-label">Denda Belum Lunas</span>
      <strong>Rp {{ number_format($stats['unpaid_fines'], 0, ',', '.') }}</strong>
      <small>{{ $unpaidFineCount }} transaksi denda</small>
    </div>
    <div class="stat-card">
      <span class="stat-label">Salinan Tersedia</span>
      <strong>{{ number_format($stats['available_copies'], 0, ',', '.') }}</strong>
      <small>dari {{ number_format($stats['total_copies'], 0, ',', '.') }} salinan fisik</small>
    </div>
  @endif
</div>

@if (! $isStudent && \Illuminate\Support\Facades\Gate::forUser($u)->allows('library.budget.view'))
<div class="stats-grid stats-three">
  <div class="stat-card">
    <span class="stat-label">Anggaran Menunggu Proses</span>
    <strong>Rp {{ number_format($stats['budget_pending'], 0, ',', '.') }}</strong>
    <small>{{ $pendingProposalCount }} usulan berstatus pending/verified</small>
  </div>
  <div class="stat-card">
    <span class="stat-label">Anggaran Disetujui</span>
    <strong>Rp {{ number_format($stats['budget_approved'], 0, ',', '.') }}</strong>
    <small>usulan yang disetujui kepala sekolah</small>
  </div>
  <div class="stat-card">
    <span class="stat-label">Realisasi Anggaran</span>
    <strong>Rp {{ number_format($stats['budget_realized'], 0, ',', '.') }}</strong>
    <small>transaksi berstatus selesai</small>
  </div>
</div>
@endif

@if ($recentLoans->isNotEmpty())
<div class="panel">
  <div class="panel-head">
    <div>
      <h2>{{ ($personalView ?? $isStudent) ? 'Peminjaman Saya' : 'Peminjaman Terbaru' }}</h2>
      <p>Status peminjaman terakhir.</p>
    </div>
    @can('library.loans.view')
      <a class="btn btn-light btn-sm" href="{{ route('library.loans.index') }}">Lihat semua</a>
    @endcan
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Peminjam</th><th>Buku</th><th>Jenis</th><th>Tanggal Pinjam</th><th>Jatuh Tempo / Berakhir</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      @foreach ($recentLoans as $loan)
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
          <td>
            <span class="status {{ $loan->status === 'returned' ? 'status-success' : ($loan->status === 'overdue' ? 'status-danger' : ($loan->status === 'active' ? 'status-active' : 'status-inactive')) }}">
              {{ $library->getLoanStatusLabel($loan->status) }}
            </span>
          </td>
          <td><a class="btn btn-light btn-xs" href="{{ route('library.loans.show', $loan) }}">Detail</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

@if ($recentBooks->isNotEmpty())
<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Koleksi Terbaru</h2>
      <p>Buku yang baru ditambahkan ke katalog.</p>
    </div>
    @can('library.books.view')
      <a class="btn btn-light btn-sm" href="{{ route('library.books.index') }}">Lihat katalog</a>
    @endcan
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Judul</th><th>Penulis</th><th>Jenis</th><th>Kategori</th><th>Aksi</th></tr></thead>
      <tbody>
      @foreach ($recentBooks as $book)
        <tr>
          <td><b>{{ $book->title }}</b></td>
          <td>{{ $book->author ?: '-' }}</td>
          <td><span class="badge">{{ $book->book_type === 'digital' ? 'Digital' : 'Fisik' }}</span></td>
          <td>{{ $book->category ?: '-' }}</td>
          <td><a class="btn btn-light btn-xs" href="{{ route('library.books.show', $book) }}">Detail</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif
@endsection
