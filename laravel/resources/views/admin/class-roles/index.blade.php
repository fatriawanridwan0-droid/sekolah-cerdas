@extends('layouts.app')
@section('title', 'Peran Siswa Kelas')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">KELAS & PERAN SISWA</div>
    <h1>Peran Siswa Kelas</h1>
    <p>Tetapkan Ketua Kelas dan Bendahara per kelas. Peran ini dipakai untuk alur persetujuan absensi dan kas.</p>
  </div>
</div>

<div class="panel">
  <form method="get" action="/admin/class-roles" class="toolbar-form">
    <label class="grow">Kelas
      <select name="class_id" class="input-control">
        @foreach($classes as $c)
          <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->level_code }} · {{ $c->name }} ({{ $c->year_name }}) {{ $c->is_active ? '' : '— tidak aktif' }}</option>
        @endforeach
      </select>
    </label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Tampilkan</button></div>
  </form>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Wali Kelas (Resmi)</h2>
      <p>Kelas: <b>{{ $selectedClass ? ($selectedClass->level_code.' · '.$selectedClass->name) : '-' }}</b></p>
      <p>Wali kelas saat ini: <b>{{ $homeroomTeacher->full_name ?? 'Belum ditetapkan' }}</b> @if(!empty($homeroomTeacher?->identifier)) <span class="mono">({{ $homeroomTeacher->identifier }})</span> @endif</p>
    </div>
    @if($selectedClass)
      <a class="btn btn-light btn-sm" href="/admin/classes/{{ $selectedClass->id }}/edit">Atur Wali Kelas</a>
    @endif
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Tambah / Tetapkan Peran</h2><p>Tetapkan Ketua Kelas / Bendahara untuk kelas ini.</p></div></div>
  <form method="post" action="/admin/class-roles" class="form-grid">@csrf
    <input type="hidden" name="class_id" value="{{ $classId }}">
    <label>Siswa
      <select name="student_user_id" class="input-control" required>
        <option value="">Pilih siswa</option>
        @foreach($students as $s)
          <option value="{{ $s->id }}">{{ $s->full_name }} ({{ $s->identifier }})</option>
        @endforeach
      </select>
    </label>
    <label>Peran
      <select name="role_type" class="input-control" required>
        <option value="ketua_kelas">Ketua Kelas</option>
        <option value="bendahara">Bendahara</option>
      </select>
    </label>
    <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Simpan Peran</button></div>
  </form>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Daftar Peran Aktif</h2><p>{{ $roles->count() }} peran terdaftar untuk kelas ini.</p></div></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Siswa</th><th>Nomor Induk</th><th>Peran</th><th>Status</th><th>Ditetapkan oleh</th><th>Aksi</th></tr></thead><tbody>
    @forelse($roles as $r)
      <tr>
        <td><b>{{ $r->student_name }}</b></td>
        <td class="mono">{{ $r->student_identifier }}</td>
        <td><span class="pill {{ $r->role_type === 'ketua_kelas' ? 'pill-blue' : 'pill-green' }}">{{ $r->role_type === 'ketua_kelas' ? 'Ketua Kelas' : 'Bendahara' }}</span></td>
        <td><span class="status {{ $r->status === 'active' ? 'status-on' : 'status-off' }}">{{ $r->status }}</span></td>
        <td>{{ $r->assigned_by_name ?? '-' }}</td>
        <td><form method="post" action="/admin/class-roles/{{ $r->id }}/delete" onsubmit="return confirm('Hapus peran ini?')">@csrf<button class="btn btn-ghost btn-xs" type="submit">Hapus</button></form></td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty-cell">Belum ada peran siswa untuk kelas ini.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@endsection
