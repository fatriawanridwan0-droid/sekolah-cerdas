@extends('layouts.app')
@section('title', 'Jadwal Piket Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PORTAL SISWA</div><h1>Jadwal Piket Kelas</h1><p>Jadwal piket mingguan kelas Anda.</p></div></div>

<style>
  .duty-student { font-weight: 700; }
  tr.duty-row-mine { background: #FEF9C3; }
  .duty-mine-note { font-size: 11.5px; color: #92400E; }
  .modal-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); display: flex; align-items: center; justify-content: center; z-index: 9999; }
  .modal { background: #fff; border-radius: 14px; padding: 24px 28px; max-width: 440px; text-align: center; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25); }
  .modal h3 { margin: 0 0 8px; }
  .modal p { margin: 0 0 16px; color: #334155; }
</style>

@if(!$class)
  <section class="panel"><p>Kelas Anda belum tersedia.</p></section>
@else
  @if(!$activeSchedule)
    <div class="modal-overlay">
      <div class="modal">
        <h3>Jadwal Piket Belum Ada</h3>
        <p>{{ $noScheduleMessage }}</p>
        <button class="btn btn-primary" type="button" onclick="this.closest('.modal-overlay').remove()">Baik</button>
      </div>
    </div>
  @else
    <section class="panel">
      <div class="panel-head">
        <div><h2>Jadwal aktif {{ $class->name }}</h2><p>Diterbitkan {{ $activeSchedule['schedule']->created_at }}.</p></div>
        <div class="table-actions">
          <button class="btn btn-light btn-sm" type="button" onclick="window.print()">Cetak</button>
          <a class="btn btn-light btn-sm" href="/student/duty-schedule/pdf">PDF</a>
          <a class="btn btn-light btn-sm" href="/student/duty-schedule/export">Excel</a>
        </div>
      </div>
      <div class="table-wrap"><table class="table">
        <caption>Jadwal piket mingguan kelas {{ $class->name }}</caption>
        <thead><tr><th scope="col">Hari</th><th scope="col">Siswa piket</th><th scope="col" style="width:90px;">Jumlah</th></tr></thead>
        <tbody>
        @foreach($weekdays as $day => $dayName)
          @php
            $dayStudents = $activeSchedule['days']->get($day, collect());
            $isMine = $dayStudents->contains(fn ($s) => (int) $s->id === (int) ($meId ?? 0));
          @endphp
          <tr class="{{ $isMine ? 'duty-row-mine' : '' }}">
            <th scope="row">{{ $dayName }}{{ $isMine ? ' ★' : '' }}</th>
            <td>
              @forelse($dayStudents as $student)
                <span class="pill pill-blue duty-student">{{ $student->full_name }} <span class="mono" style="opacity:.75;">{{ $student->identifier }}</span></span>
              @empty
                <span class="muted">-</span>
              @endforelse
            </td>
            <td class="mono">{{ $dayStudents->count() }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
      <p class="small muted duty-mine-note">★ = hari Anda memiliki jadwal piket.</p>
      </div>
    </section>
  @endif
@endif
@endsection
