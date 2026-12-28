@extends('layouts.app')
@section('title', 'Tahun Ajaran')
@section('content')
<section class="auth-wrap">
  <div class="auth-shell">
    <div class="auth-header">
      <div class="auth-kicker">TAHUN AJARAN</div>
      <h1>Data Tahun Ajaran</h1>
      <p>Melihat history dan data sebelumnya terkait tahun ajaran.</p>
    </div>

    <div class="card">
      <div class="card-header">
        <h4>Daftar Tahun Ajaran</h4>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Tahun Ajaran</th>
                <th>Tanggal Mulai</th>
                <th>Tanggal Selesai</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <!-- Data akan ditampilkan oleh Javascript -->
              <tr>
                <td colspan="5" class="text-center">Memuat data...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h4>Filter Tahun Ajaran</h4>
      </div>
      <div class="card-body">
        <form>
          <div class="row">
            <div class="col-md-4">
              <label>Tahun Ajaran</label>
              <input type="text" class="form-control" placeholder="Contoh: 2023/2024">
            </div>
            <div class="col-md-4">
              <label>Status</label>
              <select class="form-control">
                <option>Semua Status</option>
                <option>Aktif</option>
                <option>Nonaktif</option>
              </select>
            </div>
            <div class="col-md-4">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-primary btn-block">Filter</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>
@endsection