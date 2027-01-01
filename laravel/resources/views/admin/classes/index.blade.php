@extends('layouts.app')
@section('title', 'Kelas dan Jenjang')
@section('content')
<div class="page-heading"><div><div class="eyebrow">STRUKTUR AKADEMIK</div><h1>Kelas dan Jenjang</h1><p>Satu sistem mendukung jenjang PAUD, TK, SD, SMP, SMA, dan SMK dengan kelas per tahun ajaran.</p></div></div>

<div class="panel"><div class="panel-head"><div><h2>Tambah kelas</h2><p>Pilih jenjang (opsional), satu atau beberapa tahun ajaran, satu atau beberapa kelas, dan wali kelas bergelar profesi Guru.</p></div></div>
<form method="post" action="/admin/classes" class="form-grid" id="create-class-form">@csrf
  <label>Jenjang (opsional — kosongkan untuk semua)
    <select name="level_id" id="class-level-select">
      <option value="">Semua jenjang</option>
      @foreach ($levels as $l)<option value="{{ $l->id }}">{{ $l->code }} · {{ $l->name }}</option>@endforeach
    </select>
  </label>
  <label>Tahun ajaran (bisa pilih beberapa)
    <select name="academic_year_ids[]" multiple size="5" required>
      @foreach ($years as $y)<option value="{{ $y->id }}">{{ $y->name }}{{ $y->is_active ? ' (Aktif)' : '' }}</option>@endforeach
    </select>
    <small class="small muted">Tahan Ctrl / Cmd untuk memilih beberapa tahun ajaran.</small>
  </label>
  <label style="grid-column:1 / -1;">Kelas / rombel (bisa pilih beberapa, mengikuti jenjang)
    <select name="class_options[]" id="class-options" multiple size="8" required>
      @foreach ($classTemplates as $ct)
        <option value="{{ $ct->grade_number }}|{{ $ct->section }}" data-level-id="{{ $ct->level_id }}">
          {{ $ct->level_code }} · {{ $ct->name }} (tingkat {{ $ct->grade_number }}, rombel {{ $ct->section }})
        </option>
      @endforeach
    </select>
    <small class="small muted">Jika jenjang dipilih, hanya kelas pada jenjang itu yang tampil. Kosongkan jenjang untuk menampilkan semua kelas.</small>
  </label>
  <label style="grid-column:1 / -1;">Wali kelas — cari nama (minimal 3 huruf, hanya profesi Guru)
    <input type="search" id="teacher-search" placeholder="Ketik minimal 3 huruf, mis. Dewi" autocomplete="off">
    <div id="teacher-results" class="user-menu-access-list" style="margin-top:8px;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));">
      <p class="small muted">Ketik minimal 3 huruf untuk mencari guru.</p>
    </div>
    <div id="teacher-selected" class="small muted" style="margin-top:6px;">Belum ada wali kelas dipilih.</div>
  </label>
  <div class="form-actions align-end"><button class="btn btn-primary">Simpan Kelas</button></div>
</form></div>

<div class="panel">
  <div class="panel-head">
    <div><h2>Daftar kelas</h2><p>{{ $showAll ? 'Menampilkan semua kelas' : 'Menampilkan 10 kelas per halaman' }} · {{ is_iterable($classes) ? count($classes) : $classes->total() }} kelas terdaftar.</p></div>
    <div class="table-actions">
      @if($showAll)
        <a class="btn btn-light btn-sm" href="/admin/classes">Tampilkan 10 / Halaman</a>
      @else
        <a class="btn btn-light btn-sm" href="/admin/classes?all=1">Tampilkan Semua</a>
      @endif
      <a class="btn btn-primary btn-sm" href="/admin/classes/print" target="_blank" rel="noopener">Cetak PDF</a>
      <a class="btn btn-light btn-sm" href="/admin/classes/export">Unduh Excel</a>
    </div>
  </div>
  <div class="table-wrap"><table><thead><tr><th>Jenjang</th><th>Kelas</th><th>Tahun ajaran</th><th>Wali kelas</th><th>Aksi</th></tr></thead><tbody>
  @forelse ($classes as $c)
    <tr><td><span class="pill pill-blue">{{ $c->level_code }}</span></td><td><b>{{ $c->name }}</b></td><td>{{ $c->year_name }}</td><td>{{ $c->homeroom_teachers ?? '-' }}</td>
    <td><div class="inline-actions"><a class="btn btn-light btn-xs" href="/admin/classes/{{ $c->id }}/edit">Edit</a>
    <form method="post" action="/admin/classes/{{ $c->id }}/delete" onsubmit="return confirm('Hapus kelas ini? Hanya berhasil jika tidak punya data terkait.')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form></div></td></tr>
  @empty
    <tr><td colspan="5" class="empty-cell">Belum ada kelas.</td></tr>
  @endforelse
  </tbody></table></div>
  @if(! $showAll) @include('partials.pagination', ['paginator' => $classes, 'label' => 'kelas']) @endif
