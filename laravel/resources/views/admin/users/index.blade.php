@extends('layouts.app')
@section('title', 'Manajemen Pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRASI AKUN</div><h1>Manajemen Pengguna</h1><p>Admin membuat akun admin dan guru. Akun siswa dibuat melalui aktivasi daftar induk.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Tambah Pengguna</h2><p>Buat akun lengkap (data pribadi, keluarga/KK, profesi, dan hak akses) lewat popup.</p></div>
  <button type="button" class="btn btn-primary" id="btn-open-create-user">+ Tambah Pengguna</button>
</div></div>

<div id="create-user-modal" class="scu-backdrop" hidden>
  <div class="scu-dialog" role="dialog" aria-modal="true" aria-labelledby="scu-title">
    <div class="scu-head"><h2 id="scu-title">Tambah Pengguna</h2><button type="button" class="btn btn-ghost btn-xs" id="btn-close-create-user">Tutup</button></div>
    @if ($errors->any())
      <div class="scu-errors"><b>Periksa isian:</b><ul>@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif
    <form method="post" action="/admin/users" id="scu-form" class="scu-form">@csrf
      <fieldset><legend>Bagian A & B &middot; Identitas akun</legend>
        <div class="form-grid">
          <label>Nama lengkap*<input name="full_name" value="{{ old('full_name') }}" required maxlength="150"></label>
          <label>Profesi*<select name="profession_id" id="scu-profession" required>
            <option value="">-- Pilih profesi --</option>
            @foreach ($professions as $pr)
              <option value="{{ $pr->id }}" data-kind="{{ $pr->form_kind ?? 'pegawai' }}" @selected((string) old('profession_id') === (string) $pr->id)>{{ $pr->name }} ({{ ucfirst($pr->form_kind ?? 'pegawai') }})</option>
            @endforeach
          </select></label>
          <label>Nomor induk (otomatis dari profesi)<input name="identifier" id="scu-identifier" value="{{ old('identifier') }}" maxlength="40" placeholder="Otomatis bila dikosongkan"></label>
          <label>Email (opsional)<input type="email" name="email" value="{{ old('email') }}" maxlength="190"></label>
          <label>Password* (min 10)<input type="password" name="password" minlength="10" maxlength="100" required autocomplete="new-password"></label>
        </div>
      </fieldset>

      <fieldset><legend>Bagian C &middot; Data pribadi</legend>
        <div class="form-grid">
          <label>NIK<input name="nik" value="{{ old('nik') }}" maxlength="30"></label>
          <label>Jenis kelamin*<select name="gender"><option value="">-- Pilih --</option><option value="L" @selected(old('gender') === 'L')>Laki-laki</option><option value="P" @selected(old('gender') === 'P')>Perempuan</option></select></label>
          <label>Tempat lahir<input name="birth_place" value="{{ old('birth_place') }}" maxlength="100"></label>
          <label>Tanggal lahir<input type="date" name="birth_date" value="{{ old('birth_date') }}"></label>
          <label>Agama*<select name="religion"><option value="">-- Pilih --</option>@foreach (['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu'] as $rel)<option value="{{ $rel }}" @selected(old('religion') === $rel)>{{ $rel }}</option>@endforeach</select></label>
          <label>Kewarganegaraan*<select name="citizenship"><option value="WNI" @selected(old('citizenship','WNI') === 'WNI')>WNI</option><option value="WNA" @selected(old('citizenship') === 'WNA')>WNA</option></select></label>
          <label>Suku<input name="ethnicity" value="{{ old('ethnicity') }}" maxlength="50"></label>
          <label>No. HP<input name="phone" value="{{ old('phone') }}" maxlength="30"></label>
        </div>
        <div class="form-grid">
          <label>Alamat*<input name="address" value="{{ old('address') }}" maxlength="255" required></label>
          <label>RT<input name="rt" value="{{ old('rt') }}" maxlength="10"></label>
          <label>RW<input name="rw" value="{{ old('rw') }}" maxlength="10"></label>
          <label>Kelurahan/Desa<input name="kelurahan" value="{{ old('kelurahan') }}" maxlength="100"></label>
          <label>Kecamatan<input name="kecamatan" value="{{ old('kecamatan') }}" maxlength="100"></label>
          <label>Kab/Kota<input name="kabupaten_kota" value="{{ old('kabupaten_kota') }}" maxlength="100"></label>
          <label>Provinsi<input name="provinsi" value="{{ old('provinsi') }}" maxlength="100"></label>
          <label>Kode pos<input name="postal_code" value="{{ old('postal_code') }}" maxlength="10"></label>
        </div>
      </fieldset>

      <fieldset><legend>Bagian C2 &middot; Status akun</legend>
        <label class="check-label"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Aktif</label>
      </fieldset>

      <fieldset><legend>Bagian D &middot; Kartu Keluarga (KK)</legend>
        <div class="form-grid">
          <label>No. KK <span class="scu-kk-required" id="scu-kk-required" hidden>(wajib untuk Siswa &amp; Orang Tua)</span><input name="no_kk" id="scu-no-kk" value="{{ old('no_kk') }}" maxlength="20" placeholder="16 digit angka"></label>
          <div class="form-actions align-end"><button type="button" class="btn btn-light" id="btn-lookup-kk">Cari KK</button></div>
        </div>
        <div id="scu-kk-result" class="scu-kk-result" hidden></div>
        <div id="scu-kk-new" class="form-grid" hidden>
          <label>Kepala keluarga<input name="kk_kepala" value="{{ old('kk_kepala') }}" maxlength="150"></label>
          <label>Alamat KK<input name="kk_alamat" value="{{ old('kk_alamat') }}" maxlength="255"></label>
        </div>
      </fieldset>

      <fieldset><legend>Bagian E &middot; Data khusus profesi</legend>
        <div id="scu-extra-pegawai" class="form-grid scu-extra" hidden>
          <label>Kategori pegawai*<select name="staff_category"><option value="">-- Pilih --</option><option value="pns" @selected(old('staff_category') === 'pns')>PNS</option><option value="pppk" @selected(old('staff_category') === 'pppk')>PPPK</option><option value="non_asn" @selected(old('staff_category') === 'non_asn')>Non-ASN</option></select></label>
          <label>Jenis kontrak<select name="contract_type"><option value="">-- Pilih --</option><option value="pppk_penuh" @selected(old('contract_type') === 'pppk_penuh')>PPPK Penuh</option><option value="pppk_paruh" @selected(old('contract_type') === 'pppk_paruh')>PPPK Paruh</option><option value="honorer" @selected(old('contract_type') === 'honorer')>Honorer</option><option value="gtt" @selected(old('contract_type') === 'gtt')>GTT</option><option value="gty" @selected(old('contract_type') === 'gty')>GTY</option><option value="kontrak_sekolah" @selected(old('contract_type') === 'kontrak_sekolah')>Kontrak Sekolah</option><option value="magang" @selected(old('contract_type') === 'magang')>Magang</option><option value="relawan" @selected(old('contract_type') === 'relawan')>Relawan</option><option value="lainnya" @selected(old('contract_type') === 'lainnya')>Lainnya</option></select></label>
          <label>NIP<input name="nip" value="{{ old('nip') }}" maxlength="30"></label>
          <label>NUPTK<input name="nuptk" value="{{ old('nuptk') }}" maxlength="30"></label>
          <label>TMT<input type="date" name="tmt" value="{{ old('tmt') }}"></label>
          <label>Kontrak mulai<input type="date" name="contract_start" value="{{ old('contract_start') }}"></label>
          <label>Kontrak berakhir<input type="date" name="contract_end" value="{{ old('contract_end') }}"></label>
          <label>No. SK<input name="sk_number" value="{{ old('sk_number') }}" maxlength="100"></label>
          <label>Mata pelajaran utama<input name="main_subject" value="{{ old('main_subject') }}" maxlength="100"></label>
        </div>
        <div id="scu-extra-siswa" class="form-grid scu-extra" hidden>
          <label>NISN<input name="nisn" value="{{ old('nisn') }}" maxlength="30"></label>
          <label>Kelas*<select name="class_id"><option value="">-- Pilih kelas --</option>@foreach ($classes as $cl)<option value="{{ $cl->id }}" @selected((string) old('class_id') === (string) $cl->id)>{{ $cl->level_code }} - {{ $cl->name }} ({{ $cl->year_name }})</option>@endforeach</select></label>
          <label>Tahun masuk<input type="number" name="entry_year" value="{{ old('entry_year') }}" min="2000" max="2100"></label>
          <label>Asal sekolah<input name="origin_school" value="{{ old('origin_school') }}" maxlength="150"></label>
        </div>
        <div id="scu-extra-orang_tua" class="form-grid scu-extra" hidden>
          <label>Hubungan*<select name="guardian_relation"><option value="ayah" @selected(old('guardian_relation') === 'ayah')>Ayah</option><option value="ibu" @selected(old('guardian_relation') === 'ibu')>Ibu</option><option value="wali" @selected(old('guardian_relation') === 'wali')>Wali</option></select></label>
          <label>Pekerjaan<input name="guardian_occupation" value="{{ old('guardian_occupation') }}" maxlength="100"></label>
          <label>Siswa tertaut<input name="guardian_student_id" type="number" min="1" value="{{ old('guardian_student_id') }}" placeholder="ID user siswa (opsional)"></label>
        </div>
      </fieldset>

      <fieldset><legend>Bagian F &middot; Hak akses (dari profesi)</legend>
        <p class="muted small">Role default diambil dari profesi terpilih. Centang role tambahan bila diperlukan (hanya Super Admin yang dapat memberi role super_admin).</p>
        <div class="scu-roles">
          @foreach ($roleCodes as $code)
            <label class="check-label"><input type="checkbox" name="role_codes[]" value="{{ $code }}" @checked(in_array($code, old('role_codes', []), true))> {{ $code }}</label>
          @endforeach
        </div>
      </fieldset>
      <div class="form-actions scu-foot"><button type="submit" class="btn btn-primary">Simpan Pengguna</button><button type="button" class="btn btn-ghost" id="btn-cancel-create-user">Batal</button></div>
    </form>
  </div>
</div>

@if ($errors->any())
<script>document.addEventListener('DOMContentLoaded', function(){ document.getElementById('create-user-modal').hidden = false; });</script>
@endif
<script>
(function () {
  var modal = document.getElementById('create-user-modal');
  var prof = document.getElementById('scu-profession');
  var form = document.getElementById('scu-form');
  function open() { modal.hidden = false; sync(); }
  function close() { modal.hidden = true; }
  function sync() {
    var selected = prof.options[prof.selectedIndex];
    var kind = selected ? selected.dataset.kind : '';
    ['pegawai','siswa','orang_tua'].forEach(function (k) {
      var el = document.getElementById('scu-extra-' + k);
      if (el) el.hidden = (kind !== k);
    });
    document.getElementById('scu-kk-required').hidden = !(kind === 'siswa' || kind === 'orang_tua');
  }
  document.getElementById('btn-open-create-user').addEventListener('click', open);
  document.getElementById('btn-close-create-user').addEventListener('click', close);
  document.getElementById('btn-cancel-create-user').addEventListener('click', close);
  prof.addEventListener('change', sync);
  document.getElementById('btn-lookup-kk').addEventListener('click', function () {
    var kk = document.getElementById('scu-no-kk').value.trim();
    var box = document.getElementById('scu-kk-result');
    var newBox = document.getElementById('scu-kk-new');
    if (!kk) { box.hidden = true; newBox.hidden = true; return; }
    fetch('/admin/families/lookup?no_kk=' + encodeURIComponent(kk), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.found) {
          box.hidden = false; newBox.hidden = true;
          box.textContent = '';
          var titleEl = document.createElement('b');
          titleEl.textContent = 'KK ditemukan';
          box.appendChild(titleEl);
          box.appendChild(document.createTextNode(' \u00b7 ' + ((d.family && d.family.alamat) ? d.family.alamat : '-')));
          box.appendChild(document.createElement('br'));
          var membersText = (Array.isArray(d.members) && d.members.length > 0)
            ? d.members.map(function (m) { return (m.full_name || '-') + ' (' + (m.relation || '-') + ')'; }).join(', ')
            : 'belum ada';
          box.appendChild(document.createTextNode('Anggota: ' + membersText));
          var btnWrap = document.createElement('div');
          btnWrap.style.marginTop = '8px';
          var koreksiBtn = document.createElement('button');
          koreksiBtn.type = 'button';
          koreksiBtn.className = 'btn btn-ghost btn-xs';
          koreksiBtn.id = 'btn-koreksi-kk';
          koreksiBtn.textContent = 'Koreksi data KK';
          btnWrap.appendChild(koreksiBtn);
          box.appendChild(btnWrap);
          koreksiBtn.addEventListener('click', function () {
            var f = new FormData();
            f.append('no_kk', d.family.no_kk);
            f.append('alamat', document.querySelector('[name="address"]').value || '');
            f.append('rt', document.querySelector('[name="rt"]').value || '');
            f.append('rw', document.querySelector('[name="rw"]').value || '');
            f.append('kelurahan', document.querySelector('[name="kelurahan"]').value || '');
            f.append('kecamatan', document.querySelector('[name="kecamatan"]').value || '');
            f.append('kabupaten_kota', document.querySelector('[name="kabupaten_kota"]').value || '');
            f.append('provinsi', document.querySelector('[name="provinsi"]').value || '');
            f.append('postal_code', document.querySelector('[name="postal_code"]').value || '');
            fetch('/admin/families/' + encodeURIComponent(d.family.id), { method: 'POST', body: f, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value } })
              .then(function (r) { return r.json(); })
              .then(function (res) { alert(res.ok ? 'Data KK dikoreksi.' : (res.message || 'Gagal mengoreksi KK.')); });
          });
        } else {
          box.hidden = true; newBox.hidden = false;
          box.textContent = '';
        }
      })
      .catch(function () {
        box.textContent = '';
        var errSpan = document.createElement('span');
        errSpan.className = 'muted small';
        errSpan.textContent = 'Gagal memeriksa KK.';
        box.appendChild(errSpan);
        box.hidden = false;
      });
  });
  form.addEventListener('submit', function (e) {
    if (form.dataset.validated === '1') return;
    e.preventDefault();
    var kind = (prof.options[prof.selectedIndex] || {}).dataset.kind || '';
    var kk = document.getElementById('scu-no-kk').value.trim();
    if ((kind === 'siswa' || kind === 'orang_tua') && !/^[0-9]{16}$/.test(kk)) {
      alert('No. KK wajib 16 digit angka untuk Siswa dan Orang Tua.');
      return;
    }
    var cat = form.querySelector('[name="staff_category"]').value;
    var con = form.querySelector('[name="contract_type"]').value;
    if (kind === 'pegawai' && cat) {
      if (cat === 'pns' && con) { alert('PNS tidak boleh mengisi jenis kontrak.'); return; }
      if (cat === 'pppk' && !['pppk_penuh','pppk_paruh'].includes(con)) { alert('PPPK wajib memilih PPPK Penuh atau PPPK Paruh.'); return; }
      if (cat === 'non_asn' && !['honorer','gtt','gty','kontrak_sekolah','magang','relawan','lainnya'].includes(con)) { alert('Non-ASN wajib memilih jenis kontrak.'); return; }
    }
    form.dataset.validated = '1';
    form.submit();
  });
})();
</script>
<style>
.scu-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;display:flex;align-items:flex-start;justify-content:center;padding:24px;overflow:auto}
.scu-backdrop[hidden]{display:none}
.scu-dialog{background:#fff;color:#1f2937;border-radius:12px;max-width:960px;width:100%;max-height:92vh;overflow:auto;box-shadow:0 12px 40px rgba(0,0,0,.3);padding:20px}
.scu-head{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e5e7eb;padding-bottom:10px;margin-bottom:12px}
.scu-head h2{margin:0}
.scu-form fieldset{border:1px solid #e5e7eb;border-radius:8px;padding:12px 14px;margin-bottom:12px}
.scu-form legend{font-weight:700;padding:0 6px}
.scu-form .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px}
.scu-form label{display:flex;flex-direction:column;gap:4px;font-size:13px}
.scu-form input,.scu-form select{padding:7px 9px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px}
.scu-form .check-label{flex-direction:row;align-items:center;gap:6px}
.scu-roles{display:flex;flex-wrap:wrap;gap:10px}
.scu-foot{display:flex;gap:8px;justify-content:flex-end}
.scu-errors{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:8px;padding:10px;margin-bottom:12px;font-size:13px}
.scu-errors ul{margin:6px 0 0 18px;padding:0}
.scu-kk-result{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:10px;margin-top:8px;font-size:13px}
.scu-kk-required{color:#b91c1c}
</style>
<div class="panel">
  <div class="panel-head"><div><h2>Daftar pengguna</h2><p>{{ number_format($users->total(), 0, ',', '.') }} akun terdaftar{{ ($q !== '' || $role !== 'all' || $status !== 'all') ? ' sesuai filter' : '' }} &middot; menampilkan {{ $users->firstItem() ?? 0 }}&ndash;{{ $users->lastItem() ?? 0 }}.</p></div></div>
  <form method="get" action="/admin/users" class="toolbar-form filter-bar">
    <label class="grow">Cari nama / nomor induk / email<input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Contoh: GURU001 atau nama guru"></label>
    <label>Role<select name="role"><option value="all" @selected($role === 'all')>Semua role</option><option value="admin" @selected($role === 'admin')>Administrator</option><option value="teacher" @selected($role === 'teacher')>Guru</option><option value="student" @selected($role === 'student')>Siswa</option></select></label>
    <label>Status<select name="status"><option value="all" @selected($status === 'all')>Semua status</option><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option></select></label>
    <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Cari</button><a class="btn btn-ghost btn-sm" href="/admin/users">Reset</a><a class="btn btn-light btn-sm" href="/admin/users/export?{{ http_build_query(request()->only(['q', 'role', 'status'])) }}">Ekspor CSV</a></div>
  </form>
  <div class="table-wrap"><table><thead><tr><th>Nomor induk</th><th>Nama</th><th>Email</th><th>Role</th><th>Kelas</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
  @forelse ($users as $u)
    <tr>
      <td class="mono">{{ $u->identifier }}</td><td><b>{{ $u->full_name }}</b></td><td>{{ $u->email ?? '-' }}</td><td><span class="pill">{{ $u->role }}</span></td><td>{{ $u->class_name ?? '-' }}</td>
      <td><span class="status {{ $u->is_active ? 'status-on' : 'status-off' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
      <td><div class="inline-actions">
        @php($protectedTarget = in_array((int) $u->id, $superAdminIds, true))
        @php($isSelf = (int) $u->id === (int) auth()->id())
        @if ($canImpersonate && ! session('impersonator_id') && ! $isSelf && $u->is_active && ! $protectedTarget)
          <form method="post" action="/impersonate/{{ $u->id }}">@csrf<button class="btn btn-ghost btn-xs">Masuk sebagai</button></form>
        @endif
        @if ($canImpersonate || ! $protectedTarget)
          @can('users.update')<a class="btn btn-light btn-xs" href="/admin/users/{{ $u->id }}/edit">Edit</a>@endcan
          @if ($isSelf)
            <span class="muted small">Akun sendiri</span>
            <a class="btn btn-ghost btn-xs" href="/account/change-password">Ubah Password</a>
          @else
            @can('report_cards.view')
              @if ($u->role === 'student')<a class="btn btn-ghost btn-xs" href="/admin/users/{{ $u->id }}/report" target="_blank" rel="noopener">Rapor</a>@endif
            @endcan
            @can('users.update')<form method="post" action="/admin/users/{{ $u->id }}/toggle">@csrf<button class="btn btn-light btn-xs">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endcan
            @can('users.reset_password')
            <details><summary class="btn btn-ghost btn-xs">Reset password</summary>
              <form method="post" action="/admin/users/{{ $u->id }}/reset-password" class="inline-actions" onsubmit="return confirm('Simpan password sementara baru untuk pengguna ini?')">@csrf
                <input type="password" name="password" minlength="10" maxlength="100" placeholder="Password sementara baru" required autocomplete="new-password">
                <input type="password" name="password_confirm" minlength="10" maxlength="100" placeholder="Ulangi password" required autocomplete="new-password">
                <button class="btn btn-ghost btn-xs" type="submit">Simpan</button>
              </form>
            </details>
            @endcan
          @endif
        @endif
      </div></td>
    </tr>
  @empty
    <tr><td colspan="7" class="empty-cell">Tidak ada pengguna yang cocok dengan pencarian/filter.</td></tr>
  @endforelse
  </tbody></table></div>
  @include('partials.pagination', ['paginator' => $users, 'label' => 'akun'])
</div>
@endsection
