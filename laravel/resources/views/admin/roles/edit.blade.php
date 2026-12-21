@extends('layouts.app')
@section('title', 'Edit Role')
@section('content')
<div class="page-heading"><div><div class="eyebrow">OTORISASI</div><h1>Permission: {{ $role->name }}</h1><p>Centang permission untuk role ini. Setiap perubahan dicatat di audit log.</p></div></div>
<form method="post" action="/admin/roles/{{ $role->id }}/edit">@csrf
<div class="panel"><div class="panel-head"><div><h2>Permission</h2><p>{{ count($assigned) }} permission tercentang &middot; {{ $permissions->flatten()->count() }} tersedia.</p></div></div>
@foreach ($permissions as $module => $items)
  <h3>{{ $module }}</h3>
  <div class="form-grid">
  @foreach ($items as $p)
    <label class="check-label"><input type="checkbox" name="permission_ids[]" value="{{ $p->id }}" @checked(in_array((int) $p->id, $assigned, true))>
      <span>{{ $p->name }} <small class="mono">{{ $p->code }}</small> @if ($p->is_super_only)<span class="pill pill-amber">super-only</span>@endif</span></label>
  @endforeach
  </div>
@endforeach
<div class="form-actions"><button class="btn btn-primary">Simpan Permission</button><a class="btn btn-ghost" href="/admin/roles">Kembali</a></div></div>
</form>
<div class="panel"><h2>Pengguna dengan role ini ({{ $users->count() }})</h2><div class="table-wrap"><table><thead><tr><th>Nomor Induk</th><th>Nama</th></tr></thead><tbody>
@forelse ($users as $u)
  <tr><td class="mono">{{ $u->identifier }}</td><td>{{ $u->full_name }}</td></tr>
@empty
  <tr><td colspan="2" class="empty-cell">Belum ada pengguna.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
