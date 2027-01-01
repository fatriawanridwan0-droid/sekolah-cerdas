@extends('layouts.app')
@section('title', 'Akses Menu User')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">AKSES MENU PER USER</div>
    <h1>{{ $user->full_name }}</h1>
    <p>{{ $user->identifier }} · {{ $user->role }}</p>
  </div>
  <a href="{{ route('admin.group') }}" class="btn btn-light">Kembali</a>
</div>

<form method="POST" action="{{ route('admin.group.user.menus.sync', $user->id) }}">
  @csrf
  <div class="panel">
    <div class="panel-head">
      <div><h2>Menu Individual</h2><p>Centang menu tambahan yang boleh tampil untuk user ini.</p></div>
    </div>
    <div class="user-menu-access-list">
      @forelse ($menus as $menu)
        @if(is_null($menu->required_level))
          <label class="user-menu-access-item" for="user_menu_{{ $menu->id }}">
            <input
              type="checkbox"
              name="menu_ids[]"
              value="{{ $menu->id }}"
              id="user_menu_{{ $menu->id }}"
              {{ $assigned->get((int) $menu->id, false) ? 'checked' : '' }}
            >
            <span><strong>{{ $menu->label }}</strong><code>{{ $menu->key_code }}</code></span>
          </label>
        @else
          <a href="{{ route('admin.group', ['menu_id' => $menu->id]) }}" class="user-menu-access-item user-menu-access-protected" style="text-decoration:none;color:inherit;cursor:pointer;">
            <span><strong>{{ $menu->label }}</strong><code>{{ $menu->key_code }}</code></span>
            <span class="pill pill-amber">
              {{ $menu->required_level === 'super_admin' ? 'Hanya Super Admin' : 'Hanya Admin / Super Admin' }}
            </span>
          </a>
        @endif
      @empty
        <p class="muted">Belum ada master menu aktif.</p>
      @endforelse
    </div>
  </div>
  <div class="form-actions">
    <button type="submit" class="btn btn-primary">Simpan Akses Menu</button>
  </div>
</form>
@endsection
