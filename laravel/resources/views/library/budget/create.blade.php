@extends('layouts.app')
@section('title', 'Ajukan Usulan Anggaran')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; ANGGARAN</div>
    <h1>Ajukan Usulan Anggaran</h1>
    <p>Usulan baru akan berstatus Pending dan menunggu verifikasi TU/Sarana serta persetujuan Kepala Sekolah.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.budget.index') }}">Kembali</a>
  </div>
</div>

<div class="panel">
  <form method="post" action="{{ route('library.budget.store') }}" class="form-grid">
    @csrf
    <label>Judul usulan
      <input type="text" name="title" value="{{ old('title') }}" required maxlength="200" placeholder="Mis. Penambahan buku paket kelas 5">
    </label>
    <label>Jenis usulan
      <select name="proposal_type" required>
        @foreach (['buku_baru' => 'Buku Baru', 'penggantian' => 'Penggantian', 'nonaktifan' => 'Nonaktifan', 'sarana' => 'Sarana'] as $value => $label)
          <option value="{{ $value }}" @selected(old('proposal_type') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <label>Nominal (Rp)
      <input type="number" name="amount" min="1" step="1" value="{{ old('amount') }}" required>
    </label>
    <label style="grid-column:1 / -1;">Deskripsi / rincian
      <textarea name="description" rows="4" maxlength="2000">{{ old('description') }}</textarea>
    </label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Kirim Usulan</button>
      <a class="btn btn-light" href="{{ route('library.budget.index') }}">Batal</a>
    </div>
  </form>
</div>
@endsection
