@extends('layouts.app')

@section('content')
<div class="container mt-4">
  <div class="page-heading">
    <h2>Pengaturan Sekolah</h2>
    <a href="{{ route('admin.sekolah.create') }}" class="btn btn-primary">+ Tambah Sekolah</a>
  </div>

  @if (session('flash'))
    <div class="alert alert-{{ session('flash.type') }}" role="alert">
      {{ session('flash.message') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  <div class="stats-grid mb-4">
    <div class="stat-card">
      <div class="stat-label">Total Sekolah</div>
      <strong>{{ $sekolah->count() }}</strong>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Daftar Pengaturan Sekolah</h2>
      <span class="soft">Konfigurasi data sekolah untuk seluruh sistem.</span>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>No</th>
          <th>Nama Sekolah</th>
          <th>No Induk</th>
          <th>Tipe</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($sekolah as $s)
        <tr>
          <td>{{ $s->id }}</td>
          <td>{{ $s->nama_sekolah }}</td>
          <td><code>{{ $s->nomor_induk }}</code></td>
          <td><span class="badge badge-info">{{ $s->tipe_sekolah }}</span></td>
          <td><span class="badge {{ $s->is_active ? 'badge-success' : 'badge-error' }}">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
          <td>
            <a href="{{ route('admin.sekolah.edit', $s->id) }}" class="btn btn-icon" title="Edit">
              <i>✏️</i>
            </a>
            <form action="{{ route('admin.sekolah.destroy', $s->id) }}" method="POST" style="display:inline">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-icon btn-danger" onclick="return confirm('Yakin menghapus?')" title="Hapus">🗑️</button>
            </form>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div>{{ $sekolah->links() }}</div>
</div>
@endsection