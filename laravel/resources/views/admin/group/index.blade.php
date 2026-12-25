@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Grup Akses (Lapis 3 - Menu)</h2>
        <a href="{{ route('admin.group.create') }}" class="btn-primary">+ Tambah Grup</a>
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
                <th>Kode</th>
                <th>Nama Grup</th>
                <th>Level</th>
                <th>Deskripsi</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($groups as $index => $g)
            <tr>
                <td>{{ $groups->firstItem() ? $groups->firstItem() + $index : $index + 1 }}</td>
                <td><code>{{ $g->code ?? '-' }}</code></td>
                <td>{{ $g->nama }}</td>
                <td>{{ $g->group_level ?? 'user_biasa' }}</td>
                <td>{{ $g->deskripsi ?? '-' }}</td>
                <td>{{ $g->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                <td>
                    <a href="{{ route('admin.group.users', $g->id) }}" class="btn btn-sm btn-secondary">User</a>
                    <a href="{{ route('admin.group.menus', $g->id) }}" class="btn btn-sm btn-info">Menu</a>
                    <a href="{{ route('admin.group.edit', $g->id) }}" class="btn btn-sm btn-warning">Edit</a>
                    <form action="{{ route('admin.group.destroy', $g->id) }}" method="POST" style="display:inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Yakin menghapus?')">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center">Belum ada grup.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div>{{ $groups->links() }}</div>
</div>
@endsection