@extends('layouts.app')
@section('title', 'Atur Role')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PENGATURAN AKUN</div><h1>Atur Role: {{ $role->name }}</h1><p>Centang izin yang dimiliki role ini. Izin berlaku untuk semua pengguna yang memegang role ini pada request berikutnya.</p></div></div>
<div class="panel"><form method="post" action="/admin/roles/{{ $role->id }}/edit">@csrf
<div class="form-grid">
  <label>Kode<input value="{{ $role->code }}" disabled></label>
  @if ($role->is_system)
    <label>Nama role<input value="{{ $role->name }}" disabled></label>
    <label>Cakupan data<input value="{{ $role->data_scope }}" disabled></label>
  @else
    <label>Nama role<input name="name" required minlength="3" maxlength="100" value="{{ old('name', $role->name) }}"></label>
    <label>Cakupan data<select name="data_scope">
      @foreach (['assigned' => 'Yang ditugaskan', 'school' => 'Seluruh sekolah', 'own' => 'Data sendiri'] as $v => $l)
        <option value="{{ $v }}" @selected($role->data_scope === $v)>{{ $l }}</option>
      @endforeach</select></label>
    <label>Level (11-89)<input type="number" name="level" min="11" max="89" value="{{ old('level', $role->level) }}" required></label>
    <label>Status<select name="is_active"><option value="1" @selected($role->is_active)>Aktif</option><option value="0" @selected(! $role->is_active)>Nonaktif</option></select></label>
  @endif
  <label>Keterangan<input name="description" maxlength="255" value="{{ old('description', $role->description) }}"></label>
</div>
@foreach ($permissionsByModule as $module => $items)
  <h3 style="margin:1.2rem 0 .4rem">{{ ucfirst($module) }}</h3>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:.4rem .9rem">
  @foreach ($items as $p)
    <label style="display:flex;gap:.5rem;align-items:flex-start"><input type="checkbox" name="permissions[]" value="{{ $p->id }}" @checked(in_array((int) $p->id, $granted, true)) style="width:auto;margin-top:.2rem"><span>{{ $p->name }}<br><span class="small muted mono">{{ $p->code }}</span></span></label>
  @endforeach
  </div>
@endforeach
<div class="form-actions" style="margin-top:1.2rem"><button class="btn btn-primary">Simpan</button><a class="btn btn-ghost" href="/admin/roles">Batal</a></div>
</form>
<p class="small muted">Catatan: izin modul admin langsung dipakai oleh halaman admin. Izin guru dan siswa baru berlaku penuh setelah halaman guru dan siswa dialihkan ke izin.</p></div>
@endsection
