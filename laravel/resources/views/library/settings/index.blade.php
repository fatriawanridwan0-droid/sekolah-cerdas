@extends('layouts.app')
@section('title', 'Pengaturan Perpustakaan')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; PENGATURAN</div>
    <h1>Pengaturan Perpustakaan</h1>
    <p>Atur durasi peminjaman, denda, akses digital, dan keanggotaan. Perubahan dicatat di log aktivitas.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.dashboard') }}">Dashboard</a>
  </div>
</div>

<form method="post" action="{{ route('library.settings.update') }}">
  @csrf @method('PUT')
  @foreach ($groups as $groupTitle => $fields)
  <div class="panel">
    <h2>{{ $groupTitle }}</h2>
    <div class="form-grid">
      @foreach ($fields as $key => $meta)
        @php($current = old($key, $settings[$key]->value ?? ''))
        @if ($meta['type'] === 'bool')
          <label style="display:flex; align-items:center; gap:8px;">
            <input type="hidden" name="{{ $key }}" value="0">
            <input type="checkbox" name="{{ $key }}" value="1" @checked(filter_var($current, FILTER_VALIDATE_BOOLEAN))>
            <span>{{ $meta['label'] }}</span>
          </label>
        @else
          <label>{{ $meta['label'] }}
            <input type="number" name="{{ $key }}" min="0" step="1" value="{{ $current }}" required>
            @if (! empty($settings[$key]?->description))
              <span class="muted small">{{ $settings[$key]->description }}</span>
            @endif
          </label>
        @endif
      @endforeach
    </div>
  </div>
  @endforeach

  <div class="panel">
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
      <a class="btn btn-light" href="{{ route('library.settings.index') }}">Reset Form</a>
    </div>
  </div>
</form>
@endsection
