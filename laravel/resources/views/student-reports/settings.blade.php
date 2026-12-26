@extends('layouts.app')
@section('title', 'Pengaturan SLA Laporan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRASI</div><h1>Pengaturan batas tanggapan</h1><p>Waktu ini berlaku untuk laporan baru dan setiap kali siswa melanjutkan laporan yang belum ditanggapi.</p></div></div>
<section class="panel">
  <form method="post" action="/admin/student-reports/settings" class="form-grid">
    @csrf
    <label for="no-response-days">Jumlah hari tanpa tanggapan
      <input id="no-response-days" type="number" name="no_response_days" min="1" max="30" value="{{ old('no_response_days', $days) }}" required>
    </label>
    @error('no_response_days')<p class="form-error" role="alert">{{ $message }}</p>@enderror
    <div class="form-actions span-2"><button class="btn btn-primary" type="submit">Simpan pengaturan</button><a class="btn btn-light" href="/admin/student-reports">Kembali ke laporan</a></div>
  </form>
</section>
@endsection
