@extends('layouts.app')
@section('title', 'Organisasi &amp; Tata Kelas')
@section('content')
@php
    $basePath = request()->is('teacher/*') ? '/teacher' : '/admin';
    $memberIds = $members->pluck('student_id')->all();
    $canManageThisClass = $canManage && ($classAllowed ?? false);
@endphp

<div class="page-heading">
  <div>
    <div class="eyebrow">ORGANISASI KELAS</div>
    <h1>Organisasi &amp; Tata Kelas</h1>
    <p>Jabatan per kelas, keanggotaan, dan periode kegiatan.</p>
  </div>
</div>

@if($pendingInvitations->isNotEmpty())
<div class="panel">
  <div class="panel-head"><div><h2>Undangan kolaborator</h2><p>Terima undangan untuk mendapat akses organisasi kelas.</p></div></div>
  @foreach($pendingInvitations as $invitation)
    <div class="toolbar-form">
      <span>{{ $invitation->inviter_name }} mengundang Anda ke kelas {{ $invitation->class_name }}.</span>
      <form method="post" action="/teacher/organization/invitations/{{ $invitation->id }}">@csrf
        <button class="btn btn-primary" type="submit" name="decision" value="accept">Terima</button>
        <button class="btn btn-ghost" type="submit" name="decision" value="decline">Tolak</button>
      </form>
    </div>
  @endforeach
</div>
@endif

{{-- Katalog jabatan --}}
<div class="panel">
  <div class="panel-head"><div><h2>Jabatan</h2><p>{{ $positions->count() }} jabatan terdaftar.</p></div></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Kode</th><th>Nama</th><th>Tipe</th></tr></thead><tbody>
    @foreach($positions as $p)
      <tr>
        <td class="mono">{{ $p->code }}</td>
        <td>{{ $p->name }}</td>
        <td>
          @if($p->is_core)
            Inti
          @else
            Opsional
          @endif
        </td>
      </tr>
    @endforeach
  </tbody></table></div>
</div>

{{-- Pilih kelas --}}
<div class="panel">
  <form method="get" action="{{ $basePath }}/organization" class="toolbar-form">
    <label class="grow">Kelas
      <select name="class_id" class="input-control">
        @foreach($classes as $c)
          <option value="{{ $c->id }}" @selected(request()->query('class_id') == $c->id)>{{ $c->name }}</option>
        @endforeach
      </select>
    </label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Tampilkan</button></div>
  </form>
</div>

@if($class)
<div class="panel">
  <div class="panel-head"><div><h2>Kelas: {{ $class->name }}</h2><p>Jabatan per kelas ini.</p></div></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Jabatan</th><th>Tipe</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($positionRows as $pr)
      <tr>
        <td>{{ $pr->name }} <span class="mono">{{ $pr->code }}</span></td>
        <td>
          @if($pr->is_core)
            Inti
          @else
            Opsional
          @endif
        </td>
        <td><span class="status {{ $pr->is_active ? 'status-on' : 'status-off' }}">{{ $pr->is_active ? 'Aktif' : 'Tidak aktif' }}</span></td>
        <td>
          @if($canManageThisClass)
            <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $pr->position_id }}" class="form-grid">@csrf
              <label>Nama jabatan
                <input type="text" name="name" value="{{ $pr->name }}" maxlength="100" required>
              </label>
              <label><input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked($pr->is_active)> Aktif
              </label>
              <button class="btn btn-light btn-xs" type="submit">Simpan</button>
            </form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="4" class="empty-cell">Belum ada posisi untuk kelas ini.</td></tr>
    @endforelse
  </tbody></table></div>
</div>

@if($canManageThisClass)
<div class="panel">
  <div class="panel-head"><div><h2>Undang kolaborator</h2><p>Guru harus menerima undangan sebelum dapat melihat dan mengelola organisasi kelas ini.</p></div></div>
  @if($availableTeachers->isNotEmpty())
    <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/collaborators" class="form-grid">@csrf
      <label>Guru
        <select name="teacher_id" required>
          <option value="">Pilih guru</option>
          @foreach($availableTeachers as $teacher)
            <option value="{{ $teacher->id }}">{{ $teacher->identifier }} &middot; {{ $teacher->full_name }}</option>
          @endforeach
        </select>
      </label>
      <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Kirim undangan</button></div>
    </form>
  @else
    <p>Belum ada guru lain yang bisa diundang.</p>
  @endif
  @if($collaborators->isNotEmpty())
    <h3>Kolaborator kelas</h3>
    <div class="table-wrap"><table class="table">
      <caption>Kolaborator kelas {{ $class->name }}</caption>
      <thead><tr><th scope="col">Guru</th><th scope="col">Status undangan</th></tr></thead>
      <tbody>
      @foreach($collaborators as $collaborator)
        <tr><td>{{ $collaborator->full_name }} ({{ $collaborator->identifier }})</td><td>{{ $collaborator->status === 'accepted' ? 'Aktif' : ucfirst($collaborator->status) }}</td></tr>
      @endforeach
      </tbody>
    </table></div>
  @endif
</div>
@endif

