@extends('layouts.app')
@section('title', 'Edit Tugas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">EDIT TUGAS</div><h1>Edit Tugas</h1><p>Perbarui pengaturan tugas. @if(!empty($hasSubmissions)) Tugas sudah memiliki pengumpulan, jadi struktur soal dikunci agar jawaban siswa tetap konsisten. @else Jika soal diedit, daftar soal akan diganti sesuai form ini. @endif</p></div><div class="form-actions no-print"><a class="btn btn-ghost" href="/teacher/assignments/{{ $assignment->id }}">Kembali</a></div></div>
@if(!empty($hasSubmissions))
<div class="alert alert-warning">Tugas ini sudah memiliki pengumpulan. Anda masih bisa mengubah judul, jadwal, status, dan pengaturan. Struktur soal tidak diubah saat disimpan.</div>
@endif
<div class="panel">
<form method="post" action="/teacher/assignments/{{ $assignment->id }}/update" class="form-grid" id="assignmentEditForm">@csrf
  <label>Judul tugas<input name="title" required maxlength="180" value="{{ old('title', $assignment->title) }}"></label>
  <label>Jenis tugas
    <select name="kind">
      @foreach(['tugas'=>'Tugas','harian'=>'Harian','pr'=>'PR (Pekerjaan Rumah)'] as $k=>$v)
        <option value="{{ $k }}" {{ old('kind',$assignment->kind ?? 'tugas')===$k?'selected':'' }}>{{ $v }}</option>
      @endforeach
    </select>
  </label>
  <label>Nilai maksimal<input type="number" name="max_score" min="1" max="1000" value="{{ old('max_score',$assignment->max_score) }}" required></label>
  <label>Status publikasi
    <select name="publish_action">
      <option value="publish" {{ old('publish_action', ($assignment->is_published?'publish':'draft'))==='publish'?'selected':'' }}>Terbitkan</option>
      <option value="draft" {{ old('publish_action', ($assignment->is_published?'publish':'draft'))==='draft'?'selected':'' }}>Draft</option>
      <option value="schedule" {{ old('publish_action', ($assignment->status==='scheduled'?'schedule':''))==='schedule'?'selected':'' }}>Terjadwal</option>
    </select>
  </label>
  <label>Mulai dikerjakan (opsional)<input type="datetime-local" name="starts_at" value="{{ old('starts_at', $assignment->starts_at ? date('Y-m-d\TH:i', strtotime($assignment->starts_at)) : '') }}"></label>
  <label>Batas pengumpulan<input type="datetime-local" name="due_at" id="due_at" required value="{{ old('due_at', date('Y-m-d\TH:i', strtotime($assignment->due_at))) }}"></label>
  <label>Terbitkan terjadwal (opsional)<input type="datetime-local" name="publish_at" value="{{ old('publish_at', $assignment->publish_at ? date('Y-m-d\TH:i', strtotime($assignment->publish_at)) : '') }}"></label>
  <div></div>
  <label class="span-2">Instruksi / deskripsi<textarea name="description" rows="3">{{ old('description',$assignment->description) }}</textarea></label>
  <label class="check-label"><input type="checkbox" name="allow_resubmit" {{ old('allow_resubmit', $assignment->allow_resubmit ?? true) ? 'checked' : '' }}> Izinkan kumpulkan ulang</label>
  <label class="check-label"><input type="checkbox" name="shuffle_questions" {{ old('shuffle_questions', $assignment->shuffle_questions ?? false) ? 'checked' : '' }}> Acak urutan soal</label>
  <label class="check-label"><input type="checkbox" name="shuffle_options" {{ old('shuffle_options', $assignment->shuffle_options ?? false) ? 'checked' : '' }}> Acak pilihan jawaban</label>
  <label class="check-label"><input type="checkbox" name="confirm_schedule_warning" value="1" {{ old('confirm_schedule_warning') ? 'checked' : '' }}> Saya tetap ingin menerbitkan meski di luar jadwal mengajar / tenggat dekat (konfirmasi)</label>

  <div class="span-2" style="padding:14px; border:1px solid rgba(15,23,42,.08); border-radius:14px;">
    <div style="display:flex; justify-content:space-between; gap:10px; align-items:center; margin-bottom:10px;">
      <div><h3 style="margin:0;">Soal Digital</h3><p class="muted small" style="margin:4px 0 0;">Edit/ tambah/hapus soal. Simpan untuk menerapkan perubahan.</p></div>
      <div style="display:flex; gap:8px; flex-wrap:wrap;"><button type="button" class="btn btn-light btn-sm" id="addMcqBtn">+ Soal PG</button><button type="button" class="btn btn-light btn-sm" id="addEssayBtn">+ Soal Esai</button></div>
    </div>
    <div id="questionsWrap" class="stack" style="gap:12px;">
      @foreach($questions as $i => $q)
        <div class="panel" style="padding:12px; margin:0;">
          <div style="display:flex; justify-content:space-between; gap:8px; align-items:center; margin-bottom:8px;">
            <strong>Soal {{ $i+1 }} ({{ $q->type === 'mcq' ? 'Pilihan Ganda' : 'Esai' }})</strong>
            <button type="button" class="btn btn-ghost btn-xs remove-question">Hapus Soal</button>
          </div>
          <input type="hidden" name="questions[{{ $i }}][type]" value="{{ $q->type }}">
          <label>Pertanyaan<textarea name="questions[{{ $i }}][prompt]" rows="3" required>{{ $q->prompt }}</textarea></label>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <label>Bobot poin<input type="number" name="questions[{{ $i }}][points]" min="0.5" step="0.5" value="{{ $q->points }}"></label>
            @if($q->type === 'essay')
              <label>Pedoman/kunci jawaban esai<textarea name="questions[{{ $i }}][rubric]" rows="2">{{ $q->rubric }}</textarea></label>
            @else
              <div><label>Kunci jawaban</label><div class="muted small">Pilih lingkaran pada opsi yang benar.</div></div>
            @endif
          </div>
          @if($q->type === 'mcq')
            <div class="opts">
              @foreach(($qOptions[$q->id] ?? collect()) as $oi => $opt)
                <div class="option-row" style="display:flex; gap:8px; align-items:center; margin-bottom:6px;">
                  <input type="radio" name="questions[{{ $i }}][correct]" value="{{ $oi }}" {{ $opt->is_correct ? 'checked' : '' }} title="Kunci jawaban">
                  <input type="text" name="questions[{{ $i }}][options][{{ $oi }}][text]" placeholder="Teks opsi" style="flex:1;" value="{{ $opt->option_text }}">
                  <input type="hidden" name="questions[{{ $i }}][options][{{ $oi }}][is_correct]" value="{{ $opt->is_correct ? 1 : 0 }}" class="opt-correct">
                  <button type="button" class="btn btn-ghost btn-xs remove-opt">Hapus</button>
                </div>
              @endforeach
            </div>
            <button type="button" class="btn btn-ghost btn-xs add-opt">+ Opsi</button>
          @endif
        </div>
      @endforeach
    </div>
  </div>

  <div class="form-actions span-2"><button class="btn btn-primary">Simpan Perubahan</button></div>
</form>
</div>
<script>
(function(){
  var questionsWrap = document.getElementById('questionsWrap');
  var addMcqBtn = document.getElementById('addMcqBtn');
  var addEssayBtn = document.getElementById('addEssayBtn');
  var qIndex = {{ $questions->count() }};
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
    var el = document.createElement('div'); el.className='panel'; el.style.padding='12px'; el.style.margin='0';
    var title = type === 'mcq' ? 'Pilihan Ganda' : 'Esai';
    var optionsHtml = '';
    if(type === 'mcq'){
      optionsHtml = '<div class="opts">'+makeOptionHtml(qi,0)+makeOptionHtml(qi,1)+makeOptionHtml(qi,2)+makeOptionHtml(qi,3)+'</div><button type="button" class="btn btn-ghost btn-xs add-opt">+ Opsi</button>';
    }
    el.innerHTML = '<div style="display:flex; justify-content:space-between; gap:8px; align-items:center; margin-bottom:8px;"><strong>Soal baru ('+title+')</strong><button type="button" class="btn btn-ghost btn-xs remove-question">Hapus Soal</button></div>'
      + '<input type="hidden" name="questions['+qi+'][type]" value="'+type+'">'
      + '<label>Pertanyaan<textarea name="questions['+qi+'][prompt]" rows="3" required></textarea></label>'
      + '<div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;"><label>Bobot poin<input type="number" name="questions['+qi+'][points]" min="0.5" step="0.5" value="1"></label>'+(type==='essay'?'<label>Pedoman/kunci jawaban esai<textarea name="questions['+qi+'][rubric]" rows="2"></textarea></label>':'<div><label>Kunci jawaban</label><div class="muted small">Pilih lingkaran pada opsi yang benar.</div></div>')+'</div>'+optionsHtml;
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
      var hidden = row.querySelector('.opt-correct'); if(hidden) hidden.value = '1';
    }
  });
  addMcqBtn.addEventListener('click', function(){ addQuestion('mcq'); });
  addEssayBtn.addEventListener('click', function(){ addQuestion('essay'); });
})();
</script>
@endsection