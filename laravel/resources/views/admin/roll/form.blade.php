@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    {{ $roll ? 'Edit Roll' : 'Tambah Roll' }}
                </div>
                <div class="card-body">
                    @if ($roll)
                        <input type="hidden" name="id" value="{{ $roll->id }}">
                    @endif
                    <form action="{{ $roll ? route('admin.roll.update', $roll->id) : route('admin.roll.store') }}" method="POST">
                        @csrf
                        @if ($roll) @method('PUT') @endif

                        <div class="mb-3">
                            <label>Nama Roll <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama', $roll?->nama) }}" required>
                        </div>

                        <div class="mb-3">
                            <label>Deskripsi</label>
                            <textarea name="deskripsi" class="form-control">{{ old('deskripsi', $roll?->deskripsi) }}</textarea>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" {{ old('is_active', $roll?->is_active ? 'checked' : '') }}>
                            <label class="form-check-label">Aktif</label>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</a>
                            <a href="{{ route('admin.roll.index') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection