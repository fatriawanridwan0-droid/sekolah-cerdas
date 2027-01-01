@extends('layouts.app')

@section('title', 'Download ALP')

@section('content')
<section class="panel" aria-labelledby="alp-pull-title">
  <div class="panel-head">
    <div>
      <h2 id="alp-pull-title">Tarik File ALP dengan Token</h2>
      <p>Pilih tipe ALP, masukkan slug file, lalu gunakan token Super Admin untuk memvalidasi pengunduhan.</p>
    </div>
  </div>

  <form method="post" action="{{ route('admin.alp-files.pull') }}" class="alp-pull-grid">
    @csrf
    <label>Tipe ALP*
      <select name="category" required>
        <option value="">-- Pilih tipe --</option>
        @foreach($categories as $code => $label)
          <option value="{{ $code }}">{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <label>Slug*
      <input name="slug" maxlength="150" required placeholder="contoh: formulir-pendaftaran-siswa">
    </label>
    <label>Token*
      <input type="password" name="token" required autocomplete="off" placeholder="Masukkan token ALP">
    </label>
    <div class="form-actions" style="align-self:end;">
      <button type="submit" class="btn btn-primary">Tarik / Download</button>
    </div>
  </form>

  <form method="post" action="{{ route('admin.alp-files.token.generate') }}" style="margin-top:12px;">
    @csrf
    <button type="submit" class="btn btn-light btn-sm">Generate / Reset Token Bersama</button>
    <span class="small muted">{{ $downloadTokenConfigured ? 'Token bersama sudah dikonfigurasi.' : 'Token belum dikonfigurasi.' }}</span>
  </form>
</section>

<style>
.alp-pull-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) auto;gap:14px;align-items:end}
@media(max-width:820px){.alp-pull-grid{grid-template-columns:1fr}.alp-pull-grid .form-actions{justify-content:flex-start}}
</style>

<div class="page-heading">
  <div>
    <div class="eyebrow">DOWNLOAD ALP</div>
    <h1>Download ALP</h1>
    <p>Kelola file digital yang dapat diisi dan dicetak untuk Assessment, Laporan, dan Print Out.</p>
  </div>
</div>

<section class="panel" aria-labelledby="alp-assessment-forms">
  <div class="panel-head">
    <div>
      <h2 id="alp-assessment-forms">Formulir Pendaftaran ALP Assessment</h2>
      <p>Formulir PDF siap cetak sesuai struktur pendaftaran akun dan profil di sistem.</p>
    </div>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
    @foreach($assessmentForms as $form => $label)
      <div style="padding:14px;border:1px solid var(--border-soft);border-radius:12px;">
        <strong>{{ $label }}</strong>
        <div style="margin-top:10px;">
          <a class="btn btn-primary btn-sm" href="{{ route('admin.alp-assessment.form', $form) }}">Download PDF</a>
        </div>
      </div>
    @endforeach
  </div>
</section>

@foreach($categories as $category => $label)
  <section class="panel" aria-labelledby="alp-{{ $category }}">
    <div class="panel-head">
      <div>
        <h2 id="alp-{{ $category }}">{{ $label }}</h2>
        <p>Folder: storage/app/alp/{{ $category }}</p>
      </div>
      <div style="display:flex;align-items:center;gap:8px;">
        <span class="pill pill-blue">{{ count($files[$category]) }} file</span>
        <button type="button" class="btn btn-light btn-sm" data-alp-edit-category="{{ $category }}">Edit file</button>
      </div>
    </div>
    <form method="post" action="{{ route('admin.alp-files.upload', $category) }}" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:end;margin-bottom:14px;">
      @csrf
      <label style="flex:1;margin:0;">Unggah file ALP
        <input type="file" name="alp_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" required>
      </label>
      <button type="submit" class="btn btn-primary btn-sm">Unggah</button>
    </form>

    @forelse($files[$category] as $file)
      <div class="alp-file-row" style="display:grid;grid-template-columns:minmax(180px,1.4fr) minmax(140px,.8fr) minmax(100px,.6fr) auto auto auto;gap:12px;align-items:center;padding:12px;border:1px solid var(--border-soft);border-radius:10px;margin-bottom:10px;">
        <div>
          <strong>{{ $file['display_name'] }}</strong>
          <div class="small muted">File: {{ $file['name'] }}</div>
          <div class="small muted">{{ number_format($file['size'] / 1024, 1, ',', '.') }} KB</div>
        </div>
        <div class="small"><strong>Slug</strong><div class="mono">{{ $file['slug'] ?: '-' }}</div></div>
        <div class="small"><strong>Tipe</strong><div>{{ $label }}</div></div>
        <span class="pill {{ $file['is_active'] ? 'pill-green' : 'pill-amber' }}">{{ $file['is_active'] ? 'Aktif' : 'Nonaktif' }}</span>
        @if($file['metadata_id'])
          <details>
            <summary class="btn btn-light btn-sm">Edit</summary>
            <form method="post" action="{{ route('admin.alp-files.update', $file['metadata_id']) }}" style="margin-top:10px;">
              @csrf
              <label>Nama file<input name="display_name" value="{{ $file['display_name'] }}" maxlength="150" required></label>
              <label>Slug<input name="slug" value="{{ $file['slug'] }}" maxlength="150" required></label>
              <label style="display:flex;gap:6px;align-items:center;">
                <input type="checkbox" name="is_active" value="1" {{ $file['is_active'] ? 'checked' : '' }}> Aktif
              </label>
              <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </form>
          </details>
          <form method="post" action="{{ route('admin.alp-files.destroy', $file['metadata_id']) }}" onsubmit="return confirm('Hapus file ALP ini?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
          </form>
        @endif
      </div>
    @empty
      <p class="muted mb-0">Belum ada file. Letakkan file digital ke folder storage/app/alp/{{ $category }}.</p>
    @endforelse
  </section>
@endforeach

<script>
document.querySelectorAll('[data-alp-edit-category]').forEach(function (button) {
  button.addEventListener('click', function () {
    var category = button.getAttribute('data-alp-edit-category');
    var panel = button.closest('.panel');
    var details = panel.querySelectorAll('details');
    details.forEach(function (item) { item.open = true; });
  });
});
</script>
@endsection
