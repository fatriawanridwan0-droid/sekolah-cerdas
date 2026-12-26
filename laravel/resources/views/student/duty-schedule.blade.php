@extends('layouts.app')
@section('title', 'Jadwal Piket Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PORTAL SISWA</div><h1>Jadwal Piket Kelas</h1><p>Jadwal piket mingguan kelas Anda.</p></div></div>

@if(!$class)
  <section class="panel"><p>Kelas Anda belum tersedia.</p></section>
@else
  @if($activeSchedule)
    <section class="panel">
      <div class="panel-head"><div><h2>Jadwal aktif {{ $class->name }}</h2><p>Diterbitkan {{ $activeSchedule['schedule']->created_at }}.</p></div></div>
      <div class="table-wrap"><table class="table">
        <caption>Jadwal piket mingguan kelas {{ $class->name }}</caption>
        <thead><tr><th scope="col">Hari</th><th scope="col">Siswa piket</th></tr></thead>
        <tbody>
        @foreach($weekdays as $day => $dayName)
          <tr><th scope="row">{{ $dayName }}</th><td>{{ $activeSchedule['days']->get($day, collect())->map(fn ($student) => $student->full_name . ' (' . $student->identifier . ')')->implode(', ') ?: '-' }}</td></tr>
        @endforeach
        </tbody>
      </table></div>
    </section>
  @else
    <section class="panel"><p>Belum ada jadwal piket yang diterbitkan untuk kelas ini.</p></section>
  @endif

  @if($isSecretary)
    @if($pendingSchedule)
      <section class="panel"><p>Usulan jadwal #{{ $pendingSchedule->id }} sedang menunggu persetujuan wali kelas.</p></section>
    @else
      <section class="panel" aria-labelledby="propose-duty-heading">
        <div class="panel-head"><div><h2 id="propose-duty-heading">Ajukan jadwal piket</h2><p>Usulan baru baru berlaku setelah disetujui wali kelas atau kolaborator.</p></div></div>
        <form method="post" action="/student/duty-schedule" class="form-grid">@csrf
          @foreach($weekdays as $day => $dayName)
            <fieldset>
              <legend>{{ $dayName }}</legend>
              <label for="student-duty-day-{{ $day }}">Siswa piket</label>
              <select id="student-duty-day-{{ $day }}" name="assignments[{{ $day }}][]" multiple size="5" required>
                @foreach($students as $student)
                  <option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->identifier }})</option>
                @endforeach
              </select>
            </fieldset>
          @endforeach
          <div class="form-actions"><button class="btn btn-primary" type="submit">Kirim untuk persetujuan</button></div>
        </form>
      </section>
    @endif
  @endif
@endif
@endsection
