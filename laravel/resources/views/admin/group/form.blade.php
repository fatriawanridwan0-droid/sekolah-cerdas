@extends('layouts.app')

@section('content')
<div class="container mt-4">
  <div class="page-heading">
    <h2>{{ isset($group) && $group ? 'Edit Grup' : 'Tambah Grup' }}</h2>
    <a href="{{ route('admin.group') }}" class="btn btn-secondary">Batal</a>
  </div>

  <div class="panel">
    <form action="{{ isset($group) && $group ? route('admin.group.update', $group->id) : route('admin.group.store') }}" method="POST">
      @csrf
      @if (isset($group) && $group) @method('PUT') @endif

      <div class="form-grid mb-3">
        <div>
          <label class="form-label">Kode Grup <span class="soft">*</span></label>
          <input type="text" name="code" class="form-control" value="{{ old('code', $group->code ?? '') }}" placeholder="mis. admin, staf, siswa, ortu" required>
        </div>
        <div>
          <label class="form-label">Nama Grup <span class="soft">*</span></label>
          <input type="text" name="nama" class="form-control" value="{{ old('nama', $group->nama ?? '') }}" required>
        </div>
        <div>
          <label class="form-label">Level Grup <span class="soft">*</span></label>
          <select name="group_level" class="form-control">
                            @php $gl = old('group_level', $group->group_level ?? 'user_biasa'); @endphp
                            <option value="admin" {{ $gl === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="user_biasa" {{ $gl === 'user_biasa' ? 'selected' : '' }}>User Biasa</option>
                        </select>
        </div>
      </div>

      <div class="form-grid mb-3">
        <div>
          <label class="form-label">Deskripsi</label>
          <textarea name="deskripsi" class="form-control" rows="3">{{ old('deskripsi', $group->deskripsi ?? '') }}</textarea>
        </div>
        <div>
          <label class="form-checkbox" style="display:none;"></label>
          <input type="hidden" name="is_active" value="0">
          <input type="checkbox" name="is_active" value="1" class="form-checkbox" {{ old('is_active', ($group->is_active ?? 1)) ? 'checked' : '' }}>
          <span> Aktif</span>
        </div>
      </div>

      <div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.group') }}" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
@endsection