@extends('layouts.app')
@section('title', 'Tugas dan PR')
@section('content')
<div class="page-heading"><div class="form-actions no-print"><a class="btn btn-light" href="/teacher/assignments/import">Import Soal dari Dokumen/Teks</a></div><div><div class="eyebrow">PEMBELAJARAN</div><h1>Tugas dan Pekerjaan Rumah</h1><p>Buat tugas digital: pilihan ganda, esai, atau gabungan. Bisa dikirim ke kelas, beberapa kelas, semua kelas yang diampu, atau siswa tertentu.</p></div></div>
<div class="panel"><div class="panel-head"><div><h2>Buat tugas baru</h2><p>Isi data tugas, tujuan, lalu tambahkan soal bila memakai mode digital.</p></div></div>
@if (! count($options))
  <div class="empty-state">Belum ada penugasan mengajar untuk akun ini.</div>
@else
<form method="post" action="/teacher/assignments" class="form-grid" id="assignmentForm">@csrf
  <label>Judul tugas<input name="title" required maxlength="180"></label>
  <label>Jenis tugas
    <select name="kind">
      <option value="tugas">Tugas</option>
      <option value="harian">Harian</option>
      <option value="pr">PR (Pekerjaan Rumah)</option>
    </select>
  </label>
  <label>Tipe soal
    <select name="assignment_type" id="assignmentType">
      <option value="legacy">Sederhana (jawaban/lampiran)</option>
      <option value="mcq">Pilihan Ganda</option>
      <option value="essay">Esai</option>
      <option value="mixed">Gabungan (PG + Esai)</option>
    </select>
  </label>
  <label>Nilai maksimal<input type="number" name="max_score" min="1" max="1000" value="100" required></label>
  <label>Mulai dikerjakan (opsional)<input type="datetime-local" name="starts_at"></label>
  <label>Batas pengumpulan<input type="datetime-local" name="due_at" id="due_at" required></label>
  <label>Terbitkan terjadwal (opsional)<input type="datetime-local" name="publish_at"></label>
  <label>Status publikasi
    <select name="publish_action" id="publishAction">
      <option value="publish">Terbitkan sekarang</option>
      <option value="draft">Simpan sebagai draf</option>
      <option value="schedule">Terjadwal</option>
    </select>
  </label>

  <label class="span-2">Instruksi / deskripsi<textarea name="description" rows="3"></textarea></label>

  <div class="span-2" style="padding:12px; border:1px solid rgba(15,23,42,.08); border-radius:14px; background:#F8FAFC;">
    <label style="margin-bottom:8px;">Tujuan pengiriman
      <select name="recipient_mode" id="recipientMode">
        <option value="classes">Kelas terpilih</option>
        <option value="all_taught">Semua kelas yang saya ampu</option>
        <option value="students">Siswa tertentu (perorangan)</option>
      </select>
    </label>
    <div id="classTargetWrap">
      <label>Kelas dan mata pelajaran (bisa pilih lebih dari satu)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;margin-top:8px;">
          @foreach ($options as $o)
            <label class="check-label" style="background:#fff;border:1px solid var(--border-soft);padding:10px 12px;border-radius:12px;">
              <input type="checkbox" name="targets[]" value="{{ $o->class_id }}|{{ $o->subject_id }}" class="target-option">
              <span>{{ $o->class_name }} &middot; {{ $o->subject_name }}</span>
            </label>
          @endforeach
        </div>
      </label>
      <label class="check-label" style="margin-top:8px;"><input type="checkbox" id="selectAllTargets"> Pilih semua kelas/mapel saya</label>
    </div>
    <label id="studentIdsWrap" style="display:none; margin-top:10px;">Nomor induk siswa (pisah koma/enter)
      <textarea name="student_identifiers" rows="2" placeholder="Contoh: SISWA101, SISWA102"></textarea>
      <small class="field-hint">Pilih juga kelas/mapel target siswa. Sistem hanya mengirim ke siswa yang berada di kelas target.</small>
    </label>
    <label style="margin-top:10px;">Kecualikan siswa (opsional, nomor induk)
      <input name="exclude_identifiers" placeholder="Contoh: SISWA101, SISWA102">
    </label>
  </div>

  <label class="check-label"><input type="checkbox" name="allow_resubmit" checked> Izinkan siswa kumpulkan ulang (jika direvisi/ditolak)</label>
  <label class="check-label"><input type="checkbox" name="shuffle_questions"> Acak urutan soal</label>
  <label class="check-label"><input type="checkbox" name="shuffle_options"> Acak pilihan jawaban (PG)</label>
  <label class="check-label span-2"><input type="checkbox" name="confirm_schedule_warning" value="1"> Saya tetap ingin menerbitkan meski di luar jadwal mengajar / tenggat &le; 24 jam (konfirmasi peringatan server)</label>
  <div></div>

  <div class="span-2" id="questionBuilder" style="display:none; padding:14px; border:1px solid rgba(15,23,42,.08); border-radius:14px;">
    <div style="display:flex; justify-content:space-between; gap:10px; align-items:center; margin-bottom:10px;">
      <div>
        <h3 style="margin:0;">Soal Digital</h3>
        <p class="muted small" style="margin:4px 0 0;">Untuk PG, pilih satu kunci jawaban benar. Jika kunci belum diisi, tugas tetap bisa diterbitkan tetapi koreksi otomatis belum bisa.</p>
      </div>
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <button type="button" class="btn btn-light btn-sm" id="addMcqBtn">+ Soal PG</button>
        <button type="button" class="btn btn-light btn-sm" id="addEssayBtn">+ Soal Esai</button>
      </div>
    </div>
    <div id="questionsWrap" class="stack" style="gap:12px;"></div>
  </div>

  <div class="form-actions span-2"><button class="btn btn-primary">Simpan Tugas</button></div>