</div>

@push('scripts')
<script>
(function () {
  // Filter kelas mengikuti jenjang
  var levelSel = document.getElementById('class-level-select');
  var optSel = document.getElementById('class-options');
  function syncOptions() {
    var lv = levelSel.value;
    Array.prototype.slice.call(optSel.options).forEach(function (o) {
      o.hidden = !!lv && o.getAttribute('data-level-id') !== lv;
      if (o.hidden) o.selected = false;
    });
  }
  levelSel.addEventListener('change', syncOptions);
  syncOptions();

  // Pencarian wali kelas min 3 huruf (hanya guru), multi-select tersimpan
  var search = document.getElementById('teacher-search');
  var results = document.getElementById('teacher-results');
  var selectedBox = document.getElementById('teacher-selected');
  var form = document.getElementById('create-class-form');
  var chosen = new Map();
  var timer = null;

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    });
  }
  function syncChosen() {
    Array.prototype.slice.call(form.querySelectorAll('input[name="homeroom_teacher_ids[]"]')).forEach(function (i) { i.remove(); });
    chosen.forEach(function (_, id) {
      var h = document.createElement('input');
      h.type = 'hidden'; h.name = 'homeroom_teacher_ids[]'; h.value = id;
      form.appendChild(h);
    });
    selectedBox.textContent = chosen.size ? chosen.size + ' wali kelas dipilih: ' + Array.from(chosen.values()).join(', ') : 'Belum ada wali kelas dipilih.';
  }
  function render(items) {
    if (!items || !items.length) {
      results.innerHTML = '<p class="small muted">Tidak ada guru yang cocok.</p>';
      return;
    }
    results.innerHTML = items.map(function (t) {
      return '<label class="user-menu-access-item"><input type="checkbox" class="teacher-check" value="' + esc(t.id) + '"'
        + (chosen.has(String(t.id)) ? ' checked' : '') + '>'
        + '<span><strong>' + esc(t.full_name) + '</strong><code>' + esc(t.identifier) + '</code></span></label>';
    }).join('');
    Array.prototype.slice.call(results.querySelectorAll('.teacher-check')).forEach(function (cb) {
      cb.addEventListener('change', function () {
        if (cb.checked) chosen.set(cb.value, cb.closest('label').querySelector('strong').textContent.trim());
        else chosen.delete(cb.value);
        syncChosen();
      });
    });
  }
  search.addEventListener('input', function () {
    var q = search.value.trim();
    clearTimeout(timer);
    if (q.length < 3) {
      results.innerHTML = '<p class="small muted">Ketik minimal 3 huruf untuk mencari guru.</p>';
      return;
    }
    timer = setTimeout(function () {
      results.innerHTML = '<p class="small muted">Mencari…</p>';
      fetch('/admin/classes/teacher-search?q=' + encodeURIComponent(q), {credentials:'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (d) { render(d.items || []); })
        .catch(function () { results.innerHTML = '<p class="small muted">Gagal mencari guru.</p>'; });
    }, 250);
  });
})();
</script>
@endpush
@endsection
