@extends('layouts.app')
@section('title','Pratinjau Import Soal')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PRATINJAU IMPORT</div><h1>Periksa &amp; Edit Hasil Import</h1><p>Sumber: {{ $originalName ?? 'Teks manual' }} · {{ count($questions) }} soal terdeteksi. Edit bila perlu, lengkapi target/jadwal, lalu simpan sebagai tugas.</p></div><div class="form-actions no-print"><a class="btn btn-ghost" href="/teacher/assignments/import">Import Lain</a></div></div>
@if(!empty($warning))<div class="alert alert-warning">{{ $warning }}</div>@endif
<div class="panel">
<form method="post" action="/teacher/assignments" class="form-grid">@csrf
<input type="hidden" name="assignment_type" value="{{ $prefill['assignment_type'] ?? 'mixed' }}">
<label>Judul tugas<input name="title" required maxlength="180" value="{{ $prefill['title'] ?? 'Tugas Import' }}"></label>
<label>Jenis tugas<select name="kind">@foreach(['tugas'=>'Tugas','harian'=>'Harian','pr'=>'PR (Pekerjaan Rumah)'] as $k=>$v)<option value="{{ $k }}" {{ ($prefill['kind'] ?? 'tugas')===$k?'selected':'' }}>{{ $v }}</option>@endforeach</select></label>
<label class="span-2">Kelas &amp; mata pelajaran (pilih satu/lebih)
<div class="stack" style="gap:6px;">@foreach($options as $o)<label class="check-label"><input type="checkbox" name="targets[]" value="{{ $o->class_id }}|{{ $o->subject_id }}"> {{ $o->class_name }} — {{ $o->subject_name }}</label>@endforeach</div></label>
<label>Batas pengumpulan<input type="datetime-local" name="due_at" required></label>
<label>Status publikasi<select name="publish_action"><option value="publish">Terbitkan sekarang</option><option value="draft">Draft</option><option value="schedule">Terjadwal</option></select></label>
<label>Terbitkan terjadwal (jika dipilih)<input type="datetime-local" name="publish_at"></label>
<label class="check-label"><input type="checkbox" name="allow_resubmit" checked> Izinkan kumpulkan ulang</label>
<label class="check-label"><input type="checkbox" name="confirm_schedule_warning" value="1"> Konfirmasi peringatan jadwal (jika muncul)</label>

<div class="span-2">
@foreach($questions as $i=>$q)
<div class="panel" style="padding:12px;margin-bottom:12px;">
<div style="display:flex;justify-content:space-between;gap:8px;"><strong>Soal {{ $i+1 }}</strong>
<select name="questions[{{ $i }}][type]"><option value="mcq" {{ $q['type']==='mcq'?'selected':'' }}>Pilihan Ganda</option><option value="essay" {{ $q['type']==='essay'?'selected':'' }}>Esai</option></select></div>
<label>Pertanyaan<textarea name="questions[{{ $i }}][prompt]" rows="3" required>{{ $q['prompt'] }}</textarea></label>
<label>Bobot poin<input type="number" name="questions[{{ $i }}][points]" min="0.5" step="0.5" value="{{ $q['points'] ?? 1 }}"></label>
@if($q['type']==='mcq')
<div class="opts">@foreach(($q['options'] ?? []) as $oi=>$opt)
<div class="option-row" style="display:flex;gap:8px;align-items:center;margin-bottom:6px;">
<input type="checkbox" name="questions[{{ $i }}][options][{{ $oi }}][is_correct]" value="1" {{ !empty($opt['is_correct'])?'checked':'' }} title="Kunci jawaban">
<input type="text" name="questions[{{ $i }}][options][{{ $oi }}][text]" value="{{ $opt['text'] }}" style="flex:1;" placeholder="Teks opsi"></div>
@endforeach</div>
@else
<label>Pedoman/kunci esai<textarea name="questions[{{ $i }}][rubric]" rows="2">{{ $q['rubric'] ?? '' }}</textarea></label>
@endif
</div>
@endforeach
</div>
<details class="span-2"><summary>Teks sumber asli</summary><pre style="white-space:pre-wrap;">{{ $text }}</pre></details>
<div class="form-actions span-2"><button class="btn btn-primary">Simpan sebagai Tugas</button></div>
</form></div>
@endsection
