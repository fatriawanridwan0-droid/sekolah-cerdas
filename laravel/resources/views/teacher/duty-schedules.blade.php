@extends('layouts.app')
@section('title', 'Jadwal Piket Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ORGANISASI KELAS</div><h1>Jadwal Piket</h1><p>Buat jadwal mingguan atau tinjau usulan sekretaris kelas. Gunakan filter hari dan pencarian nama untuk menampilkan siswa tertentu.</p></div></div>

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

  {{-- ============ FILTER HARI + PENCARIAN NAMA ============ --}}
  <section class="panel" aria-labelledby="duty-filter-heading" id="duty-filter-panel">
    <div class="panel-head"><div><h2 id="duty-filter-heading">Filter jadwal</h2><p>Tampilkan hanya hari tertentu dan/atau nama siswa tertentu (boleh lebih dari satu, pisahkan dengan spasi).</p></div></div>
    <form class="toolbar-form" onsubmit="return false;">
      <label>Hari
        <select id="duty-day-filter">
          <option value="">Semua hari</option>
          @foreach($weekdays as $day => $dayName)
            <option value="{{ $day }}">{{ $dayName }}</option>
          @endforeach
        </select>
      </label>
      <label class="grow">Cari nama siswa
        <input type="search" id="duty-name-filter" placeholder="Contoh: Dina Rafi — boleh lebih dari satu nama" autocomplete="off">
      </label>
      <button class="btn btn-light" type="button" id="duty-filter-reset">Reset</button>
    </form>
    <p class="small muted" id="duty-filter-status" aria-live="polite"></p>
  </section>

  @if($activeSchedule)
    <section class="panel">
      <div class="panel-head"><div><h2>Jadwal aktif: {{ $class->name }}</h2><p>Diterbitkan {{ $activeSchedule['schedule']->created_at }}.</p></div></div>
      <div class="table-wrap"><table class="table duty-table" id="duty-active-table">
        <caption class="small muted" style="caption-side:bottom;text-align:left;padding-top:10px;">Jadwal piket mingguan kelas {{ $class->name }}</caption>
        <thead><tr><th scope="col" style="width:130px;">Hari</th><th scope="col">Siswa piket</th><th scope="col" style="width:90px;">Jumlah</th></tr></thead>
        <tbody>
        @foreach($weekdays as $day => $dayName)
          @php $dayStudents = $activeSchedule['days']->get($day, collect()); @endphp
          <tr data-duty-day="{{ $day }}">
            <th scope="row" class="duty-day-cell">{{ $dayName }}</th>
            <td class="duty-students-cell">
              @forelse($dayStudents as $student)
                <span class="pill pill-blue duty-student" data-name="{{ mb_strtolower($student->full_name) }} {{ mb_strtolower($student->identifier) }}">{{ $student->full_name }} <span class="mono" style="opacity:.75;">{{ $student->identifier }}</span></span>
              @empty
                <span class="muted duty-empty">-</span>
              @endforelse
            </td>
            <td class="duty-count-cell mono">{{ $dayStudents->count() }}</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    </section>
  @endif

  <section class="panel" aria-labelledby="create-duty-heading">
    <div class="panel-head">
      <div>
        <h2 id="create-duty-heading">Buat atau ganti jadwal</h2>
        <p>Seluruh siswa tampil dalam satu tabel. Centang siswa pada kolom hari yang diinginkan — centang kotak di header untuk memilih seluruh kolom.</p>
      </div>
      <span class="pill pill-blue" id="duty-matrix-count">0 siswa dipilih</span>
    </div>

    <form method="post" action="/teacher/duty-schedules" id="duty-matrix-form">@csrf
      <input type="hidden" name="class_id" value="{{ $classId }}">

      {{-- ============ AUTO RANDOM JADWAL PIKET ============ --}}
      <div class="duty-random-bar" id="duty-random-bar">
        <div class="duty-random-title">
          <b>Auto random jadwal piket</b>
          <span class="small muted">Siswa acak &amp; terbagi rata ke Senin–Jumat, lalu bisa disesuaikan manual.</span>
        </div>
        <label class="duty-random-field">Siswa per hari
          <input type="number" id="duty-random-perday" min="1" max="60" value="1">
        </label>
        <label class="check-label duty-random-check">
          <input type="checkbox" id="duty-random-once" checked>
          Setiap siswa hanya 1x seminggu
        </label>
        <button class="btn btn-primary btn-sm" type="button" id="duty-random-btn">🎲 Acak otomatis</button>
        <span class="small muted" id="duty-random-info"></span>
      </div>

      <div class="table-wrap">
        <table class="table duty-matrix">
          <thead>
            <tr>
              <th scope="col" class="duty-matrix-num">No</th>
              <th scope="col" class="duty-matrix-nis">NIS</th>
              <th scope="col" class="duty-matrix-name">Nama Siswa</th>
              @foreach($weekdays as $day => $dayName)
                <th scope="col" class="duty-matrix-day" data-day-head="{{ $day }}">
                  <label class="duty-col-toggle" title="Centang semua siswa untuk {{ $dayName }}">
                    <input type="checkbox" class="duty-col-check" data-day="{{ $day }}">
                    <span>{{ $dayName }}</span>
                  </label>
                </th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @forelse($students as $i => $student)
              <tr>
                <td class="duty-matrix-num">{{ $i + 1 }}</td>
                <td class="mono duty-matrix-nis">{{ $student->identifier }}</td>
                <td class="duty-matrix-name">{{ $student->full_name }}</td>
                @foreach($weekdays as $day => $dayName)
                  <td class="duty-matrix-cell">
                    <input type="checkbox" class="duty-cell-check" data-day="{{ $day }}"
                           name="assignments[{{ $day }}][]" value="{{ $student->id }}"
                           @checked(in_array((int) $student->id, array_map('intval', old("assignments.$day", [])), true))>
                  </td>
                @endforeach
              </tr>
            @empty
              <tr><td colspan="{{ 3 + count($weekdays) }}" class="empty-cell">Belum ada siswa aktif di kelas ini.</td></tr>
            @endforelse
          </tbody>
          <tfoot>
            <tr>
              <td colspan="3"><b>Jumlah tercentang</b></td>
              @foreach($weekdays as $day => $dayName)
                <td class="duty-matrix-cell duty-total" data-day-total="{{ $day }}">0</td>
              @endforeach
            </tr>
          </tfoot>
        </table>
      </div>

      <p class="small muted" id="duty-matrix-hint" aria-live="polite">Setiap hari kerja (Senin–Jumat) wajib memiliki minimal satu siswa.</p>

      <div class="form-actions">
        <button class="btn btn-light" type="button" id="duty-matrix-clear">Kosongkan semua</button>
        <button class="btn btn-primary" type="submit">Terbitkan jadwal</button>
      </div>
    </form>
  </section>

  <section class="panel">
    <div class="panel-head"><div><h2>Usulan sekretaris</h2><p>{{ $pendingSchedules->count() }} usulan menunggu. Filter hari & pencarian nama di atas juga berlaku untuk tabel ini.</p></div></div>
    @forelse($pendingSchedules as $pending)
      <div class="panel">
        <h3>Usulan #{{ $pending['schedule']->id }}</h3>
        <div class="table-wrap"><table class="table duty-table duty-pending-table">
          <caption class="small muted" style="caption-side:bottom;text-align:left;padding-top:10px;">Rincian usulan jadwal #{{ $pending['schedule']->id }}</caption>
          <thead><tr><th scope="col" style="width:130px;">Hari</th><th scope="col">Siswa piket</th><th scope="col" style="width:90px;">Jumlah</th></tr></thead>
          <tbody>
          @foreach($weekdays as $day => $dayName)
            @php $dayStudents = $pending['days']->get($day, collect()); @endphp
            <tr data-duty-day="{{ $day }}">
              <th scope="row" class="duty-day-cell">{{ $dayName }}</th>
              <td class="duty-students-cell">
                @forelse($dayStudents as $student)
                  <span class="pill pill-blue duty-student" data-name="{{ mb_strtolower($student->full_name) }} {{ mb_strtolower($student->identifier) }}">{{ $student->full_name }} <span class="mono" style="opacity:.75;">{{ $student->identifier }}</span></span>
                @empty
                  <span class="muted duty-empty">-</span>
                @endforelse
              </td>
              <td class="duty-count-cell mono">{{ $dayStudents->count() }}</td>
            </tr>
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

  <style>
    .duty-day-cell { white-space: nowrap; font-weight: 800; color: var(--text-main); background: #F8FAFC; }
    .duty-students-cell { min-width: 260px; }
    .duty-students-cell .pill { margin: 3px 6px 3px 0; }
    .duty-count-cell { text-align: center; }
    .duty-student.is-hidden, tr.is-hidden { display: none; }
    .duty-student mark { background: #FEF08A; color: inherit; padding: 0 2px; border-radius: 3px; }

    /* Tabel matriks "Buat atau ganti jadwal" */
    .duty-matrix { min-width: 720px; }
    .duty-matrix th, .duty-matrix td { text-align: center; vertical-align: middle; }
    .duty-matrix .duty-matrix-num { width: 48px; color: var(--text-muted); }
    .duty-matrix .duty-matrix-nis { width: 110px; text-align: left; }
    .duty-matrix .duty-matrix-name { text-align: left; font-weight: 600; min-width: 190px; }
    .duty-matrix .duty-matrix-day { width: 84px; padding: 10px 6px; }
    .duty-matrix .duty-matrix-cell { width: 84px; padding: 8px 6px; }
    .duty-matrix tbody tr:nth-child(even) { background: #FAFCFF; }
    .duty-matrix tfoot td { background: #F8FAFC; font-weight: 700; border-top: 2px solid var(--border-soft); text-align: center; }
    .duty-matrix tfoot td:nth-child(-n+3) { text-align: left; }
    .duty-col-toggle { display: flex; flex-direction: column; align-items: center; gap: 4px; cursor: pointer; margin: 0; font-size: 12px; }
    .duty-col-toggle input, .duty-cell-check { width: 17px; height: 17px; accent-color: var(--primary); cursor: pointer; margin: 0; }
    .duty-cell-check { transform: scale(1.15); }
    .duty-matrix-day.is-empty { background: #FEF2F2; }
    .duty-matrix-hint-error { color: #B91C1C; font-weight: 700; }

    /* Bar auto random */
    .duty-random-bar {
      display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px;
      background: #F8FAFC; border: 1px solid var(--border-soft); border-radius: 14px;
      padding: 14px 16px; margin-bottom: 14px;
    }
    .duty-random-title { display: flex; flex-direction: column; gap: 2px; min-width: 230px; flex: 1 1 240px; }
    .duty-random-field { display: flex; flex-direction: column; gap: 5px; font-size: 12.5px; font-weight: 700; color: var(--text-muted); min-width: 130px; }
    .duty-random-field input {
      width: 96px; padding: 8px 10px; border: 1px solid var(--border-soft); border-radius: 9px;
      font-size: 14px; background: #fff; color: var(--text-main);
    }
    .duty-random-field input:disabled { background: #F1F5F9; color: #94A3B8; cursor: not-allowed; }
    .duty-random-check { display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer; margin: 0; padding-bottom: 8px; min-height: 20px; }
    .duty-random-check input { width: 16px; height: 16px; accent-color: var(--primary); }
    #duty-random-info { flex: 1 1 100%; margin: 0; }
    @media (max-width: 760px) {
      .duty-matrix { min-width: 640px; }
      .duty-matrix .duty-matrix-nis { width: 90px; }
      .duty-matrix-day, .duty-matrix-cell { width: 66px !important; }
    }
  </style>

  @push('scripts')
  <script>
  (function () {
    var dayFilter = document.getElementById('duty-day-filter');
    var nameFilter = document.getElementById('duty-name-filter');
    var resetBtn = document.getElementById('duty-filter-reset');
    var statusEl = document.getElementById('duty-filter-status');
    if (!dayFilter || !nameFilter) return;

    // Pencarian mendukung banyak nama dipisah spasi/koma: "Dina Rafi" -> butuh SEMUA kata cocok
    // pada siswa yang sama, ATAU tampilkan siswa yang cocok dengan salah satu kata.
    function tokens(value) {
      return value.toLowerCase().split(/[\s,]+/).map(function (t) { return t.trim(); }).filter(Boolean);
    }

    function applyFilter() {
      var day = dayFilter.value;
      var toks = tokens(nameFilter.value);
      var tables = document.querySelectorAll('.duty-table');
      var shownRows = 0, shownStudents = 0, hiddenStudents = 0;

      tables.forEach(function (table) {
        var rows = table.querySelectorAll('tbody tr[data-duty-day]');
        rows.forEach(function (row) {
          var dayOk = !day || row.getAttribute('data-duty-day') === day;
          var students = row.querySelectorAll('.duty-student');
          var rowHasMatch = false;

          students.forEach(function (chip) {
            var haystack = chip.getAttribute('data-name') || '';
            var nameOk = toks.length === 0 || toks.some(function (t) { return haystack.indexOf(t) !== -1; });
            var visible = dayOk && nameOk;
            chip.classList.toggle('is-hidden', !visible);
            if (visible) { rowHasMatch = true; shownStudents++; } else if (toks.length || day) { hiddenStudents++; }
          });

          // Baris tampil jika: hari cocok DAN (tanpa pencarian ATAU minimal 1 siswa cocok)
          var showRow = dayOk && (toks.length === 0 || rowHasMatch);
          // Sembunyikan baris tanpa siswa saat pencarian aktif
          if (toks.length > 0 && students.length === 0) showRow = false;
          row.classList.toggle('is-hidden', !showRow);
          if (showRow) shownRows++;
        });
      });

      if (!day && toks.length === 0) {
        statusEl.textContent = 'Menampilkan seluruh jadwal.';
      } else {
        var parts = [];
        if (day) parts.push('hari ' + dayFilter.options[dayFilter.selectedIndex].text);
        if (toks.length) parts.push('nama mengandung "' + nameFilter.value.trim() + '"');
        statusEl.textContent = 'Filter aktif (' + parts.join(' · ') + '): ' + shownRows + ' baris hari, ' + shownStudents + ' nama siswa tampil.';
      }
    }

    dayFilter.addEventListener('change', applyFilter);
    nameFilter.addEventListener('input', applyFilter);
    resetBtn.addEventListener('click', function () {
      dayFilter.value = '';
      nameFilter.value = '';
      applyFilter();
    });
    applyFilter();
  })();
  </script>

  <script>
  (function () {
    var form = document.getElementById('duty-matrix-form');
    if (!form) return;
    var cells = Array.prototype.slice.call(form.querySelectorAll('.duty-cell-check'));
    if (!cells.length) return;
    var colChecks = Array.prototype.slice.call(form.querySelectorAll('.duty-col-check'));
    var totals = Array.prototype.slice.call(form.querySelectorAll('[data-day-total]'));
    var countPill = document.getElementById('duty-matrix-count');
    var hint = document.getElementById('duty-matrix-hint');
    var clearBtn = document.getElementById('duty-matrix-clear');

    function days() {
      return colChecks.map(function (c) { return c.getAttribute('data-day'); });
    }

    function recount() {
      var grand = 0;
      days().forEach(function (day) {
        var checked = cells.filter(function (c) { return c.getAttribute('data-day') === day && c.checked; }).length;
        grand += checked;
        var total = totals.find(function (t) { return t.getAttribute('data-day-total') === day; });
        if (total) total.textContent = checked;
        var head = colChecks.find(function (c) { return c.getAttribute('data-day') === day; });
        if (head) {
          var all = cells.filter(function (c) { return c.getAttribute('data-day') === day; });
          head.checked = checked > 0 && checked === all.length;
          head.indeterminate = checked > 0 && checked < all.length;
          var th = head.closest('th');
          if (th) th.classList.toggle('is-empty', checked === 0);
        }
      });
      if (countPill) countPill.textContent = grand + ' centang dipilih';
      return grand;
    }

    colChecks.forEach(function (head) {
      head.addEventListener('change', function () {
        var day = head.getAttribute('data-day');
        cells.forEach(function (c) { if (c.getAttribute('data-day') === day) c.checked = head.checked; });
        recount();
      });
    });

    cells.forEach(function (c) { c.addEventListener('change', recount); });

    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        cells.forEach(function (c) { c.checked = false; });
        recount();
        hint.textContent = 'Semua centang dikosongkan. Centang minimal satu siswa untuk setiap hari kerja.';
        hint.classList.remove('duty-matrix-hint-error');
      });
    }

    form.addEventListener('submit', function (event) {
      var missing = [];
      days().forEach(function (day) {
        var checked = cells.filter(function (c) { return c.getAttribute('data-day') === day && c.checked; }).length;
        if (checked === 0) {
          missing.push(day);
          var th = document.querySelector('[data-day-head="' + day + '"]');
          if (th) {
            th.style.outline = '2px solid #EF4444';
            setTimeout(function () { th.style.outline = ''; }, 4000);
          }
        }
      });
      if (missing.length) {
        event.preventDefault();
        var names = missing.map(function (day) {
          var head = colChecks.find(function (c) { return c.getAttribute('data-day') === day; });
          return head ? head.nextElementSibling.textContent : day;
        });
        hint.innerHTML = '<b>Belum ada siswa dipilih untuk:</b> ' + names.join(', ') + '. Centang minimal satu siswa pada hari tersebut.';
        hint.classList.add('duty-matrix-hint-error');
        hint.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
      }
      hint.classList.remove('duty-matrix-hint-error');
      hint.textContent = 'Menyimpan jadwal…';
      return true;
    });

    // ---------- AUTO RANDOM JADWAL PIKET ----------
    var rndPerDay = document.getElementById('duty-random-perday');
    var rndOnce = document.getElementById('duty-random-once');
    var rndBtn = document.getElementById('duty-random-btn');
    var rndInfo = document.getElementById('duty-random-info');

    function studentIds() {
      var seen = {}, out = [];
      cells.forEach(function (c) {
        if (!seen[c.value]) { seen[c.value] = true; out.push(c.value); }
      });
      return out;
    }

    function shuffle(arr) {
      var a = arr.slice();
      for (var i = a.length - 1; i > 0; i--) {
        var j = Math.floor(Math.random() * (i + 1));
        var tmp = a[i]; a[i] = a[j]; a[j] = tmp;
      }
      return a;
    }

    function dayLabel(day) {
      var head = colChecks.find(function (c) { return c.getAttribute('data-day') === day; });
      return head && head.nextElementSibling ? head.nextElementSibling.textContent : day;
    }

    function setCell(studentId, day, checked) {
      for (var i = 0; i < cells.length; i++) {
        if (cells[i].value === studentId && cells[i].getAttribute('data-day') === day) {
          cells[i].checked = checked;
          return;
        }
      }
    }

    function defaultPerDay() {
      var n = studentIds().length;
      return Math.max(1, Math.ceil(n / days().length));
    }

    function syncRandomMode() {
      if (!rndPerDay || !rndOnce) return;
      if (rndOnce.checked) {
        rndPerDay.disabled = true;
        rndPerDay.value = defaultPerDay();
        rndPerDay.title = 'Mode "1x seminggu" membagi siswa rata otomatis.';
      } else {
        rndPerDay.disabled = false;
        rndPerDay.title = 'Jumlah siswa yang dipilih acak untuk setiap hari.';
      }
    }

    function randomize() {
      var ids = studentIds();
      var dayList = days();
      if (!ids.length) {
        if (rndInfo) rndInfo.textContent = 'Tidak ada siswa untuk diacak.';
        return;
      }
      cells.forEach(function (c) { c.checked = false; });

      if (rndOnce.checked) {
        // Semua siswa dibagi rata & acak ke Senin-Jumat (1x seminggu)
        var order = shuffle(ids);
        order.forEach(function (id, idx) { setCell(id, dayList[idx % dayList.length], true); });
        var perDay = Math.ceil(order.length / dayList.length);
        var counts = dayList.map(function (d) {
          var n = cells.filter(function (c) { return c.getAttribute('data-day') === d && c.checked; }).length;
          return dayLabel(d) + ' ' + n;
        });
        if (rndInfo) rndInfo.textContent = 'Diacak rata: ' + order.length + ' siswa (' + counts.join(' · ') + ').';
      } else {
        var wanted = parseInt(rndPerDay.value, 10) || defaultPerDay();
        wanted = Math.min(wanted, ids.length);
        if (rndPerDay) rndPerDay.value = wanted;
        dayList.forEach(function (day) {
          shuffle(ids).slice(0, wanted).forEach(function (id) { setCell(id, day, true); });
        });
        if (rndInfo) rndInfo.textContent = 'Diacak: ' + wanted + ' siswa per hari untuk ' + dayList.length + ' hari (boleh sama antar hari).';
      }
      recount();
      hint.classList.remove('duty-matrix-hint-error');
      hint.textContent = 'Hasil acak siap. Silakan sesuaikan manual, lalu tekan Terbitkan jadwal.';
    }

    if (rndBtn) rndBtn.addEventListener('click', randomize);
    if (rndOnce) rndOnce.addEventListener('change', syncRandomMode);
    if (rndPerDay) rndPerDay.addEventListener('input', function () { if (!rndOnce.checked) { /* dipakai saat acak */ } });
    syncRandomMode();

    recount();
  })();
  </script>
  @endpush
@endif
@endsection
