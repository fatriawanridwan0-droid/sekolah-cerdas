@extends('layouts.app')
@section('title', 'Organisasi &amp; Tata Kelas')
@section('content')
@php
    $basePath = request()->is('teacher/*') ? '/teacher' : '/admin';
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

{{-- Pilih level & kelas (@e25, @e27) --}}
<div class="panel">
  <form method="get" action="{{ $basePath }}/organization" class="toolbar-form" id="org-class-form">
    <label>Level sekolah
      <select name="level" id="org-level-select">
        <option value="">Semua level</option>
        @foreach($schoolLevels as $lv)
          <option value="{{ $lv }}" @selected($levelFilter === $lv)>{{ $lv }}</option>
        @endforeach
      </select>
    </label>
    <label class="grow">Cari kelas (minimal 3 huruf)
      <input type="search" id="org-class-search" placeholder="Contoh: 5A atau SD" autocomplete="off">
    </label>
    <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Tampilkan Kelas</button></div>
  </form>
  <form method="get" action="{{ $basePath }}/organization" id="org-class-selection-form">
    @if($levelFilter)<input type="hidden" name="level" value="{{ $levelFilter }}">@endif
    <label class="d-block">Kelas yang ditampilkan (multi-select, label mengikuti level sekolah)</label>
    <select name="class_ids[]" id="org-class-select" multiple size="8" style="width:100%;max-width:520px;">
      @foreach($classes as $c)
        <option value="{{ $c->id }}" data-name="{{ mb_strtolower($c->level_code . ' ' . $c->name) }}" data-level="{{ $c->level_code }}"
          @selected(in_array((int) $c->id, $selectedClassIds, true))>
          {{ $c->level_code }} · {{ $c->name }}{{ auth()->user()->role === 'admin' ? '' : (!empty($c->is_homeroom) ? ' (Wali Kelas)' : ' (Akses kolaborator)') }}
        </option>
      @endforeach
    </select>
    <p class="small muted">Pilih level untuk menyaring kelas, atau ketik minimal 3 huruf nama/level kelas. Tahan Ctrl / Cmd untuk memilih beberapa kelas.</p>
    <button class="btn btn-light btn-sm" type="submit">Terapkan Pilihan Kelas</button>
  </form>
</div>

@if(auth()->user()->role === 'admin')
{{-- @e26: nonaktifkan/aktifkan jabatan per level sekolah --}}
<div class="panel">
  <div class="panel-head"><div><h2>Atur Jabatan per Level Sekolah</h2><p>Menonaktifkan jabatan di sini berlaku untuk seluruh kelas pada level yang dipilih dan tidak tampil di menu user.</p></div></div>
  <form method="post" action="{{ $basePath }}/organization/positions/level-toggle" class="toolbar-form">@csrf
    <label>Level sekolah
      <select name="level_code" required>
        @foreach($schoolLevels as $lv)<option value="{{ $lv }}">{{ $lv }}</option>@endforeach
      </select>
    </label>
    <label class="grow">Jabatan
      <select name="position_id" required>
        @foreach(\Illuminate\Support\Facades\DB::table('org_positions')->orderBy('sort_order')->get() as $pos)
          <option value="{{ $pos->id }}">{{ $pos->name }} ({{ $pos->code }})</option>
        @endforeach
      </select>
    </label>
    <label>Status
      <select name="is_active" required>
        <option value="0">Nonaktifkan (OFF)</option>
        <option value="1">Aktifkan (ON)</option>
      </select>
    </label>
    <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Terapkan ke Level</button></div>
  </form>
</div>
@endif

@forelse($classPanels as $panel)
@php
    $class = $panel['class'];
    $classId = (int) $class->id;
    $positionRows = $panel['positionRows'];
    $members = $panel['members'];
    $suspendedMembers = $panel['suspendedMembers'];
    $students = $panel['students'];
    $periods = $panel['periods'];
    $collaborators = $panel['collaborators'];
    $availableTeachers = $panel['availableTeachers'];
    $classAllowed = $panel['classAllowed'];
    $memberIds = $members->pluck('student_id')->all();
    $canManageThisClass = $canManage && $classAllowed;