</form>
<script>
(function(){
  var form = document.getElementById('assignmentForm');
  var due = document.getElementById('due_at');
  var selectAll = document.getElementById('selectAllTargets');
  var targets = document.querySelectorAll('.target-option');
  var recipientMode = document.getElementById('recipientMode');
  var studentIdsWrap = document.getElementById('studentIdsWrap');
  var assignmentType = document.getElementById('assignmentType');
  var questionBuilder = document.getElementById('questionBuilder');
  var questionsWrap = document.getElementById('questionsWrap');
  var addMcqBtn = document.getElementById('addMcqBtn');
  var addEssayBtn = document.getElementById('addEssayBtn');
  var qIndex = 0;

  function syncRecipient(){
    var mode = recipientMode.value;
    studentIdsWrap.style.display = mode === 'students' ? '' : 'none';
    // all_taught tetap tampilkan daftar agar guru tahu cakupan, tapi tidak wajib pilih manual
  }
  function syncType(){
    var t = assignmentType.value;
    var show = t === 'mcq' || t === 'essay' || t === 'mixed';
    questionBuilder.style.display = show ? '' : 'none';
  }
  function makeOptionHtml(qi, oi){
    return '<div class="option-row" style="display:flex; gap:8px; align-items:center; margin-bottom:6px;">'
      + '<input type="radio" name="questions['+qi+'][correct]" value="'+oi+'" title="Kunci jawaban">'
      + '<input type="text" name="questions['+qi+'][options]['+oi+'][text]" placeholder="Teks opsi" style="flex:1;">'
      + '<input type="hidden" name="questions['+qi+'][options]['+oi+'][is_correct]" value="0" class="opt-correct">'
      + '<button type="button" class="btn btn-ghost btn-xs remove-opt">Hapus</button>'
      + '</div>';
  }
  function addQuestion(type){
    var qi = qIndex++;
    var el = document.createElement('div');
    el.className = 'panel';
    el.style.padding = '12px';
    el.style.margin = '0';
    var title = type === 'mcq' ? 'Pilihan Ganda' : 'Esai';
    var optionsHtml = '';
    if(type === 'mcq'){
      optionsHtml = '<div class="opts">'
        + makeOptionHtml(qi,0) + makeOptionHtml(qi,1) + makeOptionHtml(qi,2) + makeOptionHtml(qi,3)
        + '</div><button type="button" class="btn btn-ghost btn-xs add-opt">+ Opsi</button>';
    }
    el.innerHTML = '<div style="display:flex; justify-content:space-between; gap:8px; align-items:center; margin-bottom:8px;">'
      + '<strong>Soal '+(questionsWrap.children.length+1)+' ('+title+')</strong>'
      + '<button type="button" class="btn btn-ghost btn-xs remove-question">Hapus Soal</button>'
      + '</div>'
      + '<input type="hidden" name="questions['+qi+'][type]" value="'+type+'">'
      + '<label>Pertanyaan<textarea name="questions['+qi+'][prompt]" rows="3" required></textarea></label>'
      + '<div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">'
      + '<label>Bobot poin<input type="number" name="questions['+qi+'][points]" min="0.5" step="0.5" value="1"></label>'
      + (type === 'essay' ? '<label>Pedoman/kunci jawaban esai<textarea name="questions['+qi+'][rubric]" rows="2" placeholder="Konsep/jawaban yang diharapkan"></textarea></label>' : '<div><label>Kunci jawaban</label><div class="muted small">Pilih lingkaran pada opsi yang benar.</div></div>')
      + '</div>'
      + optionsHtml;
    questionsWrap.appendChild(el);
  }

  questionsWrap.addEventListener('click', function(e){
    if(e.target.classList.contains('remove-question')){ e.target.closest('.panel').remove(); return; }
    if(e.target.classList.contains('add-opt')){
      var qBox = e.target.closest('.panel');
      var opts = qBox.querySelector('.opts');
      var qiMatch = qBox.querySelector('input[name$="[type]"]').name.match(/questions\[(\d+)\]/);
      var qi = qiMatch ? qiMatch[1] : '0';
      var oi = opts.querySelectorAll('.option-row').length;
      opts.insertAdjacentHTML('beforeend', makeOptionHtml(qi, oi));
      return;
    }
    if(e.target.classList.contains('remove-opt')){ e.target.closest('.option-row').remove(); return; }
  });
  questionsWrap.addEventListener('change', function(e){
    if(e.target.type === 'radio'){
      var qBox = e.target.closest('.panel');
      qBox.querySelectorAll('.opt-correct').forEach(function(h){ h.value='0'; });
      var row = e.target.closest('.option-row');
      var hidden = row.querySelector('.opt-correct');
      if(hidden) hidden.value = '1';
    }
  });

  addMcqBtn.addEventListener('click', function(){ addQuestion('mcq'); });
  addEssayBtn.addEventListener('click', function(){ addQuestion('essay'); });
  recipientMode.addEventListener('change', syncRecipient);
  assignmentType.addEventListener('change', syncType);
  if(selectAll){ selectAll.addEventListener('change', function(){ targets.forEach(function(t){ t.checked = selectAll.checked; }); }); }

  form.addEventListener('submit', function(e){
    var mode = recipientMode.value;
    var checked = Array.prototype.filter.call(targets, function(t){ return t.checked; });
    if(mode !== 'all_taught' && !checked.length){ e.preventDefault(); alert('Pilih minimal satu kelas/mapel.'); return; }
    if(!due.value) return;
    var dueTime = new Date(due.value);
    var now = new Date();
    var diffHours = (dueTime - now) / (1000*60*60);
    if(diffHours >= 0 && diffHours < 48 && document.querySelector('[name="kind"]').value !== 'pr'){
      var ok = confirm('Batas pengumpulan kurang dari 48 jam dari waktu sekarang. Apakah Anda yakin tetap memberikan tenggat ini?');
      if(!ok){ e.preventDefault(); return; }
    }
    if(dueTime < now){ var okPast = confirm('Batas pengumpulan sudah lewat. Apakah Anda yakin tetap menyimpan tugas ini?'); if(!okPast){ e.preventDefault(); return; } }
    // warning kunci jawaban PG
    var type = assignmentType.value;
    if(type === 'mcq' || type === 'mixed'){
      var hasMcq = false; var missingKey = false;
      questionsWrap.querySelectorAll('.panel').forEach(function(qBox){
        var t = qBox.querySelector('input[name$="[type]"]');
        if(t && t.value === 'mcq'){
          hasMcq = true;
          var any = false;
          qBox.querySelectorAll('.opt-correct').forEach(function(h){ if(h.value === '1') any = true; });
          if(!any) missingKey = true;
        }
      });
      if(hasMcq && missingKey){
        var okKey = confirm('Kunci jawaban belum tersedia untuk sebagian soal PG. Tugas tetap dapat diterbitkan, tetapi koreksi otomatis belum dapat dilakukan. Lanjutkan?');
        if(!okKey){ e.preventDefault(); return; }
      }
    }
  });
  syncRecipient(); syncType();
})();
</script>
@endif</div>