<div class="panel">
  <div class="panel-head"><div><h2>Anggota Peran Aktif</h2><p>{{ $members->count() }} anggota.</p></div></div>
  <div class="table-wrap"><table class="table"><thead><tr><th scope="col">Siswa</th><th scope="col">Nomor Induk</th><th scope="col">Posisi</th><th scope="col">Aksi</th></tr></thead><tbody>
    @forelse($members as $m)
      <tr>
        <td><b>{{ $m->full_name }}</b></td>
        <td class="mono">{{ $m->identifier }}</td>
        <td>
          {{ $m->name }} <span class="mono">{{ $m->code }}</span>
          @if($m->substitution_id)
            <p class="status status-on">Pengganti sementara hingga {{ \Illuminate\Support\Carbon::parse($m->substitute_expires_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
          @endif
        </td>
        <td>
          @if($canManageThisClass)
            <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $m->position_id }}/revoke">@csrf
              <input type="hidden" name="student_user_id" value="{{ $m->student_id }}">
              <input type="text" name="reason" placeholder="Alasan (opsional)">
              <button class="btn btn-ghost btn-xs" type="submit">Cabut</button>
            </form>
            @unless($m->substitution_id)
              <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $m->position_id }}/substitute" class="form-grid">
                @csrf
                <fieldset>
                  <legend>Atur pengganti untuk {{ $m->full_name }}</legend>
                  <input type="hidden" name="original_membership_id" value="{{ $m->id }}">
                  <label for="substitute-student-{{ $m->id }}">Siswa pengganti</label>
                  <select id="substitute-student-{{ $m->id }}" name="substitute_student_id" required>
                    <option value="">Pilih siswa</option>
                    @foreach($students as $student)
                      @if((int) $student->id !== (int) $m->student_id)
                        <option value="{{ $student->id }}" @selected(old('original_membership_id') == $m->id && old('substitute_student_id') == $student->id)>
                          {{ $student->full_name }} ({{ $student->identifier }})
                        </option>
                      @endif
                    @endforeach
                  </select>
                  <label for="substitute-duration-type-{{ $m->id }}">Satuan durasi</label>
                  <select id="substitute-duration-type-{{ $m->id }}" name="duration_type" required>
                    <option value="day" @selected(old('original_membership_id') == $m->id && old('duration_type') === 'day')>Hari</option>
                    <option value="week" @selected(old('original_membership_id') == $m->id && old('duration_type') === 'week')>Minggu</option>
                    <option value="month" @selected(old('original_membership_id') == $m->id && old('duration_type') === 'month')>Bulan</option>
                  </select>
                  <label for="substitute-duration-value-{{ $m->id }}">Durasi (1–365)</label>
                  <input id="substitute-duration-value-{{ $m->id }}" type="number" name="duration_value" min="1" max="365" value="{{ old('original_membership_id') == $m->id ? old('duration_value', 1) : 1 }}" required>
                  <button class="btn btn-light btn-xs" type="submit">Tetapkan pengganti</button>
                </fieldset>
              </form>
            @endunless
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="4" class="empty-cell">Belum ada anggota peran aktif.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@endif

@if($canManageThisClass)
<div class="panel">
  <div class="panel-head"><div><h2>Tetapkan Jabatan</h2><p>Pilih posisi aktif lalu siswa anggota kelas.</p></div></div>
  @foreach($positionRows as $pr)
    @if($pr->is_active)
      <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $pr->position_id }}/assign" class="form-grid">@csrf
        <input type="hidden" name="position_id" value="{{ $pr->position_id }}">
        <label>Siswa
          <select name="student_user_id" class="input-control" required>
            <option value="">Pilih siswa</option>
            @foreach($students as $s)
              @if(!in_array($s->id, $memberIds))
                <option value="{{ $s->id }}">{{ $s->full_name }} ({{ $s->identifier }})</option>
              @endif
            @endforeach
          </select>
        </label>
        <label>Alasan (opsional)
          <input type="text" name="reason" maxlength="255">
        </label>
        <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Tetapkan</button></div>
      </form>
    @endif
  @endforeach
</div>
@endif

{{-- Periode kegiatan --}}
<div class="panel">
  <div class="panel-head"><div><h2>Periode Kegiatan</h2><p>{{ $periods->count() }} periode tercatat.</p></div></div>
  @if($canManage && $classAllowed && $class)
    <form method="post" action="{{ $basePath }}/organization/periods" class="form-grid">@csrf
      <input type="hidden" name="class_id" value="{{ $classId }}">
      <label>Nama
        <input type="text" name="name" maxlength="120" placeholder="Periode 2026/2027">
      </label>
      <label>Tanggal mulai
        <input type="date" name="start_date">
      </label>
      <label>Tanggal akhir
        <input type="date" name="end_date">
      </label>
      <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Buat (draft)</button></div>
    </form>
  @endif
  <div class="table-wrap"><table class="table"><thead><tr><th>Periode</th><th>Kelas</th><th>Nama</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($periods as $p)
      <tr>
        <td class="mono">#{{ $p->id }}</td>
        <td>{{ $p->class_name ?? ($class->name ?? '-') }}</td>
        <td>{{ $p->name ?? '-' }}</td>
        <td><span class="status {{ $p->status === 'active' ? 'status-on' : 'status-off' }}">{{ $p->status }}</span></td>
        <td>
          @if($canManage && $p->status === 'draft')
            <form method="post" action="{{ $basePath }}/organization/periods/{{ $p->id }}/activate">@csrf<button class="btn btn-light btn-xs" type="submit">Aktifkan</button></form>
          @endif
          @if($canManage && $p->status === 'active')
            <form method="post" action="{{ $basePath }}/organization/periods/{{ $p->id }}/end">@csrf<button class="btn btn-ghost btn-xs" type="submit">Akhiri</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty-cell">Belum ada periode.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@endsection