@endphp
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
            <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $pr->position_id }}" class="toolbar-form">@csrf
              <input type="hidden" name="name" value="{{ $pr->name }}">
              <button class="btn {{ $pr->is_active ? 'btn-ghost' : 'btn-primary' }} btn-xs" type="submit" name="is_active" value="{{ $pr->is_active ? '0' : '1' }}">
                {{ $pr->is_active ? 'OFF · Nonaktifkan' : 'ON · Aktifkan' }}
              </button>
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
  @forelse($members as $m)
    <div class="org-member-card">
      <div class="org-member-main">
        <div class="org-member-person">
          <strong>{{ $m->full_name }}</strong>
          <span class="mono muted small">{{ $m->identifier }}</span>
        </div>
        <div class="org-member-position">
          <span class="pill">{{ $m->name }}</span>
          <span class="mono muted small">{{ $m->code }}</span>
          @if($m->substitution_id)
            <p class="status status-on org-member-note">Pengganti sementara hingga {{ \Illuminate\Support\Carbon::parse($m->substitute_expires_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }} untuk {{ $m->original_full_name }}</p>
          @endif
        </div>
        <div class="org-member-actions">
          <button type="button" class="btn btn-light btn-xs" data-student-detail="{{ $m->student_id }}" data-class-id="{{ $classId }}">Detail</button>
          @if($canManageThisClass)
            <button type="button" class="btn btn-light btn-xs" data-org-manage-open="orgManageModal-{{ $m->id }}">Kelola jabatan</button>
          @endif
        </div>
      </div>
    </div>
    @if($canManageThisClass)
      @php
        $manageHasError = $errors->any() && (
            (string) old('old_membership_id') === (string) $m->id
            || (string) old('original_membership_id') === (string) $m->id
            || (old('old_membership_id') === null && (string) old('student_user_id') === (string) $m->student_id)
        );
      @endphp
      <dialog id="orgManageModal-{{ $m->id }}" class="scu-backdrop org-manage-modal" @if($manageHasError) data-auto-open="1" @endif aria-labelledby="orgManageTitle-{{ $m->id }}" style="border:0;max-width:none;width:100%;height:100%;margin:0;">
        <div class="scu-dialog" style="max-width:900px;">
          <div class="scu-head">
            <div>
              <h2 id="orgManageTitle-{{ $m->id }}">Kelola Jabatan</h2>
              <p class="small muted org-manage-subtitle">{{ $m->full_name }} &middot; {{ $m->name }} ({{ $m->code }})</p>
            </div>
            <button type="button" class="btn btn-ghost btn-xs" data-org-manage-close>Tutup</button>
          </div>
          @if($manageHasError)
            <div class="alert alert-danger org-manage-errors"><span>Periksa kembali isian: {{ $errors->first() }}</span></div>
          @endif
          <div class="org-manage-grid">
            @unless($m->substitution_id)
              <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $m->position_id }}/replace" class="org-action-form">
                @csrf
                <input type="hidden" name="old_membership_id" value="{{ $m->id }}">
                <h3>Ganti pemegang jabatan</h3>
                <label>Siswa pengganti
                  <select name="student_user_id" required>
                    <option value="">Pilih siswa aktif</option>
                    @foreach($students as $student)
                      @if((int) $student->id !== (int) $m->student_id)
                        <option value="{{ $student->id }}" @selected(old('old_membership_id') == $m->id && old('student_user_id') == $student->id)>
                          {{ $student->full_name }} ({{ $student->identifier }})
                        </option>
                      @endif
                    @endforeach
                  </select>
                </label>
                <label>Alasan (opsional)
                  <input type="text" name="reason" maxlength="255" value="{{ old('old_membership_id') == $m->id ? old('reason') : '' }}">
                </label>
                <button class="btn btn-light btn-xs" type="submit">Ganti pemegang</button>
              </form>
            @endunless
            <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $m->position_id }}/revoke" class="org-action-form">
              @csrf
              <input type="hidden" name="student_user_id" value="{{ $m->student_id }}">
              <h3>Cabut jabatan</h3>
              <label>Alasan (opsional)
                <input type="text" name="reason" placeholder="Alasan (opsional)" maxlength="255" value="{{ old('old_membership_id') === null && old('original_membership_id') === null && old('student_user_id') == $m->student_id ? old('reason') : '' }}">
              </label>
              <button class="btn btn-ghost btn-xs" type="submit">Cabut</button>
            </form>
            @unless($m->substitution_id)
              <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/positions/{{ $m->position_id }}/substitute" class="org-action-form org-action-wide">
                @csrf
                <input type="hidden" name="original_membership_id" value="{{ $m->id }}">
                <h3>Nonaktifkan sementara: {{ $m->full_name }}</h3>
                <div class="org-action-fields">
                  <label for="substitute-student-{{ $m->id }}">Siswa pengganti
                    <select id="substitute-student-{{ $m->id }}" name="substitute_student_id">
                      <option value="">Tanpa pengganti</option>
                      @foreach($students as $student)
                        @if((int) $student->id !== (int) $m->student_id)
                          <option value="{{ $student->id }}" @selected(old('original_membership_id') == $m->id && old('substitute_student_id') == $student->id)>
                            {{ $student->full_name }} ({{ $student->identifier }})
                          </option>
                        @endif
                      @endforeach
                    </select>
                  </label>
                  <label for="substitute-duration-type-{{ $m->id }}">Satuan durasi
                    <select id="substitute-duration-type-{{ $m->id }}" name="duration_type" required>
                      <option value="day" @selected(old('original_membership_id') == $m->id && old('duration_type') === 'day')>Hari</option>
                      <option value="week" @selected(old('original_membership_id') == $m->id && old('duration_type') === 'week')>Minggu</option>
                      <option value="month" @selected(old('original_membership_id') == $m->id && old('duration_type') === 'month')>Bulan</option>
                    </select>
                  </label>
                  <label for="substitute-duration-value-{{ $m->id }}">Durasi (1–365)
                    <input id="substitute-duration-value-{{ $m->id }}" type="number" name="duration_value" min="1" max="365" value="{{ old('original_membership_id') == $m->id ? old('duration_value', 1) : 1 }}" required>
                  </label>
                </div>
                <button class="btn btn-light btn-xs" type="submit">Nonaktifkan / tetapkan pengganti</button>
              </form>
            @endunless
          </div>
        </div>
      </dialog>
    @endif
  @empty
    <p class="empty-cell">Belum ada anggota peran aktif.</p>
  @endforelse
