@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    {{ $kelas ? 'Edit Kelas' : 'Tambah Kelas' }}
                </div>
                <div class="card-body">
                    @if ($kelas)
                        <input type="hidden" name="id" value="{{ $kelas->id }}">
                    @endif
                    <form action="{{ $kelas ? route('admin.data-kelas.update', $kelas->id) : route('admin.data-kelas.store') }}" method="POST">
                        @csrf
                        @if ($kelas) @method('PUT') @endif

                        <div class="mb-3">
                            <label>Nama Kelas <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama', $kelas?->nama) }}" required>
                        </div>

                        <div class="mb-3">
                            <label>Wali Kelas</label>
                            <select name="wali_kelas_id" class="form-control">
                                <option value="">-- Pilih Wali --</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}" {{ old('wali_kelas_id', $kelas?->wali_kelas_id) == $u->id ? 'selected' : '' }}>
                                        {{ $u->full_name ?? $u->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Jumlah Murid</label>
                            <input type="number" name="jumlah_murid" class="form-control" value="{{ old('jumlah_murid', $kelas?->jumlah_murid) }}">
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" {{ old('is_active', $kelas?->is_active ? 'checked' : '') }}>
                            <label class="form-check-label">Aktif</label>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</a>
                            <a href="{{ route('admin.data-kelas.index') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection