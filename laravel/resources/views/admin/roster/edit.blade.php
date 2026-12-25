@extends('layouts.app')

@section('title', 'Edit Daftar Induk - '.$roster->full_name)

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">DATA INDUK / EDIT</div><h1>Edit Daftar Induk Siswa</h1></div>
</div>

<form method="POST" action="{{ route('admin.roster.update', $roster->id) }}">
    @csrf

    <input type="hidden" name="id" value="{{ $roster->id }}">

    <div class="mb-3">
        <label>NIS/NISN <span class="text-danger">*</span></label>
        <input type="text" name="student_number" class="form-control" value="{{ old('student_number', $roster->student_number) }}" required>
    </div>

    <div class="mb-3">
        <label>Nama lengkap <span class="text-danger">*</span></label>
        <input type="text" name="full_name" class="form-control" value="{{ old('full_name', $roster->full_name) }}" required>
    </div>

    <div class="mb-3">
        <label>Kelas <span class="text-danger">*</span></label>
        <select name="class_id" class="form-control" required>
            <option value="">-- Pilih Kelas --</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" {{ (string) old('class_id', $roster->class_id) === (string) $c->id ? 'selected' : '' }}>
                    {{ $c->level_code }} &middot; {{ $c->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="mb-3">
        <label>Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $roster->email) }}" required>
    </div>

    <div class="mb-3">
        <label>Level Akun Pembuat</label>
        <p class="text-muted small">
            Data ini dibuat oleh akun level: <strong>{{ $accountLevel }}</strong><br>
            <span class="text-caption">Level ini menunjukkan peran pengguna (super-admin/admin/guru/siswa) yang membuat pendaftaran ini.</span>
        </p>
    </div>

    <div class="mb-3">
        <label>Status Aktivasi Saat Ini</label>
        <span class="status {{ $roster->is_claimed ? 'status-on' : 'status-pending' }}">
            {{ $roster->is_claimed ? 'Sudah aktivasi' : 'Menunggu aktivasi' }}
        </span>
    </div>

    <div class="form-actions align-end">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a class="btn btn-light" href="/admin/roster">Batal</a>
    </div>
</form>
@endsection