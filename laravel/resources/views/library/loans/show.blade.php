@extends('layouts.app')
@section('title', 'Detail Peminjaman')
@section('content')
@php($u = auth()->user())
@php($book = $loan->resolvedBook())
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; PEMINJAMAN</div>
    <h1>Detail Peminjaman</h1>
    <p>{{ $book?->title ?? 'Buku tidak ditemukan' }}</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.loans.index') }}">Kembali ke daftar</a>
    @if ($book)
      <a class="btn btn-light btn-sm" href="{{ route('library.books.show', $book) }}">Detail buku</a>
    @endif
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Informasi Peminjaman</h2>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th style="width:40%;">Peminjam</th><td>{{ $loan->student?->full_name ?? '-' }} <span class="muted small">({{ $loan->student?->identifier }})</span></td></tr>
          <tr><th>Buku</th><td><b>{{ $book?->title ?? '-' }}</b>@if ($book?->author)<br><span class="muted small">{{ $book->author }}</span>@endif</td></tr>
          <tr><th>Jenis</th><td><span class="badge">{{ $loan->loan_type === 'digital' ? 'Digital' : 'Fisik' }}</span></td></tr>
          @if ($loan->copy)
            <tr><th>Nomor salinan</th><td class="mono">{{ $loan->copy->copy_number }}</td></tr>
          @endif
          <tr><th>Tanggal pinjam</th><td>{{ $loan->loan_date?->format('d M Y') ?? '-' }}</td></tr>
          @if ($loan->loan_type === 'digital')
            <tr><th>Mulai akses</th><td>{{ $loan->started_at?->format('d M Y H:i') ?? '-' }}</td></tr>
            <tr><th>Akses berakhir</th><td>{{ $loan->expires_at?->format('d M Y H:i') ?? '-' }}</td></tr>
          @else
            <tr><th>Jatuh tempo</th><td>{{ $loan->due_date?->format('d M Y') ?? 'Tanpa jatuh tempo' }}</td></tr>
            <tr><th>Tanggal kembali</th><td>{{ $loan->return_date?->format('d M Y') ?? '-' }}</td></tr>
          @endif
          <tr>
            <th>Status</th>
            <td>
              <span class="status {{ $loan->status === 'returned' ? 'status-success' : ($loan->status === 'overdue' ? 'status-danger' : ($loan->status === 'active' ? 'status-active' : 'status-inactive')) }}">
                {{ $library->getLoanStatusLabel($loan->status) }}
              </span>
              @if ($loan->loan_type === 'digital' && $digitalExpired)
                <span class="status status-off">Masa akses berakhir</span>
              @endif
            </td>
          </tr>
          @if ($loan->notes)
            <tr><th>Catatan</th><td>{{ $loan->notes }}</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2>Aksi</h2>
    @if ($loan->loan_type === 'digital')
      @if ($canReadDigital)
        <p>Akses baca aktif hingga <b>{{ $loan->expires_at?->format('d M Y H:i') }}</b>.</p>
        <div class="inline-actions">
          <a class="btn btn-primary btn-sm" href="{{ route('library.loans.read', $loan) }}" target="_blank" rel="noopener">Baca Buku</a>
          @if ($canDownloadDigital)
            <a class="btn btn-light btn-sm" href="{{ route('library.loans.download', $loan) }}">Unduh Berkas</a>
          @else
            <span class="muted small">Unduh tidak diizinkan untuk buku ini.</span>
          @endif
        </div>
      @elseif ($digitalExpired)
        <p class="muted">Masa akses buku digital ini telah berakhir. Ajukan peminjaman baru bila masih tersedia.</p>
      @else
        <p class="muted">Peminjaman digital sudah tidak aktif.</p>
      @endif
    @else
      @if ($canReturn)
        <p>Proses pengembalian buku fisik. Buku yang kembali tidak otomatis melunasi denda yang belum dibayar.</p>
        <form method="post" action="{{ route('library.loans.return', $loan) }}" class="form-stack">
          @csrf
          <label>Tanggal pengembalian
            <input type="date" name="return_date" value="{{ old('return_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
          </label>
          <label>Catatan kondisi buku (opsional)
            <input type="text" name="condition_notes" value="{{ old('condition_notes') }}" maxlength="500" placeholder="Mis. kondisi baik, sampul lecet">
          </label>
          <div class="form-actions">
            <button class="btn btn-primary" type="submit" onclick="return confirm('Proses pengembalian buku ini?')">Proses Pengembalian</button>
          </div>
        </form>
      @else
        <p class="muted">Peminjaman ini sudah dikembalikan atau tidak dapat diproses.</p>
      @endif
    @endif

    @if ($loan->fine)
      <div class="alert {{ $loan->fine->status === 'unpaid' ? 'alert-warning' : 'alert-success' }} compact">
        <span>
          Denda: <b>Rp {{ number_format((float) $loan->fine->amount, 0, ',', '.') }}</b> —
          {{ $loan->fine->status === 'paid' ? 'Lunas' : ($loan->fine->status === 'waived' ? 'Dibebaskan' : 'Belum lunas') }}
        </span>
      </div>
      @can('library.fines.view')
        <div class="inline-actions">
          <a class="btn btn-light btn-sm" href="{{ route('library.fines.show', $loan->fine) }}">Detail Denda</a>
        </div>
      @endcan
    @endif
  </div>
</div>
@endsection
