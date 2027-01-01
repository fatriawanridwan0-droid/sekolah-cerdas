@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            {{-- ============ KONTEN / GAMBAR PER LEVEL SEKOLAH (DI ATAS) ============ --}}
            <div class="card mb-4" id="school-level-content-card">
                <div class="card-header">Konten &amp; Gambar per Level Sekolah (PAUD – SMK)</div>
                <div class="card-body">
                    @if(!$sekolah)
                        <p class="text-muted mb-0">Simpan data sekolah terlebih dahulu, lalu tambahkan gambar/data per level pada halaman <b>Edit Sekolah</b>.</p>
                    @else
                        <p class="text-muted mb-3">Setiap level memiliki gambar &amp; data sendiri yang otomatis mengikuti level kelas user siswa atau guru/staf. Pilih <b>satu level</b> dan <b>satu target tampilan</b>.</p>

                        <form method="POST" action="{{ route('admin.sekolah.level-contents.store', $sekolah->id) }}" enctype="multipart/form-data" class="mb-4">
                            @csrf
                            <div class="row" style="gap:0 16px;">
                                <div class="col-md-6 mb-3">
                                    <label class="d-block">Level sekolah (pilih 1)</label>
                                    <div style="display:flex;flex-wrap:wrap;gap:8px 16px;">
                                        @foreach($schoolLevels as $i => $lv)
                                          <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                            <input type="radio" name="level_code" value="{{ $lv }}" {{ $i === 0 ? 'checked' : '' }} required>
                                            <span>{{ $lv }}</span>
                                          </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="d-block">Tampilkan di mana (pilih 1)</label>
                                    <div style="display:flex;flex-wrap:wrap;gap:8px 16px;">
                                        @foreach($displayTargets as $key => $label)
                                          <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                            <input type="radio" name="display_target" value="{{ $key }}" {{ $key === 'semua' ? 'checked' : '' }} required>
                                            <span>{{ $label }}</span>
                                          </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="row" style="gap:0 16px;">
                                <div class="col-md-6 mb-3">
                                    <label>Gambar level (WebP otomatis, maks 4 MB)</label>
                                    <input type="file" name="level_image" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Judul (opsional)</label>
                                    <input type="text" name="level_title" class="form-control" maxlength="150">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label>Keterangan / data level (opsional)</label>
                                <textarea name="level_body" class="form-control" rows="2" maxlength="1000"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Tambah Konten Level</button>
                        </form>

                        <h6 class="mb-2">Daftar Konten Level ({{ $levelContents->count() }})</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr><th>Level</th><th>Tampil Untuk</th><th>Gambar</th><th>Judul / Keterangan</th><th>Status</th><th>Aksi</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($levelContents as $lc)
                                      <tr>
                                        <td><b>{{ $lc->level_code }}</b></td>
                                        <td><span class="pill pill-blue">{{ $displayTargets[$lc->display_target] ?? $lc->display_target }}</span></td>
                                        <td>
                                            @if($lc->image_path)
                                              <img src="{{ route('admin.sekolah.media', ['file' => basename($lc->image_path)]) }}" alt="Konten {{ $lc->level_code }}" style="max-height:44px;max-width:90px;border-radius:6px;object-fit:cover;">
                                            @endif
                                        </td>
                                        <td class="small">{{ $lc->title ?: '-' }}@if($lc->body)<div class="text-muted">{{ \Illuminate\Support\Str::limit($lc->body, 80) }}</div>@endif</td>
                                        <td><span class="pill {{ $lc->is_active ? 'pill-green' : 'pill-amber' }}">{{ $lc->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td style="white-space:nowrap;">
                                            <form method="POST" action="{{ route('admin.sekolah.level-contents.toggle', $lc->id) }}" style="display:inline;">@csrf
                                              <button type="submit" class="btn btn-light btn-xs">{{ $lc->is_active ? 'Matikan' : 'Hidupkan' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.sekolah.level-contents.destroy', $lc->id) }}" style="display:inline;" onsubmit="return confirm('Hapus konten level ini?')">
                                              @csrf @method('DELETE')
                                              <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
                                            </form>
                                        </td>
                                      </tr>
                                    @empty
                                      <tr><td colspan="6" class="text-center text-muted small">Belum ada konten per level.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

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

                        @php
                            $schoolLevelOptions = ['PAUD','TK','SD','SMP','SMA','SMK'];
                        @endphp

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
                            @php($activeKopBesarLevels = array_filter(array_map('trim', explode(',', (string) ($sekolah?->kop_surat_besar_levels ?? '')))))
                            <div class="mt-2">
                                <label class="d-block">Tampilkan Kop Surat Besar pada level</label>
                                <div style="display:flex;flex-wrap:wrap;gap:10px 18px;">
                                    @foreach($schoolLevelOptions as $level)
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                            <input type="checkbox" name="kop_surat_besar_levels[]" value="{{ $level }}"
                                                {{ in_array($level, old('kop_surat_besar_levels', $activeKopBesarLevels), true) ? 'checked' : '' }}>
                                            <span>{{ $level }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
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
                            @php($activeKopKecilLevels = array_filter(array_map('trim', explode(',', (string) ($sekolah?->kop_surat_kecil_levels ?? '')))))
                            <div class="mt-2">
                                <label class="d-block">Tampilkan Kop Surat Kecil pada level</label>
                                <div style="display:flex;flex-wrap:wrap;gap:10px 18px;">
                                    @foreach($schoolLevelOptions as $level)
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                            <input type="checkbox" name="kop_surat_kecil_levels[]" value="{{ $level }}"
                                                {{ in_array($level, old('kop_surat_kecil_levels', $activeKopKecilLevels), true) ? 'checked' : '' }}>
                                            <span>{{ $level }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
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
                            @php($activeIconLevels = array_filter(array_map('trim', explode(',', (string) ($sekolah?->icon_levels ?? '')))))
                            <div class="mt-2">
                                <label class="d-block">Tampilkan Icon pada level</label>
                                <div style="display:flex;flex-wrap:wrap;gap:10px 18px;">
                                    @foreach($schoolLevelOptions as $level)
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                            <input type="checkbox" name="icon_levels[]" value="{{ $level }}"
                                                {{ in_array($level, old('icon_levels', $activeIconLevels), true) ? 'checked' : '' }}>
                                            <span>{{ $level }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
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
                            @php($activeVancionLevels = array_filter(array_map('trim', explode(',', (string) ($sekolah?->vancion_levels ?? '')))))
                            <div class="mt-2">
                                <label class="d-block">Tampilkan Vancion pada level</label>
                                <div style="display:flex;flex-wrap:wrap;gap:10px 18px;">
                                    @foreach($schoolLevelOptions as $level)
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                            <input type="checkbox" name="vancion_levels[]" value="{{ $level }}"
                                                {{ in_array($level, old('vancion_levels', $activeVancionLevels), true) ? 'checked' : '' }}>
                                            <span>{{ $level }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Background (untuk siswa)</label>
                            <input type="file" name="background" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                            <small class="text-muted">Upload gambar background (otomatis WebP, maks 4 MB). Biarkan kosong untuk tidak mengubah.</small>
                            @if($sekolah && $sekolah->background_path)
                                <div class="mt-2">
                                    <img src="{{ route('admin.sekolah.media', ['file' => basename($sekolah->background_path)]) }}" alt="Preview Background" style="max-height:80px;max-width:260px;">
                                    <div class="small muted">File saat ini: {{ $sekolah->background_path }}</div>
                                </div>
                            @endif
                        </div>

                        @php($activeLevels = array_filter(array_map('trim', explode(',', (string) ($sekolah?->background_levels ?? '')))))
                        <div class="mb-3">
                            <label>Tampilkan background pada level siswa</label>
                            <div style="display:flex;flex-wrap:wrap;gap:10px 18px;margin-top:6px;">
                                @foreach(['PAUD','TK','SD','SMP','SMA','SMK'] as $level)
                                  <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                    <input type="checkbox" name="background_levels[]" value="{{ $level }}"
                                      {{ in_array($level, old('background_levels', $activeLevels), true) ? 'checked' : '' }}>
                                    <span>{{ $level }}</span>
                                  </label>
                                @endforeach
                            </div>
                            <small class="text-muted">Centang level yang ingin menampilkan background. Jika tidak ada yang dicentang, background tidak tampil di level mana pun.</small>
                        </div>

                        @php($debugOn = old('debug_mode', $sekolah ? (bool) $sekolah->debug_mode : false))
                        <div class="mb-3">
                            <label>Debug Sistem (ON/OFF)</label>
                            <div style="display:flex;gap:18px;margin-top:6px;">
                                <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                  <input type="radio" name="debug_mode" value="1" {{ $debugOn ? 'checked' : '' }}> <span>ON — tampilkan detail error/debug</span>
                                </label>
                                <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                                  <input type="radio" name="debug_mode" value="0" {{ !$debugOn ? 'checked' : '' }}> <span>OFF — mode normal</span>
                                </label>
                            </div>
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