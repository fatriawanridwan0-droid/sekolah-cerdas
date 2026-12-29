@extends('layouts.app')
@section('title', 'Grup Akses')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">AKSES MENU</div>
    <h1>Grup Akses</h1>
    <p>Atur grup untuk menentukan menu apa saja yang tampil untuk user. Cara pakai: buat/pilih grup → <b>Atur User</b> (masukkan user) → <b>Atur Menu</b> (centang menu yang boleh tampil). User yang punya group assignment akan mengikuti pengaturan menu grup.</p>
  </div>
  <a href="{{ route('admin.group.create') }}" class="btn btn-primary">+ Tambah Grup</a>
</div>

<div class="panel">
  <div class="panel-head">
    <div><h2>Akses Menu per User</h2><p>Pilih user untuk mengatur menu individual. Menu Admin dan Super Admin tetap mengikuti level akun.</p></div>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th scope="col">No</th><th scope="col">Nama User</th><th scope="col">Identitas</th><th scope="col">Role Akun</th><th scope="col">Aksi</th></tr>
      </thead>
      <tbody>
        @forelse ($accessUsers as $index => $user)
          <tr>
            <td>{{ $index + 1 }}</td>
            <td><strong>{{ $user->full_name }}</strong></td>
            <td class="mono">{{ $user->identifier }}</td>
            <td><span class="pill pill-blue">{{ $user->role }}</span></td>
            <td><a href="{{ route('admin.group.user.menus', $user->id) }}" class="btn btn-primary btn-xs">Atur Menu</a></td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty-cell">Belum ada user aktif.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div><h2>Daftar Grup</h2><p>{{ $groups->total() }} grup.</p></div>
  </div>
  <div class="table-wrap"><table class="table">
    <thead>
      <tr>
        <th>No</th>
        <th>Kode</th>
        <th>Nama Grup</th>
        <th>Level</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($groups as $index => $g)
      <tr>
        <td>{{ $groups->firstItem() ? $groups->firstItem() + $index : $index + 1 }}</td>
        <td class="mono">{{ $g->code ?? '-' }}</td>
        <td>{{ $g->nama }}</td>
        <td><span class="pill {{ $g->group_level === 'admin' ? 'pill-amber' : 'pill-blue' }}">{{ $g->group_level ?? 'user_biasa' }}</span></td>
        <td>
          <div class="table-actions">
            <a href="{{ route('admin.group.users', $g->id) }}" class="btn btn-light btn-xs">Atur User</a>
            <a href="{{ route('admin.group.menus', $g->id) }}" class="btn btn-primary btn-xs">Atur Menu</a>
            <a href="{{ route('admin.group.edit', $g->id) }}" class="btn btn-ghost btn-xs">Edit</a>
            <form action="{{ route('admin.group.destroy', $g->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin menghapus grup ini?')">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
      @empty
      <tr><td colspan="5" class="empty-cell">Belum ada grup.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  @include('partials.pagination', ['paginator' => $groups, 'label' => 'grup'])
</div>
@endsection
