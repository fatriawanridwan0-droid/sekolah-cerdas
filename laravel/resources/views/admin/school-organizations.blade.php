@extends('layouts.app')
@section('title', 'Organisasi Sekolah')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KESISWAAN</div><h1>Organisasi Sekolah</h1><p>Kelola daftar organisasi dan persetujuan pendaftaran siswa.</p></div></div>

<section class="panel" aria-labelledby="create-organization-heading">
  <div class="panel-head">
    <div><h2 id="create-organization-heading">Tambah organisasi</h2><p>Data organisasi dan pengurus sekolah.</p></div>
    <details class="organization-create-disclosure" @if($errors->hasAny(['name', 'organization_type', 'organization_field', 'description', 'founded_on', 'activity_location', 'responsible_person', 'responsible_phone', 'contact_email', 'estimated_members', 'documents', 'documents.0', 'documents.1', 'documents.2', 'documents.3', 'documents.4'])) open @endif>
      <summary class="btn btn-primary"><span>Tambah data organisasi</span><span class="organization-disclosure-icon" aria-hidden="true"></span></summary>
      <form method="post" action="/admin/school-organizations" class="form-grid organization-create-form" enctype="multipart/form-data" aria-labelledby="create-organization-heading">
        @csrf
        <fieldset class="organization-form-group">
          <legend>A. Identitas Organisasi</legend>
          <label for="organization-name">Nama organisasi <span aria-hidden="true">*</span>
            <input id="organization-name" type="text" name="name" maxlength="120" value="{{ old('name') }}" autocomplete="organization" required @error('name') aria-invalid="true" aria-describedby="organization-name-error" @enderror>
            @error('name')<small class="organization-field-error" id="organization-name-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-type">Jenis organisasi <span aria-hidden="true">*</span>
            <input id="organization-type" type="text" name="organization_type" maxlength="100" value="{{ old('organization_type', 'Organisasi sekolah') }}" required @error('organization_type') aria-invalid="true" aria-describedby="organization-type-error" @enderror>
            @error('organization_type')<small class="organization-field-error" id="organization-type-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-field">Bidang organisasi
            <input id="organization-field" type="text" name="organization_field" maxlength="120" value="{{ old('organization_field') }}">
            @error('organization_field')<small class="organization-field-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-founded-on">Tanggal pembuatan
            <input id="organization-founded-on" type="date" name="founded_on" value="{{ old('founded_on') }}" max="{{ now()->toDateString() }}">
            @error('founded_on')<small class="organization-field-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-description" class="organization-field-full">Deskripsi organisasi
            <textarea id="organization-description" name="description" maxlength="2000" rows="3">{{ old('description') }}</textarea>
            @error('description')<small class="organization-field-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-location" class="organization-field-full">Alamat atau lokasi kegiatan
            <textarea id="organization-location" name="activity_location" maxlength="1000" rows="2" autocomplete="street-address">{{ old('activity_location') }}</textarea>
            @error('activity_location')<small class="organization-field-error">{{ $message }}</small>@enderror
          </label>
          <div class="organization-field-full">
            <span>Level kelas organisasi</span>
            <div style="display:flex;flex-wrap:wrap;gap:10px 18px;margin-top:6px;">
              @foreach(['PAUD','TK','SD','SMP','SMA','SMK'] as $level)
                <label style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                  <input type="checkbox" name="level_codes[]" value="{{ $level }}"
                    {{ in_array($level, old('level_codes', []), true) ? 'checked' : '' }}>
                  <span>{{ $level }}</span>
                </label>
              @endforeach
            </div>
            @error('level_codes')<small class="organization-field-error">{{ $message }}</small>@enderror
            <small class="organization-field-help">Pilih satu atau beberapa level yang dapat menggunakan organisasi ini.</small>
          </div>
        </fieldset>

        <fieldset class="organization-form-group">
          <legend>B. Data Pengurus</legend>
          <label for="organization-responsible">Nama ketua atau penanggung jawab <span aria-hidden="true">*</span>
            <input id="organization-responsible" type="text" name="responsible_person" maxlength="150" value="{{ old('responsible_person') }}" autocomplete="name" required @error('responsible_person') aria-invalid="true" aria-describedby="organization-responsible-error" @enderror>
            @error('responsible_person')<small class="organization-field-error" id="organization-responsible-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-phone">Nomor WhatsApp / telepon <span aria-hidden="true">*</span>
            <input id="organization-phone" type="tel" name="responsible_phone" maxlength="30" value="{{ old('responsible_phone') }}" autocomplete="tel" required @error('responsible_phone') aria-invalid="true" aria-describedby="organization-phone-error" @enderror>
            @error('responsible_phone')<small class="organization-field-error" id="organization-phone-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-email">Email organisasi / penanggung jawab
            <input id="organization-email" type="email" name="contact_email" maxlength="190" value="{{ old('contact_email') }}" autocomplete="email">
            @error('contact_email')<small class="organization-field-error">{{ $message }}</small>@enderror
          </label>
          <label for="organization-estimated-members">Perkiraan jumlah anggota
            <input id="organization-estimated-members" type="number" name="estimated_members" min="0" max="1000000" step="1" value="{{ old('estimated_members') }}">
            @error('estimated_members')<small class="organization-field-error">{{ $message }}</small>@enderror
          </label>
        </fieldset>

        <fieldset class="organization-form-group">
          <legend>Dokumen pendukung</legend>
          <label for="organization-documents" class="organization-field-full">Unggah dokumen
            <input id="organization-documents" type="file" name="documents[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.odt,.ods,.odp,.csv,.txt" aria-describedby="organization-documents-help">
            <small id="organization-documents-help" class="organization-field-help">Maksimal 5 file, masing-masing 10 MB. Format: PDF, dokumen Office, gambar, CSV, atau TXT.</small>
            @if($errors->hasAny(['documents', 'documents.0', 'documents.1', 'documents.2', 'documents.3', 'documents.4']))
              <small class="organization-field-error">{{ $errors->first('documents') ?: $errors->first('documents.0') ?: $errors->first('documents.1') ?: $errors->first('documents.2') ?: $errors->first('documents.3') ?: $errors->first('documents.4') }}</small>
            @endif
          </label>
        </fieldset>

        <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Simpan organisasi</button></div>
      </form>
    </details>
  </div>
