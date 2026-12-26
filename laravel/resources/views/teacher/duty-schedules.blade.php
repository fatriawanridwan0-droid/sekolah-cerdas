@extends('layouts.app')
@section('title', 'Jadwal Piket Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ORGANISASI KELAS</div><h1>Jadwal Piket</h1><p>Buat jadwal mingguan atau tinjau usulan sekretaris kelas.</p></div></div>

@if($classes->isEmpty())
  <section class="panel"><p>Anda belum memiliki kelas wali atau undangan kolaborator yang diterima.</p></section>
@else
  <section class="panel" aria-labelledby="duty-class-heading">
    <h2 id="duty-class-heading">Pilih kelas</h2>
    <form method="get" action="/teacher/duty-schedules" class="toolbar-form">
      <label class="grow">Kelas
        <select name="class_id" required>
          @foreach($classes as $schoolClass)
            <option value="{{ $schoolClass->id }}" @selected((int) $schoolClass->id === (int) $classId)>{{ $schoolClass->name }}</option>
          @endforeach
        </select>
      </label>
      <button class="btn btn-primary" type="submit">Tampilkan</button>
    </form>
  </section>

  @if($activeSchedule)
    <section class="panel">
      <div class="panel-head"><div><h2>Jadwal aktif: {{ $class->name }}</h2><p>Diterbitkan {{ $activeSchedule['schedule']->created_at }}.</p></div></div>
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
  @endif

  <section class="panel" aria-labelledby="create-duty-heading">
    <div class="panel-head"><div><h2 id="create-duty-heading">Buat atau ganti jadwal</h2><p>Jadwal yang dibuat guru langsung diterbitkan dan menggantikan jadwal aktif.</p></div></div>
    <form method="post" action="/teacher/duty-schedules" class="form-grid">@csrf
      <input type="hidden" name="class_id" value="{{ $classId }}">
      @foreach($weekdays as $day => $dayName)
        <fieldset>
          <legend>{{ $dayName }}</legend>
          <label for="teacher-duty-day-{{ $day }}">Siswa piket</label>
          <select id="teacher-duty-day-{{ $day }}" name="assignments[{{ $day }}][]" multiple size="5" required>
            @foreach($students as $student)
              <option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->identifier }})</option>
            @endforeach
          </select>
        </fieldset>
      @endforeach
      <div class="form-actions"><button class="btn btn-primary" type="submit">Terbitkan jadwal</button></div>
    </form>
  </section>

  <section class="panel">
    <div class="panel-head"><div><h2>Usulan sekretaris</h2><p>{{ $pendingSchedules->count() }} usulan menunggu.</p></div></div>
    @forelse($pendingSchedules as $pending)
      <div class="panel">
        <h3>Usulan #{{ $pending['schedule']->id }}</h3>
        <div class="table-wrap"><table class="table">
          <caption>Rincian usulan jadwal #{{ $pending['schedule']->id }}</caption>
          <thead><tr><th scope="col">Hari</th><th scope="col">Siswa piket</th></tr></thead>
          <tbody>
          @foreach($weekdays as $day => $dayName)
            <tr><th scope="row">{{ $dayName }}</th><td>{{ $pending['days']->get($day, collect())->map(fn ($student) => $student->full_name . ' (' . $student->identifier . ')')->implode(', ') ?: '-' }}</td></tr>
          @endforeach
          </tbody>
        </table></div>
        <div class="inline-actions">
          <form method="post" action="/teacher/duty-schedules/{{ $pending['schedule']->id }}/approve">@csrf
            <button class="btn btn-primary" type="submit">Setujui dan terbitkan</button>
          </form>
          <form method="post" action="/teacher/duty-schedules/{{ $pending['schedule']->id }}/reject">@csrf
            <button class="btn btn-ghost" type="submit">Tolak</button>
          </form>
        </div>
      </div>
    @empty
      <p>Tidak ada usulan yang menunggu persetujuan.</p>
    @endforelse
  </section>
@endif
@endsection
