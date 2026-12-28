@extends('layouts.app')
@section('title', 'Buat Peminjaman')
@section('content')
@php($loanType = old('loan_type', 'fisik'))
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; PEMINJAMAN</div>
    <h1>Buat Peminjaman</h1>
    <p>Pinjam buku fisik (satu salinan) atau buku digital. Semua pengguna aktif kecuali orang tua/wali dapat meminjam, maksimal 3 peminjaman aktif.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.loans.index') }}">Kembali</a>
  </div>
</div>

<div class="panel">
  <form method="post" action="{{ route('library.loans.store') }}" class="form-grid" id="loanForm">
    @csrf
    @if (! $canManage)
      <div style="grid-column:1 / -1;">
        <span class="badge">Peminjam: {{ auth()->user()->full_name }} ({{ auth()->user()->identifier }})</span>
      </div>
    @else
      <label>Pilih peminjam
        <select name="student_id" required>
          <option value="">— Pilih peminjam —</option>
          @foreach ($students as $student)
            <option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->identifier }})</option>
          @endforeach
        </select>
      </label>
    @endif

    <label>Jenis peminjaman
      <select name="loan_type" id="loanType" required>
        <option value="fisik" @selected($loanType === 'fisik')>Buku fisik</option>
        <option value="digital" @selected($loanType === 'digital')>Buku digital</option>
      </select>
    </label>

    <label class="phys-only">Pilih salinan buku fisik
      <select name="copy_id" id="copySelect">
        <option value="">— Pilih salinan —</option>
        @foreach ($copies as $copy)
          <option value="{{ $copy->id }}" @selected((string) old('copy_id') === (string) $copy->id)>
            {{ $copy->book?->title }} — {{ $copy->copy_number }} ({{ $library->getLoanPolicyLabel($copy->book?->loan_policy) }})
          </option>
        @endforeach
      </select>
    </label>

    <label class="digital-only">Pilih buku digital
      <select name="book_id" id="bookSelect">
        <option value="">— Pilih buku digital —</option>
        @foreach ($digitalBooks as $book)
          <option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>
            {{ $book->title }} ({{ $book->digital_license_count }} lisensi)
          </option>
        @endforeach
      </select>
    </label>

    <label style="grid-column:1 / -1;">Catatan (opsional)
      <input type="text" name="notes" value="{{ old('notes') }}" maxlength="500" placeholder="Mis. kondisi khusus atau keperluan tugas">
    </label>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan Peminjaman</button>
      <a class="btn btn-light" href="{{ route('library.loans.index') }}">Batal</a>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var type = document.getElementById('loanType');
  if (!type) return;
  var copySelect = document.getElementById('copySelect');
  var bookSelect = document.getElementById('bookSelect');
  var toggle = function () {
    var isDigital = type.value === 'digital';
    document.querySelectorAll('.phys-only').forEach(function (el) { el.style.display = isDigital ? 'none' : ''; });
    document.querySelectorAll('.digital-only').forEach(function (el) { el.style.display = isDigital ? '' : 'none'; });
    if (copySelect) { copySelect.disabled = isDigital; copySelect.required = !isDigital; }
    if (bookSelect) { bookSelect.disabled = !isDigital; bookSelect.required = isDigital; }
  };
  type.addEventListener('change', toggle);
  toggle();
})();
</script>
@endpush
