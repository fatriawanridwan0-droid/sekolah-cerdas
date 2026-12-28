@extends('layouts.app')
@section('title', 'Jadwal Pelajaran')
@section('content')
<section class="auth-wrap">
  <div class="auth-shell">
    <div class="auth-header">
      <div class="auth-kicker">JADWAL PELARISAN</div>
      <h1>Jadwal Pelajaran</h1>
      <p>Menu ini masih kosong. Isi detail jadwal pelajaran akan segera ditambahkan.</p>
    </div>

    <div class="card">
      <div class="card-header">
        <h4>Jadwal Pelajaran Guru</h4>
      </div>
      <div class="card-body">
        <div class="alert alert-info">
          <h5>Belum Ada Data</h5>
          <p>Jadwal pelajaran untuk guru ini masih kosong. <br>Silakan hubungi administrator atau pengatur jadwal untuk mengisi data jadwal pelajaran.</p>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h4>Info</h4>
      </div>
      <div class="card-body">
        <p>Fitur jadwal pelajaran akan mencakup:</p>
        <ul>
          <li>Jadwal mengajar per hari dan per kelas</li>
          <li>Mapel yang diajarkan guru</li>
          <room>Ruang kelas</room>
          <li>Waktu mulai dan selesai</li>
        </ul>
        <p>Silakan tunggu update selanjutnya untuk fitur lengkap ini.</p>
      </div>
    </div>
  </div>
</section>
@endsection