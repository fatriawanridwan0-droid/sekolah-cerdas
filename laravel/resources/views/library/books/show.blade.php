@extends('layouts.app')
@section('title', $book->title)
@section('content')
@php($u = auth()->user())
@php($canEdit = \Illuminate\Support\Facades\Gate::forUser($u)->allows('updateBook', $book))
@php($canDelete = \Illuminate\Support\Facades\Gate::forUser($u)->allows('deleteBook', $book))
@php($canBorrow = \Illuminate\Support\Facades\Gate::forUser($u)->allows('library.loans.create'))
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; DETAIL BUKU</div>
    <h1>{{ $book->title }}</h1>
    <p>{{ $book->author ?: 'Penulis tidak diketahui' }}{{ $book->publisher ? ' · ' . $book->publisher : '' }}</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.books.index') }}">Kembali ke katalog</a>
    @if ($canEdit)
      <a class="btn btn-primary btn-sm" href="{{ route('library.books.edit', $book) }}">Edit Buku</a>
    @endif
    @if ($canDelete)
      <form method="post" action="{{ route('library.books.destroy', $book) }}" onsubmit="return confirm('Nonaktifkan buku ini? Riwayat peminjaman tetap tersimpan.')">
        @csrf @method('DELETE')
        <button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button>
      </form>
    @endif
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Informasi Buku</h2>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th style="width:38%;">Status</th><td><span class="status {{ $book->status === 'active' ? 'status-on' : 'status-off' }}">{{ $library->getBookStatusLabel($book->status) }}</span></td></tr>
          <tr><th>Jenis</th><td><span class="badge">{{ $book->isDigital() ? 'Digital' : 'Fisik' }}</span></td></tr>
          <tr><th>ISBN</th><td class="mono">{{ $book->isbn ?: '-' }}</td></tr>
          <tr><th>Kategori</th><td>{{ $book->category ?: '-' }}</td></tr>
          <tr><th>Kebijakan pinjam</th><td>{{ $book->isPhysical() ? $library->getLoanPolicyLabel($book->loan_policy) : 'Akses digital (durasi mengikuti pengaturan)' }}</td></tr>
          <tr>
            <th>Target kelas</th>
            <td>
              @php($targets = $book->targetClassList())
              @if (in_array('all', $targets, true))
                Semua kelas
              @else
                @foreach ($targets as $target)
                  <span class="badge">{{ $classNames[$target] ?? (is_numeric($target) ? 'Kelas #'.$target : $target) }}</span>
                @endforeach
              @endif
            </td>
          </tr>
          @if ($book->isPhysical())
            <tr><th>Denda keterlambatan</th><td>{{ $library->isFineEnabledForBook($book) ? 'Rp ' . number_format($library->effectiveFinePerDay($book), 0, ',', '.') . ' / hari' : 'Tidak dikenakan denda' }}</td></tr>
            <tr><th>Salinan</th><td>{{ $availableCopies }} tersedia dari {{ $copies->count() }} salinan</td></tr>
          @else
            <tr><th>Lisensi digital</th><td>{{ $book->digital_license_count }} lisensi &middot; {{ $digitalAvailable ? 'tersedia' : 'penuh' }}</td></tr>
            <tr><th>Berkas</th><td>{{ $book->digital_file_name ?: '-' }} {!! $book->digital_file_size ? '<span class="muted small">(' . number_format($book->digital_file_size / 1024, 0, ',', '.') . ' KB)</span>' : '' !!}</td></tr>
            <tr><th>Kebijakan unduh</th><td>{{ ['allow' => 'Boleh diunduh', 'deny' => 'Hanya dibaca', 'approval' => 'Butuh persetujuan petugas'][$book->download_policy] ?? $book->download_policy }}</td></tr>
          @endif
          @if ($book->description)
            <tr><th>Deskripsi</th><td>{{ $book->description }}</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2>Aksi</h2>
    @if ($book->isDigital())
      @if ($myActiveLoan)
        <p>Anda memiliki akses aktif untuk buku digital ini hingga <b>{{ $myActiveLoan->expires_at?->format('d M Y H:i') }}</b>.</p>
        <div class="inline-actions">
          <a class="btn btn-primary btn-sm" href="{{ route('library.loans.show', $myActiveLoan) }}">Buka Peminjaman</a>
          @if ($library->canAccessDigitalLoan($myActiveLoan, $u) && $library->canDownloadDigital($book))
            <a class="btn btn-light btn-sm" href="{{ route('library.loans.download', $myActiveLoan) }}">Unduh PDF/EPUB</a>
          @endif
        </div>
      @elseif ($canBorrow && $canAccess && $digitalAvailable)
        <p>Pinjam buku digital ini untuk mendapatkan akses baca selama {{ $library->getIntSetting('digital_access_duration_days', 7) }} hari.</p>
        <form method="post" action="{{ route('library.loans.store') }}">
          @csrf
          <input type="hidden" name="loan_type" value="digital">
          <input type="hidden" name="book_id" value="{{ $book->id }}">
          @if (! $library->isStudent($u))
            <label>Pilih siswa
              <select name="student_id" required>
                <option value="">— Pilih siswa —</option>
                @foreach (\App\Models\User::where('role', 'student')->where('is_active', 1)->orderBy('full_name')->get(['id', 'full_name', 'identifier']) as $student)
                  <option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->identifier }})</option>
                @endforeach
              </select>
            </label>
          @endif
          <div class="form-actions">
            <button class="btn btn-primary" type="submit">Pinjam Buku Digital</button>
          </div>
        </form>
      @else
        <p class="muted">Buku digital ini tidak dapat dipinjam saat ini (status buku, akses kelas, lisensi, atau izin Anda).</p>
      @endif
    @else
      @if ($canBorrow && $book->status === 'active' && $availableCopies > 0 && $canAccess && $book->loan_policy !== 'on_site_only')
        <p>Tersedia {{ $availableCopies }} salinan. Pinjam buku ini di halaman peminjaman.</p>
        <div class="inline-actions">
          <a class="btn btn-primary btn-sm" href="{{ route('library.loans.create') }}">Buat Peminjaman</a>
        </div>
      @elseif ($book->loan_policy === 'on_site_only')
        <p>Buku ini hanya dapat dibaca di tempat (on-site) dan tidak dipinjam pulang.</p>
      @elseif ($availableCopies === 0)
        <p class="muted">Semua salinan sedang dipinjam atau tidak tersedia.</p>
      @else
        <p class="muted">Anda tidak dapat meminjam buku ini saat ini.</p>
      @endif
    @endif
  </div>
