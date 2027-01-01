@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    {{ isset($menu) && $menu ? 'Edit Menu' : 'Tambah Menu' }}
                </div>
                <div class="card-body">
                    <form action="{{ isset($menu) && $menu ? route('admin.menu.update', $menu->id) : route('admin.menu.store') }}" method="POST">
                        @csrf
                        @if (isset($menu) && $menu) @method('PUT') @endif

                        <div class="mb-3">
                            <label>Key Kode <span class="text-danger">*</span></label>
                            <input type="text" name="key_code" class="form-control" value="{{ old('key_code', $menu->key_code ?? '') }}" placeholder="mis. admin.users" required>
                        </div>

                        <div class="mb-3">
                            <label>Label</label>
                            <input type="text" name="label" class="form-control" value="{{ old('label', $menu->label ?? '') }}" placeholder="Kosongkan untuk membuat label otomatis">
                            <small class="text-muted">Jika dikosongkan, sistem membuat label dari bagian akhir Key Kode.</small>
                        </div>

                        <div class="mb-3">
                            <label>Route Path</label>
                            <input type="text" name="route_path" class="form-control" value="{{ old('route_path', $menu->route_path ?? '') }}" placeholder="mis. /admin/users">
                        </div>

                        <div class="mb-3">
                            <label>Parent Menu</label>
                            <select name="parent_id" class="form-control">
                                <option value="">(Tanpa parent)</option>
                                @foreach ($parents as $p)
                                    <option value="{{ $p->id }}" {{ (string) old('parent_id', $menu->parent_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Urut</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $menu->sort_order ?? 0) }}">
                        </div>

                        <div class="mb-3 form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('is_active', ($menu->is_active ?? 1)) ? 'checked' : '' }}>
                            <label class="form-check-label">Aktif</label>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                            <a href="{{ route('admin.menu') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>