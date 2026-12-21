@extends('layouts.app')
@section('title', 'Akses Pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRASI AKUN</div><h1>Akses: {{ $target->full_name }}</h1><p>{{ $target->identifier }} &middot; peran lama: {{ $target->role }}. Atur profesi, role, dan hak khusus akun ini. Semua perubahan dicatat di audit log.</p></div>
<div><a class="btn btn-ghost" href="/admin/users">Kembali ke daftar</a></div></div>
@unless ($canEdit)
  <div class="alert alert-warning"><span>Role dan hak khusus tidak dapat diubah untuk akun ini (akun sendiri atau akun berhak lebih tinggi). Profesi masih dapat dikelola bila Anda berwenang.</span></div>
@endunless

<div class="panel"><h2>Profesi</h2>
<p class="small muted">Pencatatan jenis pekerjaan; tidak memberi hak akses.</p>
<div class="table-wrap"><table><thead><tr><th>Profesi</th><th>Mulai</th><th>Selesai</th><th>Catatan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse ($professions as $p)
  <tr><td><b>{{ $p->name }}</b></td><td>{{ $p->started_at ?? '-' }}</td><td>{{ $p->ended_at ?? '-' }}</td><td>{{ $p->notes ?? '-' }}</td>
  <td><span class="status {{ $p->is_active ? 'status-on' : 'status-off' }}">{{ $p->is_active ? 'Aktif' : 'Berakhir' }}</span></td>
  <td>@if ($p->is_active)<form method="post" action="/admin/users/{{ $target->id }}/access/professions/{{ $p->id }}/end" onsubmit="return confirm('Akhiri profesi ini? Riwayat tetap tersimpan.')">@csrf<button class="btn btn-ghost btn-xs">Akhiri</button></form>@endif</td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada profesi.</td></tr>
@endforelse
</tbody></table></div>
@if ($availableProfessions->isNotEmpty())
<form method="post" action="/admin/users/{{ $target->id }}/access/professions" class="form-grid">@csrf
<label>Tambah profesi<select name="profession_id" required>@foreach ($availableProfessions as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
<label>Mulai<input type="date" name="started_at"></label>
<label>Catatan<input name="notes" maxlength="255" placeholder="opsional"></label>
<div class="form-actions align-end"><button class="btn btn-primary">Tambah</button></div></form>
@endif
</div>

<div class="panel"><h2>Role</h2>
<p class="small muted">Role menentukan izin memakai aplikasi. Role bisa dibatasi ke satu kelas dan diberi tanggal kedaluwarsa.</p>
<div class="table-wrap"><table><thead><tr><th>Role</th><th>Kelas</th><th>Berlaku sampai</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse ($userRoles as $r)
  <tr><td><b>{{ $r->name }}</b><br><span class="small muted mono">{{ $r->code }}</span></td><td>{{ $r->class_name ?? 'Semua' }}</td><td>{{ $r->expires_at ?? 'Tanpa batas' }}</td>
  <td><span class="status {{ $r->is_active ? 'status-on' : 'status-off' }}">{{ $r->is_active ? 'Aktif' : 'Dicabut' }}</span></td>
  <td>@if ($r->is_active && $canEdit)<form method="post" action="/admin/users/{{ $target->id }}/access/roles/{{ $r->id }}/revoke" onsubmit="return confirm('Cabut role ini dari pengguna?')">@csrf<button class="btn btn-ghost btn-xs">Cabut</button></form>@endif</td></tr>
@empty
  <tr><td colspan="5" class="empty-cell">Belum ada role. Akun ini mengikuti peran lama ({{ $target->role }}) sampai role diberikan.</td></tr>
@endforelse
</tbody></table></div>
@if ($canEdit)
<form method="post" action="/admin/users/{{ $target->id }}/access/roles" class="form-grid">@csrf
<label>Berikan role<select name="role_id" required>@foreach ($assignableRoles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></label>
<label>Batasi ke kelas (wajib untuk wali kelas)<select name="class_id"><option value="">Semua / tidak dibatasi</option>@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
<label>Berlaku sampai<input type="datetime-local" name="expires_at"></label>
<div class="form-actions align-end"><button class="btn btn-primary">Berikan</button></div></form>
@endif
</div>

<div class="panel"><h2>Hak khusus</h2>
<p class="small muted">Izin tambahan untuk akun ini di luar role-nya, mis. guru yang sementara boleh mengelola pengumuman. Izin khusus super admin tidak dapat diberikan, dan Anda hanya dapat memberikan izin yang Anda miliki.</p>
<div class="table-wrap"><table><thead><tr><th>Izin</th><th>Berlaku sampai</th><th>Catatan</th><th>Aksi</th></tr></thead><tbody>
@forelse ($directPermissions as $p)
  <tr><td><b>{{ $p->name }}</b><br><span class="small muted mono">{{ $p->code }}</span></td><td>{{ $p->expires_at ?? 'Tanpa batas' }}</td><td>{{ $p->note ?? '-' }}</td>
  <td>@if ($canEdit)<form method="post" action="/admin/users/{{ $target->id }}/access/permissions/{{ $p->id }}/revoke" onsubmit="return confirm('Cabut hak khusus ini?')">@csrf<button class="btn btn-ghost btn-xs">Cabut</button></form>@endif</td></tr>
@empty
  <tr><td colspan="4" class="empty-cell">Belum ada hak khusus.</td></tr>
@endforelse
</tbody></table></div>
@if ($canEdit && $grantable->isNotEmpty())
<form method="post" action="/admin/users/{{ $target->id }}/access/permissions" class="form-grid">@csrf
<label>Izin<select name="permission_id" required>@foreach ($grantable as $module => $items)<optgroup label="{{ ucfirst($module) }}">@foreach ($items as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>@endforeach</optgroup>@endforeach</select></label>
<label>Berlaku sampai<input type="datetime-local" name="expires_at"></label>
<label>Catatan<input name="note" maxlength="255" placeholder="alasan pemberian"></label>
<div class="form-actions align-end"><button class="btn btn-primary">Berikan</button></div></form>
@endif
</div>
@endsection