</div>

@if ($book->isPhysical())
<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Salinan Buku</h2>
      <p>Daftar salinan fisik beserta status dan peminjam aktif.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nomor Salinan</th><th>Kondisi</th><th>Status</th><th>Dipinjam Oleh</th><th>Catatan</th></tr></thead>
      <tbody>
      @forelse ($copies as $copy)
        @php($activeLoan = $copy->loans->first())
        <tr>
          <td class="mono">{{ $copy->copy_number }}</td>
          <td>{{ ['new' => 'Baru', 'good' => 'Baik', 'fair' => 'Cukup', 'poor' => 'Kurang', 'retired' => 'Dicairkan'][$copy->condition] ?? $copy->condition }}</td>
          <td>
            <span class="status {{ $copy->status === 'available' ? 'status-success' : ($copy->status === 'loaned' ? 'status-warning' : 'status-inactive') }}">
              {{ ['available' => 'Tersedia', 'loaned' => 'Dipinjam', 'maintenance' => 'Perbaikan', 'lost' => 'Hilang', 'damaged' => 'Rusak'][$copy->status] ?? $copy->status }}
            </span>
          </td>
          <td>
            @if ($activeLoan)
              {{ $activeLoan->student?->full_name ?? '-' }}
              @if ($activeLoan->due_date)
                <br><span class="muted small">Jatuh tempo {{ $activeLoan->due_date->format('d M Y') }}</span>
              @endif
            @else
              -
            @endif
          </td>
          <td>{{ $copy->notes ?: '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="5" class="empty-cell">Belum ada salinan.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endif
@endsection
