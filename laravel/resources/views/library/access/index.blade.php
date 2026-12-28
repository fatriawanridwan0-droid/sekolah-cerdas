@extends('layouts.app')
@section('title', 'Akses Anggota Perpustakaan')
@section('content')
@php($u = auth()->user())
@php($canManage = \Illuminate\Support\Facades\Gate::forUser($u)->allows('library.access.manage'))
@php($actionLabels = ['activate' => 'Aktifkan', 'deactivate' => 'Nonaktifkan', 'graduate' => 'Lulus', 'withdraw' => 'Keluar', 're_enroll' => 'Daftar Ulang', 'transfer' => 'Pindah'])
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; KEANGGOTAAN</div>
    <h1>Akses Anggota Perpustakaan</h1>
    <p>Kelola status akses perpustakaan anggota aktif non-orang tua (aktif, nonaktif, lulus, keluar, pindah). Pencabutan akses ditolak bila anggota masih memiliki peminjaman aktif.</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.dashboard') }}">Dashboard</a>
  </div>
</div>

<div class="panel">
  <h2>Cari Anggota</h2>
  <form method="get" action="{{ route('library.access.index') }}" class="toolbar-form">
    <label>Cari nama / kode
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau kode anggota">
    </label>
    <label>Kelas
      <select name="class_id">
        <option value="">Semua kelas</option>
        @foreach ($classes as $class)
          <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->name }}</option>
        @endforeach
      </select>
    </label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn btn-light" href="{{ route('library.access.index') }}">Reset</a>
  </form>
</div>

<div class="panel">
  <h2>Daftar Anggota</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kode</th><th>Nama Anggota</th><th>Kelas</th><th>Status Akun</th><th>Pinjaman Aktif</th><th>Status Akses Perpustakaan</th><th>Aksi</th></tr></thead>
      <tbody>
      @forelse ($students as $student)
        @php($latest = $latestActions[$student->id] ?? null)
        @php($latestAction = $latest?->action)
        @php($hasAccess = in_array($latestAction, [null, 'activate', 're_enroll'], true))
        <tr>
          <td class="mono">{{ $student->identifier }}</td>
          <td><b>{{ $student->full_name }}</b></td>
          <td>{{ $classes->firstWhere('id', $student->class_id)?->name ?? '-' }}</td>
          <td><span class="status {{ $student->is_active ? 'status-on' : 'status-off' }}">{{ $student->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
          <td>{{ $student->active_loans_count }}</td>
          <td>
            @if ($hasAccess)
              <span class="status status-success">Aktif</span>
            @else
              <span class="status status-danger">{{ $actionLabels[$latestAction] ?? $latestAction }}</span>
            @endif
            @if ($latest)
              <br><span class="muted small">{{ $latest->action_date?->format('d M Y') }}{{ $latest->reason ? ' · ' . $latest->reason : '' }}</span>
            @endif
          </td>
          <td>
            @if ($canManage)
              <form method="post" action="{{ route('library.access.store', $student) }}" class="inline-actions" style="margin-top:0;">
                @csrf
                <select name="action" class="status-select">
                  @foreach ($actionLabels as $value => $label)
                    <option value="{{ $value }}" @selected($value === ($hasAccess ? 'deactivate' : 'activate'))>{{ $label }}</option>
                  @endforeach
                </select>
                <input type="text" name="reason" placeholder="Alasan (opsional)" maxlength="255">
                <button class="btn btn-primary btn-xs" type="submit" onclick="return confirm('Ubah status akses perpustakaan anggota ini?')">Simpan</button>
              </form>
            @else
              -
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty-cell">Tidak ada anggota yang sesuai.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $students, 'label' => 'anggota'])
</div>

<div class="panel">
  <h2>Riwayat Perubahan Akses Terbaru</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Tanggal</th><th>Anggota</th><th>Aksi</th><th>Alasan</th></tr></thead>
      <tbody>
      @forelse ($history as $row)
        <tr>
          <td>{{ $row->action_date?->format('d M Y') }}</td>
          <td>{{ $row->user?->full_name ?? '-' }} <span class="muted small">{{ $row->user?->identifier }}</span></td>
          <td><span class="badge">{{ $actionLabels[$row->action] ?? $row->action }}</span></td>
          <td>{{ $row->reason ?: '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="4" class="empty-cell">Belum ada riwayat perubahan akses.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
