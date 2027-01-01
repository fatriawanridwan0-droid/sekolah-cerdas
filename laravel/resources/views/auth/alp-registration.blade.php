@extends('layouts.app')
@section('title', 'Pendaftaran ALP')
@section('content')
<section class="auth-wrap alp-registration-wrap">
  <div class="auth-card auth-card-wide alp-registration-card">
    <div class="eyebrow">PENDAFTARAN DIGITAL ALP</div>
    <h1>Ajukan Pembuatan Akun</h1>
    <p class="muted">Pilih jenis akun untuk menampilkan form yang sesuai. Semua permohonan menunggu persetujuan.</p>

    @if($errors->any())
      <div class="alert alert-danger" role="alert">
        <strong>Periksa kembali data berikut:</strong>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif

    <form method="post" action="/alp/registration" id="alp-registration-form">
      @csrf

      <fieldset class="alp-form-section">
        <legend>1. Jenis akun</legend>
        <label>Jenis akun <span class="required">*</span>
          <select name="account_type" id="alp-account-type" required>
            <option value="">-- Pilih jenis akun --</option>
            @foreach($types as $value => $label)
              <option value="{{ $value }}" @selected(old('account_type') === $value)>{{ $label }}</option>
            @endforeach
          </select>
        </label>
      </fieldset>

      <fieldset class="alp-form-section">
        <legend>2. Identitas akun</legend>
        <div class="alp-form-grid">
          <label>Nama lengkap <span class="required">*</span><input name="full_name" value="{{ old('full_name') }}" maxlength="150" required></label>
          <label id="alp-identifier-label">Nomor induk <span class="required">*</span><input name="identifier" value="{{ old('identifier') }}" maxlength="40" required></label>
          <label>Email <span class="required">*</span><input type="email" name="email" value="{{ old('email') }}" maxlength="190" required></label>
          <label>No. telepon<input name="phone" value="{{ old('phone') }}" maxlength="30"></label>
          <label>Password <span class="required">*</span><input type="password" name="password" minlength="10" required></label>
          <label>Ulangi password <span class="required">*</span><input type="password" name="password_confirmation" minlength="10" required></label>
        </div>
      </fieldset>

      <fieldset class="alp-form-section">
        <legend>3. Data pribadi</legend>
        <div class="alp-form-grid">
          <label>NIK<input name="nik" value="{{ old('nik') }}" maxlength="30"></label>
          <label>Jenis kelamin<select name="gender"><option value="">-- Pilih --</option><option value="L" @selected(old('gender') === 'L')>Laki-laki</option><option value="P" @selected(old('gender') === 'P')>Perempuan</option></select></label>
          <label>Tempat lahir<input name="birth_place" value="{{ old('birth_place') }}" maxlength="100"></label>
          <label>Tanggal lahir<input type="date" name="birth_date" value="{{ old('birth_date') }}"></label>
          <label>Agama<input name="religion" value="{{ old('religion') }}" maxlength="50"></label>
          <label>Kewarganegaraan<select name="citizenship"><option value="WNI" @selected(old('citizenship','WNI') === 'WNI')>WNI</option><option value="WNA" @selected(old('citizenship') === 'WNA')>WNA</option></select></label>
          <label>Suku<input name="ethnicity" value="{{ old('ethnicity') }}" maxlength="50"></label>
          <label>No. telepon (alternatif)<input name="phone_secondary" value="{{ old('phone_secondary') }}" maxlength="30"></label>
        </div>
      </fieldset>

      <fieldset class="alp-form-section">
        <legend>4. Alamat dan KK</legend>
        <div class="alp-form-grid">
          <label class="alp-span-2">Alamat lengkap <span class="required">*</span><input name="address" value="{{ old('address') }}" maxlength="255" required></label>
          <label>RT<input name="rt" value="{{ old('rt') }}" maxlength="10"></label>
          <label>RW<input name="rw" value="{{ old('rw') }}" maxlength="10"></label>
          <label>Kelurahan/Desa<input name="kelurahan" value="{{ old('kelurahan') }}" maxlength="100"></label>
          <label>Kecamatan<input name="kecamatan" value="{{ old('kecamatan') }}" maxlength="100"></label>
          <label>Kabupaten/Kota<input name="kabupaten_kota" value="{{ old('kabupaten_kota') }}" maxlength="100"></label>
          <label>Provinsi<input name="provinsi" value="{{ old('provinsi') }}" maxlength="100"></label>
          <label>Kode pos<input name="postal_code" value="{{ old('postal_code') }}" maxlength="10"></label>
          <label class="alp-family-field" hidden>No. KK (16 digit)<input name="no_kk" value="{{ old('no_kk') }}" maxlength="20"></label>
        </div>
      </fieldset>

      <fieldset class="alp-form-section alp-role-section" id="alp-siswa" hidden>
        <legend>5. Data khusus Siswa</legend>
        <div class="alp-form-grid">
          <label>NISN<input name="nisn" value="{{ old('nisn') }}" maxlength="30"></label>
          <label>Kelas <span class="required">*</span><select name="class_id"><option value="">-- Pilih kelas --</option>@foreach($classes as $class)<option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->level_code }} - {{ $class->name }} ({{ $class->year_name }})</option>@endforeach</select></label>
          <label>Tahun masuk<input type="number" name="entry_year" value="{{ old('entry_year') }}" min="2000" max="2100"></label>
          <label>Asal sekolah<input name="origin_school" value="{{ old('origin_school') }}" maxlength="150"></label>
        </div>
      </fieldset>

      <fieldset class="alp-form-section alp-role-section" id="alp-staff-guru" hidden>
        <legend>5. Data khusus Staff/Guru</legend>
        <div class="alp-form-grid">
          <label>NIP<input name="nip" value="{{ old('nip') }}" maxlength="30"></label>
          <label>NUPTK<input name="nuptk" value="{{ old('nuptk') }}" maxlength="30"></label>
          <label>Kategori pegawai<select name="staff_category"><option value="">-- Pilih --</option><option value="pns">PNS</option><option value="pppk">PPPK</option><option value="non_asn">Non-ASN</option></select></label>
          <label>Jenis kontrak<select name="contract_type"><option value="">-- Pilih --</option><option value="pppk_penuh">PPPK Penuh</option><option value="pppk_paruh">PPPK Paruh</option><option value="honorer">Honorer</option><option value="gtt">GTT</option><option value="gty">GTY</option><option value="kontrak_sekolah">Kontrak Sekolah</option><option value="magang">Magang</option><option value="relawan">Relawan</option><option value="lainnya">Lainnya</option></select></label>
          <label>TMT<input type="date" name="tmt" value="{{ old('tmt') }}"></label>
          <label>Kontrak mulai<input type="date" name="contract_start" value="{{ old('contract_start') }}"></label>
          <label>Kontrak berakhir<input type="date" name="contract_end" value="{{ old('contract_end') }}"></label>
          <label>No. SK<input name="sk_number" value="{{ old('sk_number') }}" maxlength="100"></label>
          <label class="alp-span-2">Mata pelajaran utama<input name="main_subject" value="{{ old('main_subject') }}" maxlength="100"></label>
        </div>
      </fieldset>

      <fieldset class="alp-form-section alp-role-section" id="alp-admin" hidden>
        <legend>5. Data khusus Akun Admin</legend>
        <p class="muted small">Nomor induk pada bagian Identitas Akun menjadi identifier admin.</p>
        <div class="alp-form-grid">
          <label>NUPTK<input name="nuptk" value="{{ old('nuptk') }}" maxlength="30"></label>
          <label>Kategori pegawai<select name="staff_category"><option value="">-- Pilih --</option><option value="pns">PNS</option><option value="pppk">PPPK</option><option value="non_asn">Non-ASN</option></select></label>
          <label>Jenis kontrak<select name="contract_type"><option value="">-- Pilih --</option><option value="pppk_penuh">PPPK Penuh</option><option value="pppk_paruh">PPPK Paruh</option><option value="honorer">Honorer</option><option value="gtt">GTT</option><option value="gty">GTY</option><option value="kontrak_sekolah">Kontrak Sekolah</option><option value="magang">Magang</option><option value="relawan">Relawan</option><option value="lainnya">Lainnya</option></select></label>
          <label>No. SK<input name="sk_number" value="{{ old('sk_number') }}" maxlength="100"></label>
          <label class="alp-span-2">Mata pelajaran utama<input name="main_subject" value="{{ old('main_subject') }}" maxlength="100"></label>
        </div>
      </fieldset>

      <fieldset class="alp-form-section alp-role-section" id="alp-orang-tua" hidden>
        <legend>5. Data khusus Orang Tua/Wali</legend>
        <div class="alp-form-grid">
          <label>Hubungan<select name="guardian_relation"><option value="ayah">Ayah</option><option value="ibu">Ibu</option><option value="wali">Wali</option></select></label>
          <label>Nomor induk siswa terkait<input name="guardian_student_identifier" value="{{ old('guardian_student_identifier') }}" maxlength="40"></label>
          <label>Pekerjaan<input name="guardian_occupation" value="{{ old('guardian_occupation') }}" maxlength="100"></label>
        </div>
      </fieldset>

      <div class="form-actions alp-form-actions">
        <button type="submit" class="btn btn-primary">Kirim Permohonan</button>
        <a href="/login" class="btn btn-light">Kembali ke Login</a>
      </div>
    </form>
  </div>
