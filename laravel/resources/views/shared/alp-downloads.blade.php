@extends('layouts.app')

@section('title', 'Download ALP')

@section('content')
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
      <div class="d-flex align-items-center gap-3 mb-2" style="padding:10px;border:1px solid var(--border-soft);border-radius:10px;">
        <div style="flex:1;">
          <strong>{{ $file['display_name'] }}</strong>
          <div class="small muted">File: {{ $file['name'] }}</div>
          @if($file['slug'])
            <div class="small muted">Slug: {{ $file['slug'] }}</div>
          @endif
          <div class="small muted">{{ number_format($file['size'] / 1024, 1, ',', '.') }} KB</div>
        </div>
        <span class="pill {{ $file['is_active'] ? 'pill-green' : 'pill-amber' }}">{{ $file['is_active'] ? 'Aktif' : 'Nonaktif' }}</span>
        @if($file['is_active'])
          <a class="btn btn-light btn-sm" href="{{ route('alp.download', ['category' => $category, 'filename' => $file['name']]) }}">Download</a>
        @endif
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
