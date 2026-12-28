@extends('layouts.app')
@section('title', 'Tambah Buku')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; KATALOG</div>
    <h1>Tambah Buku</h1>
    <p>Tambahkan buku fisik (dengan salinan) atau buku digital (berkas PDF/EPUB diproses di latar belakang).</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.books.index') }}">Kembali ke katalog</a>
  </div>
</div>

<div class="panel">
  @include('library.books._form', [
    'book' => null,
    'classes' => $classes,
    'targetClasses' => ['all'],
    'action' => route('library.books.store'),
    'method' => 'POST',
    'submitLabel' => 'Simpan Buku',
    'isEdit' => false,
    'cancelUrl' => route('library.books.index'),
  ])
</div>
@endsection

@push('scripts')
<script>
(function () {
  var typeSelect = document.getElementById('bookTypeSelect');
  if (!typeSelect) return;
  var toggle = function () {
    var isDigital = typeSelect.value === 'digital';
    document.querySelectorAll('.fisik-only').forEach(function (el) { el.style.display = isDigital ? 'none' : ''; });
    document.querySelectorAll('.digital-only').forEach(function (el) { el.style.display = isDigital ? '' : 'none'; });
  };
  typeSelect.addEventListener('change', toggle);
  toggle();
})();
</script>
@endpush
