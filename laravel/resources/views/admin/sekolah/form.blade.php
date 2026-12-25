@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    {{ $sekolah ? 'Edit Sekolah' : 'Tambah Sekolah' }}
                </div>
                <div class="card-body">
                    @if ($sekolah)
                        <input type="hidden" name="id" value="{{ $sekolah->id }}">
                    @endif
                    <form action="{{ $sekolah ? route('admin.sekolah.update', $sekolah->id) : route('admin.sekolah.store') }}" method="POST">
                        @csrf
                        @if ($sekolah) @method('PUT') @endif

                        <div class="mb-3">
                            <label>Nama Sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="nama_sekolah" class="form-control" value="{{ old('nama_sekolah', $sekolah?->nama_sekolah) }}" required>
                        </div>

                        <div class="mb-3">
                            <label>No Induk Sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="nomor_induk" class="form-control" value="{{ old('nomor_induk', $sekolah?->nomor_induk) }}" required>
                        </div>

                        <div class="mb-3">
                            <label>Lokasi</label>
                            <input type="text" name="lokasi" class="form-control" value="{{ old('lokasi', $sekolah?->lokasi) }}">
                        </div>

                        <div class="mb-3">
                            <label>Tipe Sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="tipe_sekolah" class="form-control" value="{{ old('tipe_sekolah', $sekolah?->tipe_sekolah) }}" required>
                        </div>

                        <div class="mb-3">
                            <label>Kop Surat Besar</label>
                            <input type="text" name="kop_surat_besar" class="form-control" value="{{ old('kop_surat_besar', $sekolah?->kop_surat_besar) }}">
                            <small class="text-muted">Path file gambar</small>
                        </div>

                        <div class="mb-3">
                            <label>Kop Surat Kecil</label>
                            <input type="text" name="kop_surat_kecil" class="form-control" value="{{ old('kop_surat_kecil', $sekolah?->kop_surat_kecil) }}">
                            <small class="text-muted">Path file gambar</small>
                        </div>

                        <div class="mb-3">
                            <label>Icon</label>
                            <input type="text" name="icon" class="form-control" value="{{ old('icon', $sekolah?->icon) }}">
                            <small class="text-muted">Path file gambar</small>
                        </div>

                        <div class="mb-3">
                            <label>Vancion</label>
                            <input type="text" name="vancion" class="form-control" value="{{ old('vancion', $sekolah?->vancion) }}">
                            <small class="text-muted">Path file gambar</small>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" {{ old('is_active', $sekolah?->is_active ? 'checked' : '') }}>
                            <label class="form-check-label">Aktif</label>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                            <a href="{{ route('admin.sekolah.index') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>