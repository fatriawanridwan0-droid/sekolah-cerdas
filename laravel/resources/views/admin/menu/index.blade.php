@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Master Menu (Lapis 3)</h2>
        <a href="{{ route('admin.menu.create') }}" class="btn-primary">+ Tambah Menu</a>
    </div>

    @if (session('flash'))
        <div class="alert alert-{{ session('flash.type') }}" role="alert">
            {{ session('flash.message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <table class="table table-striped table-bordered">
        <thead>
            <tr>
                <th>No</th>
                <th>Key</th>
                <th>Label</th>
                <th>Route Path</th>
                <th>Urut</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($menus as $index => $m)
            <tr>
                <td>{{ $menus->firstItem() ? $menus->firstItem() + $index : $index + 1 }}</td>
                <td><code>{{ $m->key_code }}</code></td>
                <td>{{ $m->label }}</td>
                <td>{{ $m->route_path ?? '-' }}</td>
                <td>{{ $m->sort_order }}</td>
                <td>{{ $m->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                <td>
                    <a href="{{ route('admin.menu.edit', $m->id) }}" class="btn btn-sm btn-warning">Edit</a>
                    <form action="{{ route('admin.menu.destroy', $m->id) }}" method="POST" style="display:inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Yakin menghapus?')">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center">Belum ada menu.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div>{{ $menus->links() }}</div>
</div>