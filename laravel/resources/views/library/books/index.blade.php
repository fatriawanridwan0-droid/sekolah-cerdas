@extends('layouts.app')
@section('title', 'Katalog Buku')
@section('content')
@php($u = auth()->user())
@php($canManage = \Illuminate\Support\Facades\Gate::forUser($u)->allows('library.books.edit'))
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN</div>
    <h1>Katalog Buku</h1>
    <p>Daftar buku fisik dan digital perpustakaan sekolah.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.dashboard') }}">Dashboard</a>
    @can('library.books.create')
      <a class="btn btn-primary btn-sm" href="{{ route('library.books.create') }}">Tambah Buku</a>
    @endcan
  </div>
</div>

@if ($uploadJobs->isNotEmpty())
<div class="panel" id="uploadJobsPanel">
  <div class="panel-head">
    <div>
      <h2>Unggahan Buku Digital</h2>
      <p>Proses unggah berjalan di latar belakang. Anda boleh berpindah halaman; status di bawah akan diperbarui otomatis.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Berkas</th><th>Status</th><th>Keterangan</th><th>Aksi</th></tr></thead>
      <tbody>
      @foreach ($uploadJobs as $job)
        <tr data-upload-row="{{ $job->id }}"
            data-status-url="{{ route('library.books.uploads.status', $job) }}"
            data-status="{{ $job->status }}">
          <td><b>{{ $job->original_name }}</b><br><span class="muted small">{{ $job->created_at?->format('d M Y H:i') }}</span></td>
          <td data-status-cell>
            <span class="status {{ $job->status === 'completed' ? 'status-success' : ($job->status === 'failed' ? 'status-danger' : 'status-pending') }}">{{ $job->statusLabel() }}</span>
          </td>
          <td data-message-cell>
            @if ($job->status === 'completed' && $job->book_id)
              <a href="{{ route('library.books.show', $job->book_id) }}">Buka buku hasil unggahan</a>
            @elseif ($job->status === 'failed')
              <span class="muted small">{{ $job->error ?: 'Terjadi kesalahan saat memproses berkas.' }}</span>
            @else
              <span class="muted small">Berkas sedang menunggu / diproses antrean.</span>
            @endif
          </td>
          <td>
            <div class="inline-actions" style="margin-top:0;">
              @if ($job->status === 'failed')
                <form method="post" action="{{ route('library.books.uploads.retry', $job) }}">
                  @csrf
                  <button class="btn btn-primary btn-xs" type="submit">Ulangi</button>
                </form>
              @endif
              @if (in_array($job->status, ['failed', 'completed'], true))
                <form method="post" action="{{ route('library.books.uploads.dismiss', $job) }}" onsubmit="return confirm('Hapus entri unggahan ini dari daftar?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-ghost btn-xs" type="submit">Hapus</button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<div class="panel">
  <h2>Cari &amp; Filter</h2>
  <form method="get" action="{{ route('library.books.index') }}" class="toolbar-form">
    <label>Cari judul / penulis / ISBN
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Mis. Matematika">
    </label>
    <label>Jenis buku
      <select name="book_type">
        <option value="">Semua</option>
        <option value="fisik" @selected(request('book_type') === 'fisik')>Fisik</option>
        <option value="digital" @selected(request('book_type') === 'digital')>Digital</option>
      </select>
    </label>
    <label>Kebijakan pinjam
      <select name="loan_policy">
        <option value="">Semua</option>
        <option value="returnable" @selected(request('loan_policy') === 'returnable')>Returnable</option>
        <option value="on_site_only" @selected(request('loan_policy') === 'on_site_only')>On Site Only</option>
        <option value="indefinite" @selected(request('loan_policy') === 'indefinite')>Indefinite</option>
      </select>
    </label>
    @if ($canManage)
    <label>Status
      <select name="status">
        <option value="active" @selected(request('status', 'active') === 'active')>Aktif</option>
        <option value="retired" @selected(request('status') === 'retired')>Dicairkan (retired)</option>
        <option value="damaged" @selected(request('status') === 'damaged')>Rusak</option>
        <option value="lost" @selected(request('status') === 'lost')>Hilang</option>
      </select>
    </label>
    @endif
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn btn-light" href="{{ route('library.books.index') }}">Reset</a>
  </form>
