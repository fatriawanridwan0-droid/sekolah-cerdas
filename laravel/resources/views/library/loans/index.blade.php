@extends('layouts.app')
@section('title', 'Peminjaman')
@section('content')
@php($u = auth()->user())
@php($canManage = $canManage ?? $library->canManageLoans($u))
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN</div>
    <h1>Peminjaman Buku</h1>
    <p>{{ $canManage ? 'Kelola peminjaman dan pengembalian buku fisik maupun digital.' : 'Riwayat dan status peminjaman buku Anda.' }}</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.dashboard') }}">Dashboard</a>
    @can('library.loans.create')
      <a class="btn btn-primary btn-sm" href="{{ route('library.loans.create') }}">Buat Peminjaman</a>
    @endcan
  </div>
</div>

<div class="panel">
  <h2>Cari &amp; Filter</h2>
  <form method="get" action="{{ route('library.loans.index') }}" class="toolbar-form">
    @if ($canManage)
      <label>Cari peminjam (nama / kode)
        <input type="text" name="student_search" value="{{ request('student_search') }}" placeholder="Nama atau kode peminjam">
      </label>
    @endif
    <label>Status
      <select name="status">
        <option value="">Semua status</option>
        <option value="active" @selected(request('status') === 'active')>Aktif</option>
        <option value="overdue" @selected(request('status') === 'overdue')>Terlambat</option>
        <option value="returned" @selected(request('status') === 'returned')>Sudah Kembali</option>
        <option value="lost" @selected(request('status') === 'lost')>Hilang</option>
        <option value="expired_digital" @selected(request('status') === 'expired_digital')>Akses Digital Berakhir</option>
      </select>
    </label>
    <label>Jenis
      <select name="loan_type">
        <option value="">Semua</option>
        <option value="fisik" @selected(request('loan_type') === 'fisik')>Fisik</option>
        <option value="digital" @selected(request('loan_type') === 'digital')>Digital</option>
      </select>
    </label>
    <label>Dari tanggal
      <input type="date" name="date_from" value="{{ request('date_from') }}">
    </label>
    <label>Sampai tanggal
      <input type="date" name="date_to" value="{{ request('date_to') }}">
    </label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn btn-light" href="{{ route('library.loans.index') }}">Reset</a>
  </form>
</div>

<div class="panel">
  <h2>Daftar Peminjaman</h2>
  <div class="table-wrap">
    <table>
      <thead>
      <tr><th>Peminjam</th><th>Buku</th><th>Jenis</th><th>Tanggal Pinjam</th><th>Jatuh Tempo / Berakhir</th><th>Tanggal Kembali</th><th>Status</th><th>Denda</th><th>Aksi</th></tr>
      </thead>
      <tbody>
      @forelse ($loans as $loan)
        @php($book = $loan->resolvedBook())
        <tr>
          <td>{{ $loan->student?->full_name ?? '-' }}<br><span class="muted small">{{ $loan->student?->identifier }}</span></td>
          <td><b>{{ $book?->title ?? '-' }}</b>@if ($loan->copy)<br><span class="muted small mono">{{ $loan->copy->copy_number }}</span>@endif</td>
          <td><span class="badge">{{ $loan->loan_type === 'digital' ? 'Digital' : 'Fisik' }}</span></td>
          <td>{{ $loan->loan_date?->format('d M Y') ?? '-' }}</td>
          <td>
            @if ($loan->loan_type === 'digital')
              {{ $loan->expires_at?->format('d M Y H:i') ?? '-' }}
              @if ($library->isDigitalLoanExpired($loan))
                <br><span class="status status-off">Kedaluwarsa</span>
              @endif
            @else
              {{ $loan->due_date?->format('d M Y') ?? 'Tanpa jatuh tempo' }}
            @endif
          </td>
          <td>{{ $loan->return_date?->format('d M Y') ?? '-' }}</td>
          <td>
            <span class="status {{ $loan->status === 'returned' ? 'status-success' : ($loan->status === 'overdue' ? 'status-danger' : ($loan->status === 'active' ? 'status-active' : 'status-inactive')) }}">
              {{ $library->getLoanStatusLabel($loan->status) }}
            </span>
          </td>
          <td>
            @if ($loan->fine)
              Rp {{ number_format((float) $loan->fine->amount, 0, ',', '.') }}
              <br><span class="muted small">{{ $loan->fine->status === 'paid' ? 'Lunas' : ($loan->fine->status === 'waived' ? 'Dibebaskan' : 'Belum lunas') }}</span>
            @else
              -
            @endif
          </td>
          <td><a class="btn btn-light btn-xs" href="{{ route('library.loans.show', $loan) }}">Detail</a></td>
        </tr>
      @empty
        <tr><td colspan="9" class="empty-cell">Belum ada data peminjaman.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $loans, 'label' => 'peminjaman'])
</div>
@endsection
