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
                    <form action="{{ $sekolah ? route('admin.sekolah.update', $sekolah->id) : route('admin.sekolah.store') }}" method="POST" enctype="multipart/form-data">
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
                            <input type="file" name="kop_surat_besar" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                            <small class="text-muted">Upload gambar (otomatis disimpan sebagai WebP, maks 2 MB). Biarkan kosong untuk tidak mengubah.</small>
                            @if($sekolah && $sekolah->kop_surat_besar)
                                <div class="mt-2">
                                    <img src="{{ route('admin.sekolah.media', ['file' => basename($sekolah->kop_surat_besar)]) }}" alt="Preview Kop Surat Besar" style="max-height:60px;max-width:220px;">
                                    <div class="small muted">File saat ini: {{ $sekolah->kop_surat_besar }}</div>
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label>Kop Surat Kecil</label>
                            <input type="file" name="kop_surat_kecil" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                            <small class="text-muted">Upload gambar (otomatis disimpan sebagai WebP, maks 2 MB). Biarkan kosong untuk tidak mengubah.</small>
                            @if($sekolah && $sekolah->kop_surat_kecil)
                                <div class="mt-2">
                                    <img src="{{ route('admin.sekolah.media', ['file' => basename($sekolah->kop_surat_kecil)]) }}" alt="Preview Kop Surat Kecil" style="max-height:60px;max-width:220px;">
                                    <div class="small muted">File saat ini: {{ $sekolah->kop_surat_kecil }}</div>
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label>Icon</label>
                            <input type="file" name="icon" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                            <small class="text-muted">Upload gambar (otomatis disimpan sebagai WebP, maks 2 MB). Biarkan kosong untuk tidak mengubah.</small>
                            @if($sekolah && $sekolah->icon)
                                <div class="mt-2">
                                    <img src="{{ route('admin.sekolah.media', ['file' => basename($sekolah->icon)]) }}" alt="Preview Icon" style="max-height:60px;max-width:220px;">
                                    <div class="small muted">File saat ini: {{ $sekolah->icon }}</div>
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label>Vancion</label>
                            <input type="file" name="vancion" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                            <small class="text-muted">Upload gambar (otomatis disimpan sebagai WebP, maks 2 MB). Biarkan kosong untuk tidak mengubah.</small>
                            @if($sekolah && $sekolah->vancion)
                                <div class="mt-2">
                                    <img src="{{ route('admin.sekolah.media', ['file' => basename($sekolah->vancion)]) }}" alt="Preview Vancion" style="max-height:60px;max-width:220px;">
                                    <div class="small muted">File saat ini: {{ $sekolah->vancion }}</div>
                                </div>
                            @endif
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" {{ old('is_active', $sekolah?->is_active ? 'checked' : '') }}>
                            <label class="form-check-label">Aktif</label>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                            <a href="{{ route('admin.sekolah') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>