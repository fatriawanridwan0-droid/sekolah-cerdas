<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Perpustakaan</title>
  <style>
    @page { margin: 24px 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
    h1 { font-size: 17px; margin: 0 0 4px 0; }
    h2 { font-size: 13px; margin: 18px 0 6px 0; }
    .muted { color: #6b7280; font-size: 10px; }
    .meta { margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; vertical-align: top; }
    th { background: #eef2ff; font-weight: bold; }
    .summary td { border: 0; padding: 2px 4px 2px 0; }
    .summary { width: auto; margin-bottom: 8px; }
    .right { text-align: right; }
  </style>
</head>
<body>
  <h1>Laporan Perpustakaan</h1>
  <div class="meta">
    <div>Periode tanggal pinjam: {{ $dateFrom ?: 'Semua' }} s/d {{ $dateTo ?: 'Semua' }}</div>
    <div class="muted">Dicetak oleh {{ $generatedBy ?: '-' }} pada {{ $generatedAt?->format('d-m-Y H:i') }}</div>
  </div>

  <h2>Ringkasan</h2>
  <table class="summary">
    <tr><td>Total koleksi aktif</td><td class="right"><b>{{ number_format($totalBooks, 0, ',', '.') }}</b> ({{ $totalPhysicalBooks }} fisik, {{ $totalDigitalBooks }} digital)</td></tr>
    <tr><td>Salinan fisik / lisensi digital</td><td class="right">{{ number_format($totalCopies, 0, ',', '.') }} / {{ number_format($totalDigitalLicenses, 0, ',', '.') }}</td></tr>
    <tr><td>Peminjaman aktif / terlambat / kembali</td><td class="right">{{ $activeLoans }} / {{ $overdueLoans }} / {{ $returnedLoans }}</td></tr>
    <tr><td>Denda belum lunas / lunas</td><td class="right">Rp {{ number_format($unpaidFines, 0, ',', '.') }} / Rp {{ number_format($paidFines, 0, ',', '.') }}</td></tr>
  </table>

  <h2>Daftar Peminjaman</h2>
  <table>
    <thead>
      <tr>
        <th style="width:24px;">No</th>
        <th>Kode Anggota</th>
        <th>Nama Siswa</th>
        <th>Jenis</th>
        <th>Judul Buku</th>
        <th>Tanggal Pinjam</th>
        <th>Jatuh Tempo / Berakhir</th>
        <th>Tanggal Kembali</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($loans as $i => $loan)
        @php($book = $loan->resolvedBook())
        <tr>
          <td>{{ $i + 1 }}</td>
          <td>{{ $loan->student?->identifier ?? '-' }}</td>
          <td>{{ $loan->student?->full_name ?? '-' }}</td>
          <td>{{ $loan->loan_type === 'digital' ? 'Digital' : 'Fisik' }}</td>
          <td>{{ $book?->title ?? '-' }}</td>
          <td>{{ $loan->loan_date?->format('Y-m-d') ?? '-' }}</td>
          <td>
            @if ($loan->loan_type === 'digital')
              {{ $loan->expires_at?->format('Y-m-d H:i') ?? '-' }}
            @else
              {{ $loan->due_date?->format('Y-m-d') ?? 'Tanpa jatuh tempo' }}
            @endif
          </td>
          <td>{{ $loan->return_date?->format('Y-m-d') ?? '-' }}</td>
          <td>{{ $library->getLoanStatusLabel($loan->status) }}</td>
        </tr>
      @empty
        <tr><td colspan="9" style="text-align:center; color:#6b7280;">Belum ada data peminjaman.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
