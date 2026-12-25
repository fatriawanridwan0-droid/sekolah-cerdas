@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    {{ isset($group) && $group ? 'Edit Grup' : 'Tambah Grup' }}
                </div>
                <div class="card-body">
                    <form action="{{ isset($group) && $group ? route('admin.group.update', $group->id) : route('admin.group.store') }}" method="POST">
                        @csrf
                        @if (isset($group) && $group) @method('PUT') @endif

                        <div class="mb-3">
                            <label>Kode Grup <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" value="{{ old('code', $group->code ?? '') }}" placeholder="mis. admin, staf, siswa, ortu" required>
                        </div>

                        <div class="mb-3">
                            <label>Nama Grup <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama', $group->nama ?? '') }}" required>
                        </div>

                        <div class="mb-3">
                            <label>Level Grup <span class="text-danger">*</span></label>
                            <select name="group_level" class="form-control" required>
                                @php $gl = old('group_level', $group->group_level ?? 'user_biasa'); @endphp
                                <option value="admin" {{ $gl === 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="user_biasa" {{ $gl === 'user_biasa' ? 'selected' : '' }}>User Biasa</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Deskripsi</label>
                            <textarea name="deskripsi" class="form-control">{{ old('deskripsi', $group->deskripsi ?? '') }}</textarea>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('is_active', ($group->is_active ?? 1)) ? 'checked' : '' }}>
                            <label class="form-check-label">Aktif</label>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                            <a href="{{ route('admin.group') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>