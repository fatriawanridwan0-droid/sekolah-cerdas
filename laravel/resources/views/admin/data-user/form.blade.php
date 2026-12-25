@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    {{ $user ? 'Edit User' : 'Tambah User' }}
                </div>
                <div class="card-body">
                    @if ($user)
                        <input type="hidden" name="id" value="{{ $user->id }}">
                    @endif
                    <form action="{{ $user ? route('admin.data-user.update', $user->id) : route('admin.data-user.store') }}" method="POST">
                        @csrf
                        @if ($user) @method('PUT') @endif

                        <div class="mb-3">
                            <label>Nama <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama', $user?->name) }}" required>
                        </div>

                        <div class="mb-3">
                            <label>NIP/NIS/NIK/KK <span class="text-danger">*</span></label>
                            <input type="text" name="nip_nis_nik_kk" class="form-control" value="{{ old('nip_nis_nik_kk', $user?->nip_nis_nik_kk ?? '') }}" required>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="aktif" class="form-check-input" {{ old('aktif', $user?->is_active ? 'checked' : '') }}>
                            <label class="form-check-label">Aktif</label>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</a>
                            <a href="{{ route('admin.data-user.index') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection