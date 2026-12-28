@extends('layouts.app')
@section('title', 'Edit Buku')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; KATALOG</div>
    <h1>Edit Buku</h1>
    <p>{{ $book->title }}</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.books.show', $book) }}">Detail buku</a>
    <a class="btn btn-light btn-sm" href="{{ route('library.books.index') }}">Katalog</a>
  </div>
</div>

<div class="panel">
  @include('library.books._form', [
    'book' => $book,
    'classes' => $classes,
    'targetClasses' => $targetClasses,
    'action' => route('library.books.update', $book),
    'method' => 'PUT',
    'submitLabel' => 'Simpan Perubahan',
    'isEdit' => true,
    'cancelUrl' => route('library.books.show', $book),
  ])
</div>
@endsection