<div class="panel"><div class="panel-head"><div><h2>Daftar tugas</h2><p>{{ $assignments->count() }} tugas tersimpan.</p></div></div><div class="table-wrap"><table><thead><tr><th>Tugas</th><th>Jenis/Tipe</th><th>Kelas</th><th>Mapel</th><th>Tenggat</th><th>Pengumpulan</th><th>Status</th><th>Kumpul Ulang</th><th>Aksi</th></tr></thead><tbody>
@forelse ($assignments as $a)
  <tr>
    <td><b>{{ $a->title }}</b><small class="table-sub">{{ $a->description ?? '' }}</small></td>
    <td>{{ $a->kind ?? 'tugas' }}<small class="table-sub">{{ strtoupper($a->assignment_type ?? 'legacy') }}</small></td>
    <td>{{ $a->class_name }}</td><td>{{ $a->subject_name }}</td><td>{{ formatDateTime($a->due_at) }}</td><td>{{ $a->submission_count }}</td>
    <td><span class="status {{ $a->is_published ? 'status-on' : 'status-off' }}">{{ $a->is_published ? 'Dipublikasikan' : (($a->status ?? '') === 'scheduled' ? 'Terjadwal' : 'Draft') }}</span></td>
    <td>{{ ($a->allow_resubmit ?? true) ? 'Diizinkan' : 'Tidak' }}</td>
    <td style="white-space:nowrap;">
      <a class="btn btn-light btn-xs" href="/teacher/assignments/{{ $a->id }}">Detail</a>
      <a class="btn btn-ghost btn-xs" href="/teacher/assignments/{{ $a->id }}/edit">Edit</a>
      <form method="post" action="/teacher/assignments/{{ $a->id }}/delete" style="display:inline;" onsubmit="return confirm('Hapus tugas ini beserta seluruh pengumpulan dan lampirannya?')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form>
    </td>
  </tr>
@empty
  <tr><td colspan="9" class="empty-cell">Belum ada tugas.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection