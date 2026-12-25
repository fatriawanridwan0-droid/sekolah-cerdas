@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Anggota Group: {{ $group->nama }} <small class="text-muted">({{ $group->code ?? '-' }})</small></h2>
        <a href="{{ route('admin.group') }}" class="btn btn-secondary">Kembali</a>
    </div>

    @if (session('flash'))
        <div class="alert alert-{{ session('flash.type') }}" role="alert">
            {{ session('flash.message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.group.users.sync', $group->id) }}">
        @csrf
        <div class="card">
            <div class="card-body">
                <p class="text-muted">Centang user yang masuk group ini. Lapis 3 menu akan aktif untuk user yang punya group assignment.</p>
                <div style="max-height: 60vh; overflow:auto;">
                @forelse ($users as $u)
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="user_ids[]" value="{{ $u->id }}" id="user_{{ $u->id }}"
                            {{ in_array((int) $u->id, $assigned, true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="user_{{ $u->id }}">
                            <code>{{ $u->identifier }}</code> — {{ $u->full_name }}
                            <span class="badge bg-light text-dark">{{ $u->role }}</span>
                            @if(!$u->is_active) <span class="badge bg-secondary">nonaktif</span> @endif
                        </label>
                    </div>
                @empty
                    <p>Belum ada user.</p>
                @endforelse
                </div>
            </div>
        </div>
        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</div>