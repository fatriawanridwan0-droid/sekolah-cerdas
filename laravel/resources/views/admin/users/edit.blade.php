@extends('layouts.app')
@section('title', 'Edit Pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRASI AKUN</div><h1>Edit Pengguna</h1><p>Perbarui identitas akun. Nomor induk dan role tidak dapat diubah dari halaman ini.</p></div></div>
<div class="panel"><form method="post" action="/admin/users/{{ $user->id }}/edit" class="form-grid">@csrf
<label>Nomor induk / NIP<input value="{{ $user->identifier }}" disabled></label>
<label>Role<input value="{{ $user->role }}" disabled></label>
<label>Nama lengkap<input name="full_name" maxlength="150" required value="{{ $user->full_name }}"></label>
<label>Email<input type="email" name="email" maxlength="190" value="{{ $user->email }}" placeholder="opsional"></label>
@if ($user->role === 'student')
  <label>Kelas<select name="class_id"><option value="">Belum ditentukan</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) $user->class_id === (int) $c->id)>{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
@else
  <label>Kelas<input value="-" disabled></label>
@endif
@if ($canManageRoles)
  <div class="span-2">
    <h3>Role RBAC</h3>
    <div class="form-grid">
    @foreach ($roles as $r)
      <label class="check-label"><input type="checkbox" name="role_ids[]" value="{{ $r->id }}" @checked(in_array((int) $r->id, $assignedRoleIds, true))> <span>{{ $r->name }} <small class="mono">{{ $r->code }}</small></span></label>
    @endforeach
    </div>
    <input type="hidden" name="roles_present" value="1">
  </div>
  <div class="span-2">
    <h3>Profesi</h3>
    <div class="form-grid">
    @foreach ($professions as $p)
      <label class="check-label"><input type="checkbox" name="profession_ids[]" value="{{ $p->id }}" @checked(in_array((int) $p->id, $assignedProfessionIds, true))> <span>{{ $p->name }}</span></label>
    @endforeach
    </div>
    <input type="hidden" name="professions_present" value="1">
  </div>
  <div class="span-2">
    <h3>Group (per user)</h3>
    <p class="small muted" style="margin-bottom:10px;">Centang group untuk user ini. Pengaturan ini berlaku hanya untuk user ini (sinkron saat disimpan).</p>
    <div class="form-grid">
    @foreach ($groups as $g)
      <label class="check-label"><input type="checkbox" name="group_ids[]" value="{{ $g->id }}" @checked(in_array((int) $g->id, $assignedGroupIds, true))> <span>{{ $g->nama }} <small class="mono">{{ $g->code ?? '-' }}</small></span></label>
    @endforeach
    </div>
    <input type="hidden" name="groups_present" value="1">
  </div>
@else
  <div class="span-2"><p class="small muted">Role, profesi, dan group hanya dapat diubah oleh Super Admin.</p></div>
@endif
<div class="form-actions"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-ghost" href="/admin/users">Batal</a></div></form>
<p class="small muted">Mengubah kelas siswa akan mengakhiri sesi login lamanya agar data kelas langsung berlaku.</p></div>
@endsection
