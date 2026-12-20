@extends('layouts.app')
@section('title', 'Halaman tidak ditemukan')
@section('content')
<div class="error-state"><div class="error-code">404</div><h1>Halaman tidak ditemukan</h1><p>Halaman yang Anda cari tidak tersedia pada versi Laravel ini. Modul yang belum dimigrasikan masih dapat diakses di aplikasi Node.js pada port 3000.</p><a class="btn btn-primary" href="/">Kembali ke beranda</a></div>
@endsection
