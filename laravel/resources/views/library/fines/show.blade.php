@extends('layouts.app')
@section('title', 'Detail Denda')
@section('content')
@php($u = auth()->user())
@php($loan = $fine->loan)
@php($book = $loan?->resolvedBook())
@php($canPay = \Illuminate\Support\Facades\Gate::forUser($u)->allows('payFine', $fine))
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; DENDA</div>
    <h1>Detail Denda</h1>
    <p>{{ $book?->title ?? '-' }} &middot; {{ $loan?->student?->full_name ?? '-' }}</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.fines.index') }}">Kembali ke daftar</a>
    @if ($loan)
      <a class="btn btn-light btn-sm" href="{{ route('library.loans.show', $loan) }}">Detail peminjaman</a>
    @endif
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Informasi Denda</h2>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th style="width:40%;">Siswa</th><td>{{ $loan?->student?->full_name ?? '-' }} <span class="muted small">({{ $loan?->student?->identifier }})</span></td></tr>
          <tr><th>Buku</th><td>{{ $book?->title ?? '-' }}@if ($loan?->copy)<br><span class="muted small mono">{{ $loan->copy->copy_number }}</span>@endif</td></tr>
          <tr><th>Tanggal pinjam</th><td>{{ $loan?->loan_date?->format('d M Y') ?? '-' }}</td></tr>
          <tr><th>Jatuh tempo</th><td>{{ $fine->due_date?->format('d M Y') ?? $loan?->due_date?->format('d M Y') ?? '-' }}</td></tr>
          <tr><th>Tanggal dihitung</th><td>{{ $fine->calculated_at?->format('d M Y') ?? '-' }}</td></tr>
          <tr><th>Nominal</th><td><b>Rp {{ number_format((float) $fine->amount, 0, ',', '.') }}</b></td></tr>
          <tr>
            <th>Status</th>
            <td>
              <span class="status {{ $fine->status === 'paid' ? 'status-success' : ($fine->status === 'unpaid' ? 'status-danger' : 'status-inactive') }}">
                {{ ['unpaid' => 'Belum Lunas', 'paid' => 'Lunas', 'waived' => 'Dibebaskan'][$fine->status] ?? $fine->status }}
              </span>
            </td>
          </tr>
          @if ($fine->paid_at)
            <tr><th>Tanggal bayar</th><td>{{ $fine->paid_at->format('d M Y') }}</td></tr>
            <tr><th>Metode bayar</th><td>{{ $fine->payment_method ?: '-' }}</td></tr>
            @if ($fine->transaction_id)
              <tr><th>No. transaksi</th><td class="mono">{{ $fine->transaction_id }}</td></tr>
            @endif
            @if ($fine->payment_note)
              <tr><th>Catatan</th><td>{{ $fine->payment_note }}</td></tr>
            @endif
            @if ($fine->paidBy)
              <tr><th>Petugas</th><td>{{ $fine->paidBy->full_name }}</td></tr>
            @endif
          @endif
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2>Pembayaran</h2>
    @if ($fine->status === 'unpaid')
      @if ($canPay)
        <p>Catat pembayaran denda. Setelah disimpan, status denda menjadi <b>Lunas</b>.</p>
        <form method="post" action="{{ route('library.fines.pay', $fine) }}" class="form-stack">
          @csrf
          <label>Metode pembayaran
            <select name="payment_method" required>
              <option value="tunai" @selected(old('payment_method') === 'tunai')>Tunai</option>
              <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
              <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
              <option value="lainnya" @selected(old('payment_method') === 'lainnya')>Lainnya</option>
            </select>
          </label>
          <label>Nomor transaksi / referensi (opsional)
            <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" maxlength="100">
          </label>
          <label>Catatan (opsional)
            <input type="text" name="notes" value="{{ old('notes') }}" maxlength="500">
          </label>
          <div class="form-actions">
            <button class="btn btn-primary" type="submit" onclick="return confirm('Tandai denda ini lunas?')">Tandai Lunas</button>
          </div>
        </form>
      @else
        <p class="muted">Anda tidak memiliki izin untuk mencatat pembayaran denda.</p>
      @endif
    @elseif ($fine->status === 'paid')
      <p>Denda ini sudah dilunasi.</p>
    @else
      <p>Denda ini telah dibebaskan.</p>
    @endif
  </div>
</div>
@endsection
