@extends('layouts.app')
@section('title', 'Buat Laporan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PELAPORAN SISWA</div><h1>Buat laporan</h1><p>Pilih jalur tujuan sesuai konteks laporan. Jika petugas belum ditugaskan, laporan akan diteruskan ke administrasi sekolah.</p></div></div>
<form method="post" action="/student/reports" enctype="multipart/form-data" class="form-grid">
  @csrf
  <section class="panel span-2" aria-labelledby="destination-heading">
    <h2 id="destination-heading">Pilih tujuan awal</h2>
    @error('route_option')<p class="form-error" role="alert">{{ $message }}</p>@enderror
    @foreach($options as $category => $group)
      <fieldset style="margin-top:16px">
        <legend>{{ $group['title'] }}</legend>
        @foreach($group['options'] as $option)
          @php($radioId = 'route-' . md5($category . $option['key']))
          <label for="{{ $radioId }}" class="check-label" style="display:flex;align-items:flex-start;gap:10px;margin:10px 0">
            <input id="{{ $radioId }}" type="radio" name="route_option" value="{{ $category . '|' . $option['key'] }}" @checked(old('route_option') === $category . '|' . $option['key']) required>
            <span><strong>{{ $option['label'] }}</strong><br><span class="small muted">{{ $option['has_recipients'] ? 'Petugas tersedia.' : 'Petugas belum ditugaskan; administrasi sekolah akan menerima laporan.' }}</span></span>
          </label>
        @endforeach
      </fieldset>
    @endforeach
  </section>
  <section class="panel span-2" aria-labelledby="report-details-heading">
    <h2 id="report-details-heading">Rincian laporan</h2>
    <label for="report-title">Judul</label>
    <input id="report-title" name="title" value="{{ old('title') }}" maxlength="160" required>
    @error('title')<p class="form-error" role="alert">{{ $message }}</p>@enderror
    <label for="report-urgency" style="margin-top:12px">Tingkat prioritas</label>
    <select id="report-urgency" name="urgency" required>
      <option value="normal" @selected(old('urgency', 'normal') === 'normal')>Normal</option>
      <option value="high" @selected(old('urgency') === 'high')>Tinggi</option>
    </select>
    @error('urgency')<p class="form-error" role="alert">{{ $message }}</p>@enderror
    <label for="report-description" style="margin-top:12px">Ceritakan kejadian atau kendala</label>
    <textarea id="report-description" name="description" rows="7" maxlength="10000" required>{{ old('description') }}</textarea>
    @error('description')<p class="form-error" role="alert">{{ $message }}</p>@enderror
    <label for="report-attachments" style="margin-top:12px">Lampiran (opsional, maksimal 5 file)</label>
    <input id="report-attachments" type="file" name="attachments[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,application/pdf,.doc,.docx,.txt" data-attachment-input>
    <div id="report-attachment-preview" class="small" aria-live="polite"></div>
    <p class="small muted">File didukung: gambar, video MP4/WebM, PDF, DOC/DOCX, atau TXT. Lampiran hanya dapat dibuka oleh pelapor dan petugas laporan.</p>
    @error('attachments')<p class="form-error" role="alert">{{ $message }}</p>@enderror
    @foreach($errors->get('attachments.*') as $messages)@foreach($messages as $message)<p class="form-error" role="alert">{{ $message }}</p>@endforeach @endforeach
  </section>
  <div class="form-actions span-2">
    <a class="btn btn-light" href="/student/reports">Batal</a>
    <button class="btn btn-primary" type="submit">Kirim laporan</button>
  </div>
</form>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-attachment-input]').forEach((input) => {
  const preview = document.getElementById('report-attachment-preview');
  const objectUrls = [];
  const clearPreview = () => {
    objectUrls.forEach((url) => URL.revokeObjectURL(url));
    objectUrls.length = 0;
    preview.replaceChildren();
  };
  input.addEventListener('change', () => {
    clearPreview();
    Array.from(input.files || []).forEach((file) => {
      const item = document.createElement('div');
      item.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
      if (file.type.startsWith('image/') || file.type.startsWith('video/')) {
        const url = URL.createObjectURL(file);
        objectUrls.push(url);
        const media = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
        media.src = url;
        if (media instanceof HTMLVideoElement) media.controls = true;
        else media.alt = `Pratinjau ${file.name}`;
        item.append(media);
      }
      preview.append(item);
    });
  });
  window.addEventListener('pagehide', clearPreview, { once: true });
});
</script>
@endpush
