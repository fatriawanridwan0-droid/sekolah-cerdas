@extends('layouts.app')
@section('title', 'Akses ditolak')
@section('content')
<div class="error-state"><div class="error-code">403</div><h1>Akses ditolak</h1><p>{{ $exception->getMessage() ?: 'Anda tidak memiliki izin membuka halaman ini.' }}</p><a class="btn btn-primary" href="/">Kembali ke beranda</a></div>
@endsection
