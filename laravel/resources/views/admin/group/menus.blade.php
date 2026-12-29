@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Menu untuk Group: {{ $group->nama }} <small class="text-muted">({{ $group->code ?? '-' }})</small></h2>
        <a href="{{ route('admin.group') }}" class="btn btn-secondary">Kembali</a>
    </div>

    @if (session('flash'))
        <div class="alert alert-{{ session('flash.type') }}" role="alert">
            {{ session('flash.message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.group.menus.sync', $group->id) }}">
        @csrf
        <div class="card">
            <div class="card-body">
                <p class="text-muted">Centang menu yang boleh tampil untuk group ini (Lapis 3). Izin aksi tetap dikontrol Lapis 2.</p>
                @forelse ($menus as $m)
                    @if(!is_null($m->required_level))
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" disabled>
                            <label class="form-check-label">
                                <code>{{ $m->key_code }}</code> — {{ $m->label }}
                                <span class="badge bg-secondary">{{ $m->required_level === 'super_admin' ? 'Hanya Super Admin' : 'Otomatis sesuai level' }}</span>
                            </label>
                        </div>
                        @continue
                    @endif
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="menu_ids[]" value="{{ $m->id }}" id="menu_{{ $m->id }}"
                            {{ in_array((int) $m->id, $assigned, true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="menu_{{ $m->id }}">
                            <code>{{ $m->key_code }}</code> — {{ $m->label }}
                            @if(!$m->is_active) <span class="badge bg-secondary">nonaktif</span> @endif
                        </label>
                    </div>
                @empty
                    <p>Belum ada master menu. Tambah dulu di <a href="{{ route('admin.menu') }}">/admin/menu</a>.</p>
                @endforelse
            </div>
        </div>
        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</div>