</div>

<div class="panel">
  <h2>Daftar Buku</h2>
  <div class="table-wrap">
    <table>
      <thead>
      <tr><th>Judul</th><th>Penulis / Penerbit</th><th>Kategori / ISBN</th><th>Jenis</th><th>Status</th><th>Ketersediaan</th><th>Aksi</th></tr>
      </thead>
      <tbody>
      @forelse ($books as $book)
        <tr>
          <td>
            <b>{{ $book->title }}</b>
            @if ($book->isPhysical())
              <br><span class="muted small">Kebijakan: {{ $library->getLoanPolicyLabel($book->loan_policy) }}</span>
            @endif
          </td>
          <td>{{ $book->author ?: '-' }}<br><span class="muted small">{{ $book->publisher ?: '-' }}</span></td>
          <td>{{ $book->category ?: '-' }}<br><span class="muted small mono">{{ $book->isbn ?: '-' }}</span></td>
          <td><span class="badge">{{ $book->isDigital() ? 'Digital' : 'Fisik' }}</span></td>
          <td>
            <span class="status {{ $book->status === 'active' ? 'status-on' : 'status-off' }}">{{ $library->getBookStatusLabel($book->status) }}</span>
          </td>
          <td>
            @if ($book->isPhysical())
              {{ $book->available_copies }} dari {{ $book->physical_copy_count }} salinan tersedia
            @else
              {{ $book->available_copies }} dari {{ $book->digital_license_count }} lisensi tersedia
            @endif
          </td>
          <td>
            <div class="inline-actions" style="margin-top:0;">
              <a class="btn btn-light btn-xs" href="{{ route('library.books.show', $book) }}">Detail</a>
              @can('library.books.edit')
                @if ($book->status === 'active')
                  <a class="btn btn-light btn-xs" href="{{ route('library.books.edit', $book) }}">Edit</a>
                @endif
              @endcan
              @can('library.books.delete')
                @if ($book->status === 'active')
                  <form method="post" action="{{ route('library.books.destroy', $book) }}" onsubmit="return confirm('Nonaktifkan buku ini? Riwayat peminjaman tetap tersimpan.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs" type="submit">Nonaktifkan</button>
                  </form>
                @endif
              @endcan
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty-cell">Belum ada buku yang sesuai.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $books, 'label' => 'buku'])
</div>
@endsection

@push('scripts')
<script>
(function () {
  var rows = document.querySelectorAll('[data-upload-row][data-status]');
  var active = Array.prototype.filter.call(rows, function (row) {
    return row.getAttribute('data-status') === 'pending' || row.getAttribute('data-status') === 'processing';
  });
  if (!active.length) return;

  var badgeClass = function (status) {
    if (status === 'completed') return 'status status-success';
    if (status === 'failed') return 'status status-danger';
    return 'status status-pending';
  };

  var poll = function () {
    active.forEach(function (row) {
      if (row.getAttribute('data-done') === '1') return;
      var url = row.getAttribute('data-status-url');
      fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (res) { return res.ok ? res.json() : null; })
        .then(function (data) {
          if (!data) return;
          row.setAttribute('data-status', data.status);
          var cell = row.querySelector('[data-status-cell]');
          if (cell) {
            cell.innerHTML = '<span class="' + badgeClass(data.status) + '"></span>';
            cell.querySelector('span').textContent = data.status_label || data.status;
          }
          if (data.status === 'completed' || data.status === 'failed') {
            row.setAttribute('data-done', '1');
            window.setTimeout(function () { window.location.reload(); }, 1200);
          }
        })
        .catch(function () {});
    });
  };

  var timer = window.setInterval(function () {
    var stillActive = active.some(function (row) { return row.getAttribute('data-done') !== '1'; });
    if (!stillActive) {
      window.clearInterval(timer);
      return;
    }
    poll();
  }, 2500);
  poll();
})();
</script>
@endpush