</section>

<style>
.alp-registration-wrap{align-items:flex-start;padding-top:26px}
.alp-registration-card{width:min(980px,96vw)}
.alp-form-section{margin:0 0 16px;padding:18px;border:1px solid var(--border-soft,#e2e8f0);border-radius:14px;background:#fff}
.alp-form-section legend{padding:0 8px;font-weight:800;color:var(--text-main,#0f172a)}
.alp-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.alp-form-grid label{margin:0}
.alp-span-2{grid-column:1/-1}
.alp-role-section:not([hidden]){border-color:#c7d2fe;background:#f8fafc}
.alp-form-actions{justify-content:flex-end}
@media(max-width:720px){.alp-form-grid{grid-template-columns:1fr}.alp-span-2{grid-column:auto}}
</style>

<script>
(function () {
  var typeSelect = document.getElementById('alp-account-type');
  var identifierLabel = document.getElementById('alp-identifier-label');
  var familyFields = document.querySelectorAll('.alp-family-field');
  var panels = ['siswa','staff-guru','admin','orang-tua'].map(function (type) {
    return document.getElementById('alp-' + type);
  });
  function syncForm() {
    var value = typeSelect.value;
    panels.forEach(function (panel) {
      panel.hidden = true;
      panel.querySelectorAll('input,select').forEach(function (field) { field.disabled = true; });
    });
    familyFields.forEach(function (field) {
      field.hidden = value !== 'siswa' && value !== 'orang_tua';
    });
    var selectedId = value === 'staff_guru' ? 'alp-staff-guru' : ('alp-' + value);
    var selected = document.getElementById(selectedId);
    if (selected) {
      selected.hidden = false;
      selected.querySelectorAll('input,select').forEach(function (field) { field.disabled = false; });
    }
    var oldIdentifier = identifierLabel.querySelector('input')?.value || '';
    identifierLabel.innerHTML = value === 'siswa'
      ? 'NIS/NISN <span class="required">*</span><input name="identifier" maxlength="40" required>'
      : value === 'staff_guru'
        ? 'NIP <span class="required">*</span><input name="identifier" maxlength="40" required>'
        : value === 'admin'
          ? 'Nomor induk admin <span class="required">*</span><input name="identifier" maxlength="40" required>'
          : 'Nomor induk / Username <span class="required">*</span><input name="identifier" maxlength="40" required>';
  identifierLabel.querySelector('input').value = oldIdentifier;
  }
  typeSelect.addEventListener('change', syncForm);
  syncForm();
})();
</script>
@endsection
