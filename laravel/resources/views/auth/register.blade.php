@extends('layouts.app')
@section('title', 'Daftar Akun Baru')
@section('content')
<section class="auth-wrap">
  <div class="auth-card auth-card-wide">
    <div class="auth-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </div>
    <div class="eyebrow">DAFTAR AKUN BARU</h1>
    <h1>Pilih tipe akun</h1>
    <p class="muted">Pilih jenis akun yang akan dibuat dan lengkapi data sesuai dengan role.</p>

    @if(session('role_selected'))
      @switch(session('role_selected'))
        @case('siswa')
          <p class="muted">Akun Siswa: Menggunakan NIS/NISN dan kelas sekolah</p>
        @case('guru')
          <p class="muted">Akun Guru: Menggunakan NIP dan optional kelas/walim</p>
        @case('ortu')
          <p class="muted">Akun Orang Tua: Menggunakan nomor telepon untuk login</p>
      @endswitch
    @endif

    <form method="post" action="/register" class="form-grid">
      @csrf

      <!-- Role Selection -->
      <div class="form-group">
        <label>Jenis Akun <span class="required">*</span></label>
        <select name="role" id="roleSelect" class="input-control" onchange="updateFormForRole()">
          <option value="">-- Pilih jenis akun --</option>
          <option value="siswa">Siswa</option>
          <option value="guru">Guru</option>
          <option value="ortu">Orang Tua</option>
        </select>
        <span class="text-danger" role="alert"></span>
      </div>

      <!-- Dynamic fields based on role -->
      <div id="siswaFields" @if(Request::get('role') != 'siswa') style="display:none"@endif>
        <input type="hidden" name="role" id="hiddenRole" value="siswa">
        <label>Nomor Induk Siswa (NIS/NISN) <span class="required">*</span></label>
        <input class="input-control" type="text" name="identifier" required placeholder="Contoh: SISWA123 atau NISN" autocomplete="username">
        
        <label>Nama Lengkap <span class="required">*</span></label>
        <input class="input-control" type="text" name="full_name" required placeholder="Nama lengkap siswa">
        
        <label>Kelas <span class="required">*</span></label>
        <select class="input-control" name="class_id" required>
          <option value="">Pilih kelas</option>
          @foreach ($classes as $c)
            <option value="{{ $c->id }}" @selected(old('class_id') == $c->id)>{{ $c->level_code }} &middot; {{ $c->name }} &middot; {{ $c->year_name }}</option>
          @endforeach
        </select>
      </div>

      <div id="guruFields" @if(Request::get('role') != 'guru') style="display:none"@endif>
        <input type="hidden" name="role" id="hiddenRole" value="guru">
        <label>NIP <span class="required">*</span></label>
        <input class="input-control" type="text" name="nip" required placeholder="Contoh: 198501012005" autocomplete="username">
        
        <label>Nama Lengkap <span class="required">*</span></label>
        <input class="input-control" type="text" name="full_name" required placeholder="Nama lengkap guru">
        
        <label>No Telepon (Opsional)</label>
        <input class="input-control" type="tel" name="phone" placeholder="Contoh: 081234567890">
      </div>

      <div id="ortuFields" @if(Request::get('role') != 'ortu') style="display:none"@endif>
        <input type="hidden" name="role" id="hiddenRole" value="ortu">
        <label>Nama Lengkap <span class="required">*</span></label>
        <input class="input-control" type="text" name="full_name" required placeholder="Nama lengkap orang tua">
        
        <label>No Telepon <span class="required">*</span></label>
        <input class="input-control" type="tel" name="phone" required placeholder="Contoh: 081234567890">
      </div>

      <!-- Common fields for all roles -->
      <div class="form-group">
        <label>Email <span class="required">*</span></label>
        <input class="input-control" type="email" name="email" required placeholder="email@sekolah.local" autocomplete="email">
      </div>

      <div class="form-group">
        <label>Password <span class="required">*</span></label>
        <input class="input-control" type="password" name="password" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter">
      </div>

      <div class="form-group">
        <label>Ulangi Password <span class="required">*</span></label>
        <input class="input-control" type="password" name="password_confirm" minlength="6" required autocomplete="new-password" placeholder="Ketik ulang password">
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Daftar Akun</button>
        <a class="btn btn-light" href="/login">Kembali ke Login</a>
      </div>
    </form>
  </div>
</section>
@endsection

@section('scripts')
<script>
function updateFormForRole() {
  const roleSelect = document.getElementById('roleSelect');
  const hiddenRole = document.getElementById('hiddenRole');
  const siswaFields = document.getElementById('siswaFields');
  const guruFields = document.getElementById('guruFields');
  const ortuFields = document.getElementById('ortuFields');
  
  // Hide all role-specific fields
  siswaFields.style.display = 'none';
  guruFields.style.display = 'none';
  ortuFields.style.display = 'none';
  
  const selectedRole = roleSelect.value;
  hiddenRole.value = selectedRole;
  
  // Show appropriate fields
  if (selectedRole === 'siswa') {
    siswaFields.style.display = 'block';
  } else if (selectedRole === 'guru') {
    guruFields.style.display = 'block';
  } else if (selectedRole === 'ortu') {
    ortuFields.style.display = 'block';
  }
}
</script>
@endsection