@extends('layouts.app')
@section('title', 'Tugas dan Pekerjaan Rumah')
@section('content')

<div class="page-heading">
  <div>
    <div class="eyebrow">PEMBELAJARAN</div>
    <h1>Tugas dan Pekerjaan Rumah</h1>
    <p>Kelola dan Pantau Pengumpulan Tugas Kelas Anda</p>
  </div>
</div>

<!-- Tabel Daftar Tugas -->
<div class="card">
  <div class="card-header">
    <div class="d-flex justify-content-between align-items-center">
      <h2 class="mb-0">Daftar Tugas</h2>
      <a href="javascript:void(0)" class="btn btn-primary" id="createAssignmentBtn">+ Buat Tugas</a>
    </div>
  </div>
  <div class="card-body">
    <form method="GET" action="/teacher/assignments" class="row g-3 mb-3">
      <div class="col-md-3">
        <input type="text" class="form-control" name="search" placeholder="Cari nama tugas..." value="{{ request('search') ?? '' }}">
      </div>
      <div class="col-md-2">
        <select class="form-select" name="class_id">
          <option value="">Semua Kelas</option>
          @foreach ($options as $o)
            <option value="{{ $o->class_id }}" {{ request('class_id') == $o->class_id ? 'selected' : '' }}>{{ $o->class_name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <select class="form-select" name="subject_id">
          <option value="">Semua Mata Pelajaran</option>
          @foreach ($options as $o)
            <option value="{{ $o->subject_id }}" {{ request('subject_id') == $o->subject_id ? 'selected' : '' }}>{{ $o->subject_name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <select class="form-select" name="status">
          <option value="">Semua Status</option>
          <option value="collected" {{ request('status') == 'collected' ? 'selected' : '' }}>Sudah Mengumpulkan</option>
          <option value="not_collected" {{ request('status') == 'not_collected' ? 'selected' : '' }}>Belum Mengumpulkan</option>
          <option value="late" {{ request('status') == 'late' ? 'selected' : '' }}>Terlambat</option>
        </select>
      </div>
      <div class="col-md-2">
        <select class="form-select" name="date_from">
          <option value="">Tanggal Mulai</option>
          <option value="-30" {{ request('date_from') == '-30' ? 'selected' : '' }}>30 hari terakhir</option>
          <option value="-90" {{ request('date_from') == '-90' ? 'selected' : '' }}>90 hari terakhir</option>
          <option value="-180" {{ request('date_from') == '-180' ? 'selected' : '' }}>6 bulan terakhir</option>
        </select>
      </div>
    </form>

    {{-- Tabel Tugas --}}
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Waktu Dibuat</th>
            <th>Nama Tugas</th>
            <th>Kelas</th>
            <th>Mata Pelajaran</th>
            <th>Deadline</th>
            <th>Target</th>
            <th>Sudah Mengumpulkan</th>
            <th>Belum Mengumpulkan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($assignments as $idx => $a)
          <tr>
            <td>{{ $idx + 1 }}</td>
            <td>{{ \Carbon\Carbon::parse($a->created_at)?->format('d M Y') ?? '-' }}</td>
            <td>
              <a href="/teacher/assignments/{{ $a->id }}">{{ Str::limit($a->title, 50) }}</a>
            </td>
            <td>
              {{ $a->class_name ?? '-' }}
            </td>
            <td>
              {{ $a->subject_name ?? '-' }}
            </td>
            <td>{{ \Carbon\Carbon::parse($a->due_at)?->format('d M Y') ?? '-' }}</td>
            <td>{{ $a->target_count ?? 0 }}</td>
            <td>{{ $a->submission_count ?? 0 }}</td>
            <td>{{ ($a->target_count ?? 0) - ($a->submission_count ?? 0) }}</td>
            <td>
              <a href="/teacher/assignments/{{ $a->id }}" class="btn btn-sm btn-outline-primary">Detail</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Pagination -->
@include('partials.pagination', ['paginator' => $assignments, 'label' => 'tugas'])

<!-- Kosong jika tidak ada tugas -->
@if($assignments->isEmpty())
<div class="empty-state">
  Belum ada tugas untuk akun ini.
</div>
@endif

--<!-- Form Buat Tugas Baru (tersembunyi secara default, muncul saat tombol ditekan) ---->
@if($createMode)
<div class="card mt-4">
  <div class="card-header">
    <h2>Buat Tugas Baru</h2>
  </div>
  <div class="card-body">
    {{-- Form lengkap --}}
    <form method="post" action="/teacher/assignments" class="form-grid">
    @csrf

    <label>Judul tugas<input name="title" required maxlength="180" value="{{ old('title') }}"></label>

    <label>Jenis tugas
    <select name="kind">
      <option value="tugas" {{ old('kind', 'tugas') === 'tugas' ? 'selected' : '' }}>Tugas</option>
      <option value="harian" {{ old('kind') === 'harian' ? 'selected' : '' }}>Harian</option>
      <option value="pr" {{ old('kind') === 'pr' ? 'selected' : '' }}>PR (Pekerjaan Rumah)</option>
    </select>
    </label>

    <label>Tipe soal
    <select name="assignment_type" id="assignmentType">
      <option value="legacy" {{ old('assignment_type', 'legacy') === 'legacy' ? 'selected' : '' }}>Sederhana (jawaban/lampiran)</option>
      <option value="mcq" {{ old('assignment_type') === 'mcq' ? 'selected' : '' }}>Pilihan Ganda</option>
      <option value="essay" {{ old('assignment_type') === 'essay' ? 'selected' : '' }}>Esai</option>
      <option value="mixed" {{ old('assignment_type') === 'mixed' ? 'selected' : '' }}>Gabungan (PG + Esai)</option>
    </select>
    </label>

    <label>Nilai maksimal<input type="number" name="max_score" min="1" max="1000" value="{{ old('max_score', 100) }}" required></label>

    <label>Mulai dikerjakan (opsional)<input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}"></label>
    <label>Batas pengumpulan<input type="datetime-local" name="due_at" required value="{{ old('due_at') }}"></label>
    <label>Terbitkan terjadwal (opsional)<input type="datetime-local" name="publish_at" value="{{ old('publish_at') }}"></label>

    <label>Status publikasi
    <select name="publish_action" id="publishAction">
      <option value="publish" {{ old('publish_action', 'publish') === 'publish' ? 'selected' : '' }}>Terbitkan sekarang</option>
      <option value="draft" {{ old('publish_action') === 'draft' ? 'selected' : '' }}>Simpan sebagai draf</option>
      <option value="schedule" {{ old('publish_action') === 'schedule' ? 'selected' : '' }}>Terjadwal</option>
    </select>
    </label>

    <label class="span-2">Instruksi / deskripsi<textarea name="description" rows="3">{{ old('description') }}</textarea></label>

    <div class="span-2" style="padding:12px; border:1px solid rgba(15,23,42,.08); border-radius:14px; background:#F8FAFC;">
      <label style="margin-bottom:8px;">Tujuan pengiriman
      <select name="recipient_mode" id="recipientMode">
        <option value="classes" {{ old('recipient_mode', 'classes') === 'classes' ? 'selected' : '' }}>Kelas terpilih</option>
        <option value="all_taught" {{ old('recipient_mode') === 'all_taught' ? 'selected' : '' }}>Semua kelas yang saya ampu</option>
        <option value="students" {{ old('recipient_mode') === 'students' ? 'selected' : '' }}>Siswa tertentu (perorangan)</option>
      </select>
      </label>
      <div id="classTargetWrap">
        <label>Kelas dan mata pelajaran (bisa pilih lebih dari satu)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;margin-top:8px;">
          @foreach ($options as $o)
          <label class="check-label" style="background:#fff;border:1px solid var(--border-soft);padding:10px 12px;border-radius:12px;">
            <input type="checkbox" name="targets[]" value="{{ $o->class_id }}|{{ $o->subject_id }}" class="target-option" {{ in_array($o->class_id.'|'.$o->subject_id, $oldTargets, true) ? 'checked' : '' }}>
            <span>{{ $o->class_name }} &middot; {{ $o->subject_name }}</span>
          </label>
          @endforeach
        </div>
        </label>
        <label class="check-label" style="margin-top:8px;"><input type="checkbox" id="selectAllTargets"> Pilih semua kelas/mapel saya</label>
      </div>
      <label id="studentIdsWrap" style="display:none; margin-top:10px;">Nomor induk siswa (pisah koma/enter)
      <textarea name="student_identifiers" rows="2" placeholder="Contoh: SISWA101, SISWA102">{{ old('student_identifiers') }}</textarea>
      <small class="field-hint">Pilih juga kelas/mapel target siswa. Sistem hanya mengirim ke siswa yang berada di kelas target.</small>
      </label>
      <label style="margin-top:10px;">Kecualikan siswa (opsional, nomor induk)
      <input name="exclude_identifiers" placeholder="Contoh: SISWA101, SISWA102" value="{{ old('exclude_identifiers') }}">
      </label>
    </div>

    <label class="check-label"><input type="checkbox" name="allow_resubmit" value="1" {{ old('allow_resubmit', '1') ? 'checked' : '' }}> Izinkan siswa kumpulkan ulang (jika direvisi/ditolak)</label>
    <label class="check-label"><input type="checkbox" name="shuffle_questions" value="1" {{ old('shuffle_questions') ? 'checked' : '' }}> Acak urutan soal</label>
    <label class="check-label"><input type="checkbox" name="shuffle_options" value="1" {{ old('shuffle_options') ? 'checked' : '' }}> Acak pilihan jawaban (PG)</label>
    <label class="check-label span-2"><input type="checkbox" name="confirm_schedule_warning" value="1" {{ old('confirm_schedule_warning') ? 'checked' : '' }}> Saya tetap ingin menerbitkan meski di luar jadwal mengajar / tenggat ≤ 24 jam (konfirmasi peringatan server)</label>

    <div class="span-2" id="questionBuilder" style="padding:14px; border:1px solid rgba(15,23,42,.08); border-radius:14px;">
      <div style="display:flex; justify-content:space-between; gap:10px; align-items:center; margin-bottom:10px;">
        <div>
          <h3 style="margin:0;">Soal Digital</h3>
          <p class="muted small" style="margin:4px 0 0;">Untuk PG, pilih satu kunci jawaban benar. Jika kunci belum diisi, tugas tetap bisa diterbitkan tetapi koreksi otomatis belum bisa.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <button type="button" class="btn btn-light btn-sm" id="addMcqBtn">+ Soal PG</button>
          <button type="button" class="btn btn-light btn-sm" id="addEssayBtn">+ Soal Esai</button>
        </div>
      </div>
      <div id="questionsWrap" class="stack" style="gap:12px;"></div>
    </div>

    <div class="form-actions span-2"><a class="btn btn-light" href="/teacher/assignments">Batal</a><button class="btn btn-primary" type="submit">Simpan Tugas</button></div>
    </form>
  </div>
</div>
@endif

@endsection