</div>

@if($suspendedMembers->isNotEmpty())
<div class="panel">
  <div class="panel-head"><div><h2>Jabatan Nonaktif Sementara</h2><p>Jabatan akan aktif kembali otomatis saat masa nonaktif berakhir, kecuali posisi atau periode kelas sudah berakhir.</p></div></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th scope="col">Siswa</th><th scope="col">Jabatan</th><th scope="col">Aktif kembali</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @foreach($suspendedMembers as $suspended)
      <tr>
        <td>{{ $suspended->full_name }} <span class="mono">{{ $suspended->identifier }}</span></td>
        <td>{{ $suspended->name }} <span class="mono">{{ $suspended->code }}</span></td>
        <td>{{ \Illuminate\Support\Carbon::parse($suspended->expires_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
        <td>
          <button type="button" class="btn btn-light btn-xs" data-student-detail="{{ $suspended->student_id }}" data-class-id="{{ $classId }}">Detail</button>
          @if($canManageThisClass)
            <form method="post" action="{{ $basePath }}/organization/classes/{{ $classId }}/suspensions/{{ $suspended->suspension_id }}/reactivate">@csrf
              <button class="btn btn-primary btn-xs" type="submit">Aktifkan sekarang</button>
            </form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@endif

@if($canManageThisClass)
<div class="panel">
  <div class="panel-head"><div><h2>Tetapkan Jabatan · {{ $class->level_code }} · {{ $class->name }}</h2><p>Pilih posisi aktif lalu siswa anggota kelas. Jabatan yang dinonaktifkan admin tidak ditampilkan di menu user.</p></div></div>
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
<div class="panel">
  <div class="panel-head"><div><h2>Periode Kegiatan</h2><p>{{ $periods->count() }} periode tercatat. Perhitungan mengikuti waktu server 00.00–23.59: otomatis aktif saat memasuki tanggal mulai dan otomatis menonaktifkan siswa dari jabatan setelah tanggal akhir.</p></div></div>
  @if($canManageThisClass)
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
        <td>{{ $class->name }}</td>
        <td>{{ $p->name ?? '-' }}</td>
        <td><span class="status {{ $p->status === 'active' ? 'status-on' : 'status-off' }}">{{ $p->status }}</span></td>
        <td>
          @if($canManageThisClass && $p->status === 'draft')
            <form method="post" action="{{ $basePath }}/organization/periods/{{ $p->id }}/activate">@csrf<button class="btn btn-light btn-xs" type="submit">Aktifkan</button></form>
          @endif
          @if($canManageThisClass && $p->status === 'active')
            <form method="post" action="{{ $basePath }}/organization/periods/{{ $p->id }}/end">@csrf<button class="btn btn-ghost btn-xs" type="submit">Akhiri</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty-cell">Belum ada periode.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@empty
<div class="panel empty-state">
  @if($classes->isEmpty())
    Tidak ada kelas yang dapat diakses akun ini. Minta admin/wali kelas menambahkan Anda sebagai wali kelas atau kolaborator.
  @else
    Belum ada kelas dipilih. Pilih satu atau beberapa kelas lalu tekan Tampilkan Kelas.
  @endif
</div>
@endforelse

<dialog id="organizationStudentModal" class="scu-backdrop" aria-labelledby="organizationStudentTitle" aria-describedby="organizationStudentBody" style="border:0;max-width:none;width:100%;height:100%;margin:0;">
  <div class="scu-dialog" style="max-width:720px;">
    <div class="scu-head">
      <h2 id="organizationStudentTitle">Detail Siswa</h2>
      <button type="button" class="btn btn-ghost btn-xs" id="organizationStudentClose">Tutup</button>
    </div>
    <div id="organizationStudentBody" class="small muted" aria-live="polite"></div>
  </div>
</dialog>

@push('scripts')
<script>
(function () {
  var modal = document.getElementById('organizationStudentModal');
  var body = document.getElementById('organizationStudentBody');
  var closeButton = document.getElementById('organizationStudentClose');
  var basePath = @json($basePath);
  var lastTrigger = null;

  function closeModal() {
    if (modal.open) modal.close();
  }

  function addRow(tableBody, label, value) {
    var row = document.createElement('tr');
    var heading = document.createElement('th');
    var cell = document.createElement('td');
    heading.scope = 'row';
    heading.textContent = label;
    cell.textContent = value || '-';
    row.appendChild(heading);
    row.appendChild(cell);
    tableBody.appendChild(row);
  }

  closeButton.addEventListener('click', closeModal);
  modal.addEventListener('close', function () {
    body.textContent = '';
    if (lastTrigger) lastTrigger.focus();
  });
  modal.addEventListener('click', function (event) {
    if (event.target === modal) closeModal();
  });

  document.querySelectorAll('[data-student-detail]').forEach(function (button) {
    button.addEventListener('click', async function () {
      lastTrigger = button;
      var studentId = button.getAttribute('data-student-detail');
      var classId = button.getAttribute('data-class-id');
      if (!modal.open) modal.showModal();
      body.textContent = 'Memuat detail siswa...';
      closeButton.focus();

      try {
        var response = await fetch(
          basePath + '/organization/classes/' + encodeURIComponent(classId) +
          '/students/' + encodeURIComponent(studentId) + '/detail',
          { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }
        );
        if (!response.ok) throw new Error('Detail siswa tidak dapat dimuat.');
        var data = await response.json();
        var student = data.student || {};
        body.textContent = '';
        var wrapper = document.createElement('div');
        wrapper.className = 'table-wrap';
        var table = document.createElement('table');
        table.className = 'table';
        var tableBody = document.createElement('tbody');
        addRow(tableBody, 'Nama', student.full_name);
        addRow(tableBody, 'NIS / Nomor Induk', student.identifier);
        addRow(tableBody, 'NISN', student.nisn);
        addRow(tableBody, 'Kelas', student.class_name);
        addRow(tableBody, 'Status Siswa', student.profile_status || (student.is_active ? 'Aktif' : 'Nonaktif'));
        addRow(tableBody, 'Tahun Masuk', student.entry_year);
        addRow(tableBody, 'Asal Sekolah', student.origin_school);
        (data.positions || []).forEach(function (position, index) {
          var state = position.status === 'suspended' ? ' (Nonaktif sementara)' : ' (Aktif)';
          addRow(tableBody, index === 0 ? 'Jabatan' : 'Jabatan lainnya', position.name + state);
        });
        table.appendChild(tableBody);
        wrapper.appendChild(table);
        body.appendChild(wrapper);
      } catch (error) {
        body.textContent = error.message || 'Terjadi kesalahan saat memuat detail siswa.';
      }
    });
  });

  document.querySelectorAll('[data-org-manage-open]').forEach(function (button) {
    button.addEventListener('click', function () {
      var dialog = document.getElementById(button.getAttribute('data-org-manage-open'));
      if (dialog && !dialog.open) dialog.showModal();
    });
  });

  document.querySelectorAll('.org-manage-modal').forEach(function (dialog) {
    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) dialog.close();
    });
    dialog.querySelectorAll('[data-org-manage-close]').forEach(function (button) {
      button.addEventListener('click', function () { dialog.close(); });
    });
    if (dialog.getAttribute('data-auto-open') === '1' && !dialog.open) {
      dialog.showModal();
    }
  });

  // @e25/@e27: pencarian kelas min 3 huruf + filter level
  var orgSearch = document.getElementById('org-class-search');
  var orgSelect = document.getElementById('org-class-select');
  var orgLevel = document.getElementById('org-level-select');
  function orgApplyFilter() {
    if (!orgSelect) return;
    var q = orgSearch ? orgSearch.value.trim().toLowerCase() : '';
    var lv = orgLevel ? orgLevel.value : '';
    Array.prototype.slice.call(orgSelect.options).forEach(function (o) {
      var hay = o.getAttribute('data-name') || '';
      var okLv = !lv || o.getAttribute('data-level') === lv;
      var okQ = q.length < 3 || hay.indexOf(q) !== -1;
      o.hidden = !(okLv && okQ);
    });
  }
  if (orgSearch) orgSearch.addEventListener('input', orgApplyFilter);
  if (orgLevel) orgLevel.addEventListener('change', orgApplyFilter);
  orgApplyFilter();
})();
</script>
@endpush
@endsection
