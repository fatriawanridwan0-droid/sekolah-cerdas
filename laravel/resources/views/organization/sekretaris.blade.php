@extends('layouts.app')

@section('title', 'Sekretaris - Kelas {{ $classId }}')
@section('content')

<div class="page-heading">
  <div>
    <div class="eyebrow">ORGANISASI &amp; TATA KELAS</div>
    <h1>Sekretaris Kelas {{ $classId }}</h1>
    <p>Manajemen sekretaris kelas dan pemegang jabatan</p>
  </div>
</div>

@if(!$positionData)
<div class="panel">
  <div class="panel-head"><div><h2>Tidak ada data</h2><p>Belum ada posisi Sekretaris yang terdefinisi atau aktif untuk kelas ini.</p></div></div>
</div>
@else
<div class="panel">
  <div class="panel-head"><div><h2>Sekretaris Kelas {{ $classId }}</h2></div></div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Posisi</th>
          <th>Kode</th>
          <th>Pemegang</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>{{ $positionData['name'] }} <span class="mono">{{ $positionData['code'] }}</span></td>
          <td><span class="mono">{{ $positionData['code'] }}</span></td>
          <td>
            @if(!empty($positionData['holders']) && is_array($positionData['holders']))
              @foreach($positionData['holders'] as $studentId => $names)
                <div style="margin-bottom: 4px;">
                  <span class="pill pill-small pill-blue">{{ implode(', ', $names) }}</span>
                  @if($canManage)
                    <form method="post" action="/admin/organization/sekretaris/{{ $classId }}/revoke" class="form-inline" style="display:inline;">@csrf
                      <input type="hidden" name="student_user_id" value="{{ $studentId }}">
                      <input type="text" name="reason" placeholder="Alasan (opsional)" maxlength="255">
                      <button class="btn btn-ghost btn-xs" type="submit">Batal</button>
                    </form>
                  @endif
                </div>
              @endforeach
            @else
              <span class="muted">Belum terdaftar</span>
            @endif
          </td>
          <td>
            @if($canManage)
              <form method="post" action="/admin/organization/sekretaris/{{ $classId }}/assign" class="form-inline">@csrf
                <select name="student_user_id" class="input-control">
                  <option value="">-- Pilih Siswa --</option>
                  @foreach($users as $u)
                    <option value="{{ $u->id }}">{{ $u->full_name }}</option>
                  @endforeach
                </select>
                <input type="text" name="reason" placeholder="Alasan (opsional)" maxlength="255">
                <button class="btn btn-primary btn-xs" type="submit">Tetapkan</button>
              </form>
            @endif
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
@endif

@endsection