</section>

<section class="panel" aria-labelledby="organizations-heading">
  <div class="panel-head"><div><h2 id="organizations-heading">Daftar organisasi</h2><p>{{ $organizations->count() }} organisasi.</p></div><div class="form-actions"><a class="btn btn-primary" href="/admin/school-organizations/operations">Operasional Organisasi</a><a class="btn btn-light" href="/admin/school-organizations/roster">Lihat organisasi siswa</a></div></div>
  <div class="table-wrap"><table class="table">
    <caption>Daftar organisasi sekolah</caption>
    <thead><tr><th scope="col">Organisasi</th><th scope="col">Rincian</th><th scope="col">Pengurus</th><th scope="col">Anggota</th><th scope="col">Dokumen</th><th scope="col">Status &amp; aksi</th></tr></thead>
    <tbody>
    @forelse($organizations as $organization)
      @php($organizationDocuments = $documentsByOrganization->get($organization->id, collect()))
      <tr>
        <td><strong>{{ $organization->name }}</strong><span class="table-sub">{{ $organization->organization_type }}</span>@if($organization->organization_field)<span class="table-sub">{{ $organization->organization_field }}</span>@endif</td>
        <td>{{ $organization->description ?: '-' }}
          <span class="table-sub">Dibuat: {{ $organization->founded_on ?: '-' }}</span>
          <span class="table-sub">Lokasi: {{ $organization->activity_location ?: '-' }}</span>
        </td>
        <td>{{ $organization->responsible_person ?: '-' }}<span class="table-sub">{{ $organization->responsible_phone ?: '-' }}</span><span class="table-sub">{{ $organization->contact_email ?: '-' }}</span></td>
        <td>{{ $organization->member_count }} aktif<span class="table-sub">Perkiraan: {{ $organization->estimated_members ?? '-' }}</span></td>
        <td>
          @if($organizationDocuments->isNotEmpty())
            <ul class="organization-document-list">
              @foreach($organizationDocuments as $document)
                <li><a href="{{ route('admin.school-organizations.documents.show', ['id' => $organization->id, 'documentId' => $document->id]) }}">{{ $document->original_name }}</a></li>
              @endforeach
            </ul>
          @else
            <span class="muted">Belum ada dokumen</span>
          @endif
        </td>
        <td><span class="badge">{{ $organization->is_active ? 'Aktif' : 'Nonaktif' }}</span><span class="table-sub">{{ $organization->document_count }} dokumen</span>
          <form method="post" action="/admin/school-organizations/{{ $organization->id }}/toggle">@csrf
            <button class="btn btn-light btn-xs" type="submit">{{ $organization->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty-cell">Belum ada organisasi sekolah.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>

<section class="panel" aria-labelledby="pending-enrollments-heading">
  <div class="panel-head"><div><h2 id="pending-enrollments-heading">Pendaftaran menunggu persetujuan</h2><p>{{ $pending->count() }} pendaftaran.</p></div></div>
  <div class="table-wrap"><table class="table">
    <caption>Pendaftaran siswa ke organisasi sekolah</caption>
    <thead><tr><th scope="col">ID siswa</th><th scope="col">Nama siswa</th><th scope="col">Organisasi</th><th scope="col">Diajukan</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse($pending as $enrollment)
      <tr><td>{{ $enrollment->identifier }}</td><td>{{ $enrollment->full_name }}</td><td>{{ $enrollment->organization_name }}</td><td>{{ $enrollment->created_at }}</td>
        <td><form method="post" action="/admin/school-organizations/enrollments/{{ $enrollment->id }}">@csrf
          <input type="text" name="review_note" maxlength="1000" placeholder="Catatan tinjauan">
          <button class="btn btn-primary btn-xs" type="submit" name="decision" value="approve">Setujui</button>
          <button class="btn btn-ghost btn-xs" type="submit" name="decision" value="reject">Tolak</button>
        </form></td></tr>
    @empty
      <tr><td colspan="5" class="empty-cell">Tidak ada pendaftaran yang menunggu.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@endsection
