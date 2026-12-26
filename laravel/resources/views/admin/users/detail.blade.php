@extends('layouts.app')
@section('title', 'Detail Pengguna')
@section('content')
@php
  $isStudent = $user->role === 'student';
  $isTeacher = $user->role === 'teacher';
  $isAdmin   = $user->role === 'admin';
  $isParent  = $user->role === 'parent';
  $isStaffLike = $isTeacher || $isAdmin;
@endphp
<div class="page-heading">
  <div>
    <div class="eyebrow">DETAIL PENGGUNA</div>
    <h1>{{ $user->full_name }}</h1>
    <p>Informasi {{ $isStudent ? 'siswa' : ($isTeacher ? 'guru/staf' : ($isAdmin ? 'administrator' : 'pengguna')) }} ditampilkan sesuai profilnya.</p>
  </div>
  <div class="form-actions">
    <a class="btn btn-light" href="/admin/users/{{ $user->id }}/edit">Edit</a>
    <a class="btn btn-ghost" href="/admin/users">Kembali</a>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Akun</h2></div></div>
  <div class="table-wrap"><table class="table"><tbody>
    <tr><th style="width:220px;">ID</th><td class="mono">{{ $user->id }}</td></tr>
    <tr><th>Nama</th><td>{{ $user->full_name }}</td></tr>
    <tr><th>{{ $isStudent ? 'NIS / Nomor Induk' : 'NIP / Identifier' }}</th><td class="mono">{{ $user->identifier }}</td></tr>
    <tr><th>Email</th><td>{{ $user->email ?? '-' }}</td></tr>
    <tr><th>Role Sistem</th><td><span class="pill">{{ $user->role }}</span></td></tr>
    @if($isStudent)
    <tr><th>Kelas</th><td>{{ $user->class_name ? (($user->level_code ?? '').' · '.$user->class_name.' ('.($user->year_name ?? '-').')') : '-' }}</td></tr>
    @endif
    <tr><th>Status</th><td><span class="status {{ $user->is_active ? 'status-on':'status-off' }}">{{ $user->is_active ? 'Aktif':'Nonaktif' }}</span></td></tr>
    <tr><th>Wajib Ganti Password</th><td>{{ $user->must_change_password ? 'Ya' : 'Tidak' }}</td></tr>
    <tr><th>Terakhir Login</th><td>{{ $user->last_login_at ?? '-' }}</td></tr>
    <tr><th>Dibuat</th><td>{{ $user->created_at ?? '-' }}</td></tr>
  </tbody></table></div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Data Pribadi</h2></div></div>
  @if($person)
  <div class="table-wrap"><table class="table"><tbody>
    <tr><th style="width:220px;">NIK</th><td>{{ $person->nik ?? '-' }}</td></tr>
    <tr><th>Jenis Kelamin</th><td>{{ $person->gender === 'L' ? 'Laki-laki' : ($person->gender === 'P' ? 'Perempuan' : '-') }}</td></tr>
    <tr><th>Tempat, Tanggal Lahir</th><td>{{ ($person->birth_place ?? '-') . ', ' . ($person->birth_date ?? '-') }}</td></tr>
    <tr><th>Agama</th><td>{{ $person->religion ?? '-' }}</td></tr>
    <tr><th>Kewarganegaraan</th><td>{{ $person->citizenship ?? '-' }}</td></tr>
    <tr><th>Suku</th><td>{{ $person->ethnicity ?? '-' }}</td></tr>
    <tr><th>No. HP</th><td>{{ $person->phone ?? '-' }}</td></tr>
    <tr><th>Alamat</th><td>{{ $person->address ?? '-' }}</td></tr>
    <tr><th>RT/RW</th><td>{{ ($person->rt ?? '-') . ' / ' . ($person->rw ?? '-') }}</td></tr>
    <tr><th>Kel/Desa</th><td>{{ $person->kelurahan ?? '-' }}</td></tr>
    <tr><th>Kecamatan</th><td>{{ $person->kecamatan ?? '-' }}</td></tr>
    <tr><th>Kab/Kota</th><td>{{ $person->kabupaten_kota ?? '-' }}</td></tr>
    <tr><th>Provinsi</th><td>{{ $person->provinsi ?? '-' }}</td></tr>
    <tr><th>Kode Pos</th><td>{{ $person->postal_code ?? '-' }}</td></tr>
    <tr><th>Catatan</th><td>{{ $person->notes ?? '-' }}</td></tr>
  </tbody></table></div>
  @else
    <div class="empty-state">Belum ada data profil pribadi.</div>
  @endif
</div>

@if($isStudent)
<div class="panel">
  <div class="panel-head"><div><h2>Profil Siswa</h2></div></div>
  @if($studentProfile)
  <div class="table-wrap"><table class="table"><tbody>
    <tr><th style="width:220px;">NISN</th><td>{{ $studentProfile->nisn ?? '-' }}</td></tr>
    <tr><th>Tahun Masuk</th><td>{{ $studentProfile->entry_year ?? '-' }}</td></tr>
    <tr><th>Status Siswa</th><td>{{ $studentProfile->status ?? '-' }}</td></tr>
    <tr><th>Asal Sekolah</th><td>{{ $studentProfile->origin_school ?? '-' }}</td></tr>
    <tr><th>Catatan</th><td>{{ $studentProfile->notes ?? '-' }}</td></tr>
  </tbody></table></div>
  @else
    <div class="empty-state">Belum ada data profil siswa.</div>
  @endif
