@php
  $isEdit = $isEdit ?? false;
  $currentType = old('book_type', $book->book_type ?? 'fisik');
  $currentPolicy = old('loan_policy', $book->loan_policy ?? 'returnable');
  $selectedTargets = old('target_classes', $targetClasses ?? ['all']);
  if (! is_array($selectedTargets)) { $selectedTargets = [$selectedTargets]; }
  $selectedTargets = array_map('strval', $selectedTargets);
  $allClassesSelected = in_array('all', $selectedTargets, true);
  $fineEnabled = old('fine_enabled', $book->fine_enabled ?? true);
  $downloadPolicy = old('download_policy', $book->download_policy ?? 'allow');
@endphp
<form method="post" action="{{ $action }}" enctype="multipart/form-data" class="form-grid" id="libraryBookForm">
  @csrf
  @if (($method ?? 'POST') !== 'POST')
    @method($method)
  @endif

  <label>Judul buku
    <input type="text" name="title" value="{{ old('title', $book->title ?? '') }}" required maxlength="200">
  </label>

  <label>Jenis buku
    @if ($isEdit)
      <input type="text" value="{{ $currentType === 'digital' ? 'Digital' : 'Fisik' }}" disabled>
      <input type="hidden" name="book_type" value="{{ $currentType }}">
    @else
      <select name="book_type" id="bookTypeSelect" required>
        <option value="fisik" @selected($currentType === 'fisik')>Fisik (buku cetak)</option>
        <option value="digital" @selected($currentType === 'digital')>Digital (PDF / EPUB)</option>
      </select>
    @endif
  </label>

  <label>Penulis
    <input type="text" name="author" value="{{ old('author', $book->author ?? '') }}" maxlength="200">
  </label>

  <label>Penerbit
    <input type="text" name="publisher" value="{{ old('publisher', $book->publisher ?? '') }}" maxlength="200">
  </label>

  <label>ISBN
    <input type="text" name="isbn" value="{{ old('isbn', $book->isbn ?? '') }}" maxlength="30">
  </label>

  <label>Kategori
    <input type="text" name="category" value="{{ old('category', $book->category ?? '') }}" maxlength="100" placeholder="Mis. Fiksi, Pelajaran, Referensi">
  </label>

  <label style="grid-column: 1 / -1;">Deskripsi / sinopsis
    <textarea name="description" rows="3" maxlength="5000">{{ old('description', $book->description ?? '') }}</textarea>
  </label>

  @unless ($isEdit && $currentType === 'digital')
  <div class="form-grid fisik-only" style="grid-column:1 / -1; gap:16px; margin:0;">
    <label>Kebijakan peminjaman
      <select name="loan_policy" id="loanPolicySelect">
        <option value="returnable" @selected($currentPolicy === 'returnable')>Returnable — boleh dipinjam, ada jatuh tempo &amp; denda</option>
        <option value="on_site_only" @selected($currentPolicy === 'on_site_only')>On Site Only — baca di tempat</option>
        <option value="indefinite" @selected($currentPolicy === 'indefinite')>Indefinite — tanpa jatuh tempo (butuh persetujuan petugas)</option>
      </select>
    </label>

    <label>Jumlah salinan fisik
      <input type="number" name="physical_copy_count" min="0" max="500" value="{{ old('physical_copy_count', $book->physical_copy_count ?? ($isEdit ? $book->copies->count() : 1)) }}">
      @if ($isEdit)
        <span class="muted small">Menambah/mengurangi salinan otomatis. Salinan yang sedang dipinjam/riwayat tidak dapat dihapus.</span>
      @endif
    </label>

    <label style="display:flex; align-items:center; gap:8px;">
      <input type="hidden" name="fine_enabled" value="0">
      <input type="checkbox" name="fine_enabled" value="1" @checked($fineEnabled)>
      <span>Aktifkan denda keterlambatan (hanya untuk buku returnable)</span>
    </label>

    <label>Denda per hari khusus buku ini (Rp)
      <input type="number" name="fine_per_day" min="0" step="1" value="{{ old('fine_per_day', $book->fine_per_day ?? '') }}" placeholder="Kosongkan untuk memakai pengaturan global">
      <span class="muted small">Kosongkan agar memakai tarif global di Pengaturan Perpustakaan.</span>
    </label>
  </div>
  @endunless

  @if (! $isEdit || $currentType === 'digital')
  <div class="form-grid digital-only" id="digitalFields" style="grid-column:1 / -1; gap:16px; margin:0;">
    <label>Jumlah lisensi digital
      <input type="number" name="digital_license_count" min="0" max="500" value="{{ old('digital_license_count', $book->digital_license_count ?? 1) }}">
      <span class="muted small">Jumlah siswa yang dapat mengakses buku digital ini bersamaan.</span>
    </label>

    <label>Kebijakan unduh berkas
      <select name="download_policy">
        <option value="allow" @selected($downloadPolicy === 'allow')>Boleh diunduh</option>
        <option value="deny" @selected($downloadPolicy === 'deny')>Hanya dibaca (tidak boleh diunduh)</option>
        <option value="approval" @selected($downloadPolicy === 'approval')>Butuh persetujuan petugas</option>
      </select>
    </label>

    @unless ($isEdit)
    <label style="grid-column:1 / -1;">Berkas buku digital (PDF / EPUB, maks. 20 MB)
      <input type="file" name="digital_file" accept=".pdf,.epub,application/pdf,application/epub+zip" required>
      <span class="muted small">Berkas disimpan di penyimpanan privat dan diproses di latar belakang. Anda dapat berpindah halaman setelah menekan Simpan.</span>
    </label>
    @endunless

    @if ($isEdit && $book?->digital_file_path)
    <div style="grid-column:1 / -1;" class="muted small">
      Berkas tersimpan: <b>{{ $book->digital_file_name ?: basename($book->digital_file_path) }}</b>
      ({{ $book->digital_file_size ? number_format($book->digital_file_size / 1024, 0, ',', '.') . ' KB' : '-' }}).
    </div>
    @endif
  </div>
  @endif

  <fieldset style="grid-column:1 / -1; border:1px solid var(--border-soft); border-radius:12px; padding:14px;">
    <legend style="font-weight:700; padding:0 6px;">Target kelas</legend>
    <p class="muted small" style="margin-top:0;">Kosongkan pilihan atau centang "Semua kelas" agar buku dapat diakses seluruh siswa. Siswa hanya melihat buku sesuai kelasnya.</p>
    <label style="display:inline-flex; align-items:center; gap:8px; margin-right:16px;">
      <input type="checkbox" name="target_classes[]" value="all" @checked($allClassesSelected)>
      <span><b>Semua kelas</b></span>
    </label>
    @foreach ($classes as $class)
      <label style="display:inline-flex; align-items:center; gap:8px; margin:4px 16px 4px 0;">
        <input type="checkbox" name="target_classes[]" value="{{ $class->id }}" @checked(in_array((string) $class->id, $selectedTargets, true))>
        <span>{{ $class->name }}</span>
      </label>
    @endforeach
  </fieldset>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">{{ $submitLabel ?? 'Simpan Buku' }}</button>
    <a class="btn btn-light" href="{{ $cancelUrl ?? route('library.books.index') }}">Batal</a>
  </div>
</form>
