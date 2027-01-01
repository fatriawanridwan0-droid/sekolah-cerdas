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

    <form method="post" action="/alp/registration" id="alp-registration-form" enctype="multipart/form-data">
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
          <label>Jenjang sekolah <span class="required">*</span>
            <select name="school_level" id="alp-school-level">
              <option value="">-- Pilih jenjang --</option>
              @foreach($levels as $level)
                <option value="{{ $level }}" @selected(old('school_level') === $level)>{{ $level }}</option>
              @endforeach
            </select>
          </label>
          <label>Tipe kelas <span class="required">*</span>
            <select name="class_type">
              <option value="">-- Pilih tipe kelas --</option>
              <option value="umum" @selected(old('class_type') === 'umum')>Umum</option>
              <option value="vip" @selected(old('class_type') === 'vip')>VIP</option>
            </select>
          </label>
          <label id="alp-major-field" hidden>Jurusan <span class="required">*</span>
            <select name="major" id="alp-major">
              <option value="">-- Pilih jurusan --</option>
              <optgroup label="SMA" id="alp-major-sma">
                @foreach($smaMajors as $major)
                  <option value="{{ $major }}" @selected(old('major') === $major)>{{ $major }}</option>
                @endforeach
              </optgroup>
              <optgroup label="SMK" id="alp-major-smk">
                @foreach($smkMajors as $major)
                  <option value="{{ $major }}" @selected(old('major') === $major)>{{ $major }}</option>
                @endforeach
              </optgroup>
            </select>
          </label>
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

      <fieldset class="alp-form-section">
        <legend>6. Foto profil dan tanda tangan</legend>
        <div class="alp-form-grid">
          <div>
            <label for="alp-avatar">Foto profil</label>
            <input type="file" id="alp-avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp,image/bmp">
            <small class="muted">Foto dikompres ke WebP saat disimpan.</small>
            <div id="alp-avatar-cropper" class="alp-avatar-cropper" hidden>
              <img id="alp-avatar-preview" alt="Geser foto untuk mengatur bagian yang terlihat" draggable="false">
            </div>
            <small id="alp-avatar-crop-help" class="muted" hidden>Geser foto untuk memilih bagian yang terlihat.</small>
            <input type="hidden" name="avatar_crop_x" id="alp-avatar-crop-x" value="0.5">
            <input type="hidden" name="avatar_crop_y" id="alp-avatar-crop-y" value="0.5">
          </div>
          <div class="alp-span-2">
            <label>Tanda tangan <span class="required">*</span></label>
            <canvas id="alp-signature-canvas" width="600" height="180" aria-label="Area tanda tangan" style="width:100%;height:180px;border:1px solid #cbd5e1;border-radius:12px;background:#fff;touch-action:none;"></canvas>
            <input type="hidden" name="signature_data" id="alp-signature-data">
            <div class="alp-form-actions" style="margin-top:8px;">
              <button type="button" class="btn btn-light btn-sm" id="alp-signature-clear">Hapus tanda tangan</button>
            </div>
            <small class="muted">Tulis tanda tangan langsung pada kotak di atas menggunakan mouse atau layar sentuh.</small>
          </div>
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
.alp-form-section input[type="file"]{padding:10px}
.alp-avatar-cropper{position:relative;width:240px;height:240px;min-height:240px;margin-top:10px;overflow:hidden;border-radius:50%;background:#e2e8f0;cursor:grab;touch-action:none;user-select:none;line-height:0}
.alp-avatar-cropper:active{cursor:grabbing}
.alp-avatar-cropper img{position:absolute;left:0;top:0;max-width:none;width:auto;height:auto;pointer-events:none;will-change:transform}
@media(max-width:720px){.alp-form-grid{grid-template-columns:1fr}.alp-span-2{grid-column:auto}}
</style>

<script>
(function () {
  var typeSelect = document.getElementById('alp-account-type');
  var identifierLabel = document.getElementById('alp-identifier-label');
  var familyFields = document.querySelectorAll('.alp-family-field');
  var schoolLevel = document.getElementById('alp-school-level');
  var majorField = document.getElementById('alp-major-field');
  var majorSelect = document.getElementById('alp-major');
  var smaMajorGroup = document.getElementById('alp-major-sma');
  var smkMajorGroup = document.getElementById('alp-major-smk');
  var avatarInput = document.getElementById('alp-avatar');
  var avatarPreview = document.getElementById('alp-avatar-preview');
  var avatarCropper = document.getElementById('alp-avatar-cropper');
  var avatarCropHelp = document.getElementById('alp-avatar-crop-help');
  var avatarCropX = document.getElementById('alp-avatar-crop-x');
  var avatarCropY = document.getElementById('alp-avatar-crop-y');
  var avatarObjectUrl = null;
  var avatarImageWidth = 0;
  var avatarImageHeight = 0;
  var avatarScale = 1;
  var avatarOffsetX = 0;
  var avatarOffsetY = 0;
  var avatarDragStart = null;
  var avatarLoader = null;

  function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
  }

  function updateAvatarCrop() {
    var overflowX = Math.max(0, avatarImageWidth * avatarScale - avatarCropper.clientWidth);
    var overflowY = Math.max(0, avatarImageHeight * avatarScale - avatarCropper.clientHeight);
    avatarOffsetX = clamp(avatarOffsetX, -overflowX, 0);
    avatarOffsetY = clamp(avatarOffsetY, -overflowY, 0);
    avatarPreview.style.transform = 'translate(' + avatarOffsetX + 'px,' + avatarOffsetY + 'px)';
    avatarCropX.value = overflowX ? (-avatarOffsetX / overflowX).toFixed(4) : '0.5';
    avatarCropY.value = overflowY ? (-avatarOffsetY / overflowY).toFixed(4) : '0.5';
  }

  function positionAvatarCover() {
    avatarPreview.style.display = 'block';
    avatarScale = Math.max(
      avatarCropper.clientWidth / avatarImageWidth,
      avatarCropper.clientHeight / avatarImageHeight
    );
    avatarPreview.style.width = (avatarImageWidth * avatarScale) + 'px';
    avatarPreview.style.height = (avatarImageHeight * avatarScale) + 'px';
    avatarOffsetX = -(avatarPreview.offsetWidth - avatarCropper.clientWidth) / 2;
    avatarOffsetY = -(avatarPreview.offsetHeight - avatarCropper.clientHeight) / 2;
    updateAvatarCrop();
  }

  avatarCropper.addEventListener('pointerdown', function(event) {
    avatarDragStart = { x: event.clientX, y: event.clientY, offsetX: avatarOffsetX, offsetY: avatarOffsetY };
    avatarCropper.setPointerCapture(event.pointerId);
  });
  avatarCropper.addEventListener('pointermove', function(event) {
    if (!avatarDragStart) return;
    avatarOffsetX = avatarDragStart.offsetX + event.clientX - avatarDragStart.x;
    avatarOffsetY = avatarDragStart.offsetY + event.clientY - avatarDragStart.y;
    updateAvatarCrop();
  });
  function stopAvatarDrag(event) {
    avatarDragStart = null;
    if (event && avatarCropper.hasPointerCapture(event.pointerId)) {
      avatarCropper.releasePointerCapture(event.pointerId);
    }
  }
  avatarCropper.addEventListener('pointerup', stopAvatarDrag);
  avatarCropper.addEventListener('pointercancel', stopAvatarDrag);
  var signatureCanvas = document.getElementById('alp-signature-canvas');
  var signatureData = document.getElementById('alp-signature-data');
  var signatureClear = document.getElementById('alp-signature-clear');
  var signatureContext = signatureCanvas.getContext('2d');
  var drawing = false;
  var signatureHasStroke = false;
  var lastPoint = null;

  function syncMajor() {
    var showMajor = typeSelect.value === 'siswa'
      && ['SMA', 'SMK'].includes(schoolLevel.value);
    majorField.hidden = !showMajor;
    majorSelect.disabled = !showMajor;
    majorSelect.required = showMajor;
    smaMajorGroup.hidden = schoolLevel.value !== 'SMA';
    smkMajorGroup.hidden = schoolLevel.value !== 'SMK';
    if (showMajor) {
      var selectedGroup = schoolLevel.value === 'SMA' ? smaMajorGroup : smkMajorGroup;
      majorSelect.value = selectedGroup.querySelector('option')?.value || '';
    }
  }

  function pointFromEvent(event) {
    var rect = signatureCanvas.getBoundingClientRect();
    return {
      x: (event.clientX - rect.left) * (signatureCanvas.width / rect.width),
      y: (event.clientY - rect.top) * (signatureCanvas.height / rect.height)
    };
  }

  signatureContext.lineWidth = 3;
  signatureContext.lineCap = 'round';
  signatureContext.lineJoin = 'round';
  signatureContext.strokeStyle = '#0f172a';

  signatureCanvas.addEventListener('pointerdown', function(event) {
    drawing = true;
    signatureHasStroke = true;
    lastPoint = pointFromEvent(event);
    signatureCanvas.setPointerCapture(event.pointerId);
  });
  signatureCanvas.addEventListener('pointermove', function(event) {
    if (!drawing) return;
    var point = pointFromEvent(event);
    signatureContext.beginPath();
    signatureContext.moveTo(lastPoint.x, lastPoint.y);
    signatureContext.lineTo(point.x, point.y);
    signatureContext.stroke();
    lastPoint = point;
  });
  function stopDrawing(event) {
    if (!drawing) return;
    drawing = false;
    lastPoint = null;
    if (event && signatureCanvas.hasPointerCapture(event.pointerId)) {
      signatureCanvas.releasePointerCapture(event.pointerId);
    }
  }
  signatureCanvas.addEventListener('pointerup', stopDrawing);
  signatureCanvas.addEventListener('pointercancel', stopDrawing);
  signatureClear.addEventListener('click', function() {
    signatureContext.clearRect(0, 0, signatureCanvas.width, signatureCanvas.height);
    signatureData.value = '';
    signatureHasStroke = false;
  });
  avatarInput.addEventListener('change', function() {
    var file = avatarInput.files && avatarInput.files[0];
    if (!file) {
      avatarCropper.hidden = true;
      avatarCropHelp.hidden = true;
      return;
    }
    if (avatarObjectUrl) URL.revokeObjectURL(avatarObjectUrl);
    avatarObjectUrl = URL.createObjectURL(file);
    avatarLoader = new Image();
    avatarLoader.onload = function() {
      avatarImageWidth = avatarLoader.naturalWidth;
      avatarImageHeight = avatarLoader.naturalHeight;
      avatarCropper.hidden = false;
      avatarCropHelp.hidden = false;
      avatarPreview.src = avatarObjectUrl;
      requestAnimationFrame(positionAvatarCover);
    };
    avatarLoader.onerror = function() {
      avatarCropper.hidden = true;
      avatarCropHelp.hidden = true;
      alert('Foto tidak dapat dibaca. Silakan pilih gambar lain.');
    };
    avatarLoader.src = avatarObjectUrl;
  });

  document.getElementById('alp-registration-form').addEventListener('submit', function(event) {
    if (!signatureHasStroke) {
      event.preventDefault();
      alert('Silakan buat tanda tangan sebelum mengirim permohonan.');
      return;
    }
    signatureData.value = signatureCanvas.toDataURL('image/webp', 0.85);
  });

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
    syncMajor();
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
  schoolLevel.addEventListener('change', syncMajor);
  syncForm();
})();
</script>
@endsection