</div>
@endif

@if($isStaffLike)
<div class="panel">
  <div class="panel-head"><div><h2>Profil Pegawai / Guru</h2></div></div>
  @if($staffProfile)
  <div class="table-wrap"><table class="table"><tbody>
    <tr><th style="width:220px;">NIP</th><td>{{ $staffProfile->nip ?? '-' }}</td></tr>
    <tr><th>NUPTK</th><td>{{ $staffProfile->nuptk ?? '-' }}</td></tr>
    <tr><th>Status Kepegawaian</th><td>{{ $staffProfile->staff_category ?? '-' }}</td></tr>
    <tr><th>Jenis Kontrak</th><td>{{ $staffProfile->contract_type ?? '-' }}</td></tr>
    <tr><th>TMT</th><td>{{ $staffProfile->tmt ?? '-' }}</td></tr>
    <tr><th>Mulai Kontrak</th><td>{{ $staffProfile->contract_start ?? '-' }}</td></tr>
    <tr><th>Akhir Kontrak</th><td>{{ $staffProfile->contract_end ?? '-' }}</td></tr>
    <tr><th>No. SK</th><td>{{ $staffProfile->sk_number ?? '-' }}</td></tr>
    <tr><th>Mata Pelajaran Utama</th><td>{{ $staffProfile->main_subject ?? '-' }}</td></tr>
    <tr><th>Catatan</th><td>{{ $staffProfile->notes ?? '-' }}</td></tr>
  </tbody></table></div>
  @else
    <div class="empty-state">Belum ada data profil pegawai/guru.</div>
  @endif
</div>
@endif

@if($isStudent || $isParent)
<div class="panel">
  <div class="panel-head"><div><h2>Keluarga / KK</h2></div></div>
  @if($families->count())
    <div class="table-wrap"><table class="table"><thead><tr><th>No KK</th><th>Hubungan</th><th>Alamat</th><th>Wilayah</th></tr></thead><tbody>
      @foreach($families as $f)
        <tr>
          <td class="mono">{{ $f->no_kk ?? '-' }}</td>
          <td>{{ $f->relation ?? '-' }}</td>
          <td>{{ $f->alamat ?? '-' }}</td>
          <td>{{ collect([$f->rt ? 'RT '.$f->rt : null, $f->rw ? 'RW '.$f->rw : null, $f->kelurahan, $f->kecamatan, $f->kabupaten_kota, $f->provinsi])->filter()->implode(', ') ?: '-' }}</td>
        </tr>
      @endforeach
    </tbody></table></div>
  @else
    <div class="empty-state">Belum ada data keluarga/KK.</div>
  @endif
</div>
@endif

<div class="panel">
  <div class="panel-head"><div><h2>Role / Profesi / Group{{ $isStudent ? ' / Peran Kelas' : '' }}</h2></div></div>
  <div class="grid-2">
    <div>
      <h3 style="margin-bottom:8px;">Role RBAC</h3>
      @forelse($roles as $r)<div class="pill" style="margin:2px 6px 6px 0;">{{ $r->name }} <span class="mono">({{ $r->code }})</span></div>@empty <p class="muted">-</p> @endforelse
    </div>
    <div>
      <h3 style="margin-bottom:8px;">Profesi</h3>
      @forelse($professions as $p)<div class="pill pill-blue" style="margin:2px 6px 6px 0;">{{ $p->name }} <span class="mono">({{ $p->code }})</span></div>@empty <p class="muted">-</p> @endforelse
    </div>
    <div>
      <h3 style="margin-bottom:8px;">Group</h3>
      @forelse($groups as $g)<div class="pill pill-green" style="margin:2px 6px 6px 0;">{{ $g->nama }} <span class="mono">({{ $g->code ?? '-' }})</span></div>@empty <p class="muted">-</p> @endforelse
    </div>
    @if($isStudent)
    <div>
      <h3 style="margin-bottom:8px;">Peran Kelas (Siswa)</h3>
      @forelse($classRoles as $cr)<div class="pill" style="margin:2px 6px 6px 0;">{{ $cr->role_type }} - {{ ($cr->level_code ?? '').' '.($cr->class_name ?? '') }} ({{ $cr->status }})</div>@empty <p class="muted">-</p> @endforelse
    </div>
    @endif
  </div>
</div>

@if($isStudent)
<div class="panel">
  <div class="panel-head"><div><h2>Registry / Daftar Induk</h2></div></div>
  @if($registry)
    <div class="table-wrap"><table class="table"><tbody>
      @foreach((array)$registry as $k => $v)
        <tr><th style="width:220px;">{{ $k }}</th><td>{{ is_null($v) || $v==='' ? '-' : $v }}</td></tr>
      @endforeach
    </tbody></table></div>
  @else
    <div class="empty-state">Tidak ada data registry siswa.</div>
  @endif
</div>
@endif
@endsection
