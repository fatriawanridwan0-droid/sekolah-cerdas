@extends('layouts.app')

@section('content')
<div class="container mt-4">
  <div class="page-heading">
    <h2>Master Menu</h2>
    <a href="{{ route('admin.menu.create') }}" class="btn btn-primary">+ Tambah Menu</a>
  </div>

  @if (session('flash'))
    <div class="alert alert-{{ session('flash.type') }}" role="alert">
      {{ session('flash.message') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  <div class="stats-grid mb-4">
    <div class="stat-card">
      <div class="stat-label">Total Menu</div>
      <strong>{{ $menus->count() }}</strong>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Daftar Master Menu</h2>
      <span class="soft">Setiap menu dapat memiliki parent dan urutan (sort).</span>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>No</th>
          <th>Key</th>
          <th>Label</th>
          <th>Parent</th>
          <th>Urut</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($menus as $index => $m)
        <tr>
          <td>{{ $index + 1 }}</td>
          <td><code>{{ $m->key_code }}</code></td>
          <td>{{ $m->label }}</td>
          <td>{{ $m->parent_id ? 'Ada' : 'Tidak Ada' }}</td>
          <td><span class="badge badge-info">{{ $m->sort_order }}</span></td>
          <td><span class="badge {{ $m->is_active ? 'badge-success' : 'badge-error' }}">{{ $m->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
          <td>
            <a href="{{ route('admin.menu.edit', $m->id) }}" class="btn btn-icon" title="Edit">
              <i>✏️</i>
            </a>
            <form action="{{ route('admin.menu.destroy', $m->id) }}" method="POST" style="display:inline">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-icon btn-danger" onclick="return confirm('Yakin menghapus?')" title="Hapus">🗑️</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="soft text-center">Belum ada menu.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div>{{ $menus->links() }}</div>
</div>
@endsection