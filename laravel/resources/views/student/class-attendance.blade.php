@extends('layouts.app')
@section('title', 'Absensi Kelas (Ketua Kelas)')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">KETUA KELAS</div>
    <h1>Absensi Kelas</h1>
    <p>Isi absensi untuk diajukan ke wali kelas/guru. Status akan <b>pending</b> sampai disetujui (belum masuk laporan).</p>
  </div>
</div>

<div class="panel">
  <form method="get" action="/student/class-attendance" class="toolbar-form">
    <label>Mata pelajaran
      <select name="subject_id" class="input-control">
        @foreach($subjects as $s)
          <option value="{{ $s->id }}" @selected((int)$subjectId === (int)$s->id)>{{ $s->name }}</option>
        @endforeach
      </select>
    </label>
    <label>Tanggal<input type="date" name="date" class="input-control" value="{{ $date }}"></label>
    <div class="form-actions"><button class="btn btn-light" type="submit">Tampilkan</button></div>
  </form>
  @if($session)
    <p class="small muted" style="margin-top:10px;">Status pengajuan saat ini: <span class="pill {{ $session->confirmation_status === 'confirmed' ? 'pill-green' : ($session->confirmation_status === 'rejected' ? '' : 'pill-blue') }}">{{ $session->confirmation_status }}</span></p>
  @endif
</div>

<div class="panel">
  <form method="post" action="/student/class-attendance" class="form-stack">@csrf
    <input type="hidden" name="subject_id" value="{{ $subjectId }}">
    <input type="hidden" name="attendance_date" value="{{ $date }}">
    <div class="toolbar-form">
      <label>Jam mulai<input type="time" name="starts_at" class="input-control" value="{{ $session->starts_at ?? '' }}"></label>
      <label class="grow">Catatan kelas<input name="notes" class="input-control" value="{{ $session->notes ?? '' }}" placeholder="Opsional"></label>
    </div>
    <div class="table-wrap"><table class="attendance-table"><thead><tr><th>No</th><th>Nomor Induk</th><th>Nama Siswa</th><th>Status</th><th>Jam</th><th>Catatan</th></tr></thead><tbody>
      @forelse($students as $i => $s)
        @php($rec = $existing->get($s->id))
        @php($status = $rec->status ?? 'present')
        @php($timeVal = $rec && $rec->checked_in_at ? substr($rec->checked_in_at, 11, 5) : (($status==='present'||$status==='late') ? now()->format('H:i') : ''))
        <tr>
          <td>{{ $i+1 }}</td>
          <td class="mono">{{ $s->identifier }}</td>
          <td><b>{{ $s->full_name }}</b></td>
          <td>
            <select name="status[id_{{ $s->id }}]" class="input-control">
              @foreach(['present'=>'Hadir','late'=>'Terlambat','sick'=>'Sakit','permission'=>'Izin','absent'=>'Tidak Hadir'] as $val=>$label)
                <option value="{{ $val }}" @selected($status===$val)>{{ $label }}</option>
              @endforeach
            </select>
          </td>
          <td><input type="time" name="checked_in_at[id_{{ $s->id }}]" class="input-control" value="{{ $timeVal }}"></td>
          <td><input name="note[id_{{ $s->id }}]" class="input-control" value="{{ $rec->note ?? '' }}" placeholder="Catatan"></td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty-cell">Tidak ada siswa.</td></tr>
      @endforelse
    </tbody></table></div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit" {{ count($students) ? '' : 'disabled' }}>Kirim ke Guru (Pending ACC)</button>
      <span class="muted small">Data belum masuk laporan sampai guru/wali kelas menyetujui.</span>
    </div>
  </form>
</div>
@endsection
