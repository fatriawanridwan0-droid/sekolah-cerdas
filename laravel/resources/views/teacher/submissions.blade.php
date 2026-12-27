@extends('layouts.app')
@section('title', 'Pengumpulan Tugas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">EVALUASI TUGAS</div><h1>Pengumpulan Tugas</h1><p>Periksa jawaban siswa, beri status (Diterima / Perlu Revisi / Ditolak), nilai, dan catatan.</p></div></div>
<div class="panel"><div class="table-wrap"><table class="submission-table"><thead><tr><th>Siswa</th><th>Kelas / mapel</th><th>Tugas</th><th>Waktu kirim</th><th>Jawaban / file</th><th>Status & Penilaian</th></tr></thead><tbody>
@forelse ($submissions as $s)
  @php
    $ext = $s->stored_file_name ? strtolower(pathinfo($s->stored_file_name, PATHINFO_EXTENSION)) : '';
    $isImage = in_array($ext, ['jpg','jpeg','png','gif','webp']);
    $fileUrl = $s->stored_file_name ? '/files/' . rawurlencode($s->stored_file_name) : null;
    $previewUrl = $s->stored_file_name ? '/files/' . rawurlencode($s->stored_file_name) . '?inline=1' : null;
    $status = $s->status ?? 'submitted';
    $statusMap = [
      'submitted' => ['label' => 'Menunggu Pemeriksaan', 'bg' => '#EFF6FF', 'color' => '#1D4ED8'],
      'accepted' => ['label' => 'Diterima', 'bg' => '#ECFDF5', 'color' => '#15803D'],
      'revision' => ['label' => 'Perlu Revisi', 'bg' => '#FFFBEB', 'color' => '#B45309'],
      'rejected' => ['label' => 'Ditolak', 'bg' => '#FEF2F2', 'color' => '#B91C1C'],
    ];
    $st = $statusMap[$status] ?? $statusMap['submitted'];
    $scoreVal = $s->score !== null ? (float)$s->score : null;
    $cat = null;
    if ($status === 'accepted' && $scoreVal !== null) {
      if ($scoreVal <= 60) $cat = ['label'=>'Perlu Bimbingan','color'=>'#DC2626','bg'=>'#FEF2F2'];
      elseif ($scoreVal <= 75) $cat = ['label'=>'Cukup','color'=>'#D97706','bg'=>'#FFFBEB'];
      elseif ($scoreVal <= 80) $cat = ['label'=>'Baik','color'=>'#16A34A','bg'=>'#F0FDF4'];
      else $cat = ['label'=>'Sangat Baik','color'=>'#2563EB','bg'=>'#EFF6FF'];
    }
  @endphp
  <tr id="submission-{{ $s->id }}" class="{{ (string)request('highlight') === (string)$s->id ? 'row-highlight' : '' }}">
    <td><b>{{ $s->student_name }}</b><small class="table-sub">{{ $s->student_number }}</small></td>
    <td>{{ ($s->level_code ? $s->level_code.' ' : '') . $s->class_name }}<small class="table-sub">{{ $s->subject_name }}</small></td>
    <td>{{ $s->assignment_title }}</td>
    <td>{{ formatDateTime($s->submitted_at) }}</td>
    <td>
      {{ $s->answer_text ?? '-' }}
      @if ($s->stored_file_name)
        <div style="margin-top:6px; display:flex; gap:8px; flex-wrap:wrap;">
          @if($isImage)
            <button type="button" class="btn btn-light btn-xs" data-preview-image="{{ $previewUrl }}" data-preview-title="Lampiran - {{ $s->student_name }}">Lihat Gambar</button>
          @endif
          <a class="btn btn-ghost btn-xs" href="{{ $fileUrl }}" target="_blank" rel="noopener">Buka / Unduh</a>
        </div>
        <small class="table-sub">{{ $s->original_file_name ?? $s->stored_file_name }}</small>
      @endif

      @php($qs = collect(($questionsByAssignment[$s->assignment_id] ?? [])))
      @php($ansMap = collect($answersBySubmission[$s->id] ?? [])->keyBy('question_id'))
      @if($qs->count() > 0)
        <details style="margin-top:8px;">
          <summary class="small" style="cursor:pointer; color:#2563EB; font-weight:600;">Lihat jawaban digital ({{ $qs->count() }} soal)</summary>
          <div style="margin-top:8px; display:grid; gap:8px;">
            @foreach($qs as $qi => $q)
              @php($a = $ansMap[$q->id] ?? null)
              <div style="padding:8px 10px; border:1px solid rgba(15,23,42,.08); border-radius:10px; background:#F8FAFC;">
                <div style="font-weight:600; margin-bottom:4px;">{{ $qi+1 }}. {{ $q->prompt }}</div>
                @if($q->type === 'mcq')
                  <div class="small">Jawaban: <b>{{ $a ? (($a->option_key ? $a->option_key.'. ' : '').($a->option_text ?? '-')) : '-' }}</b>
                    @if($a && !is_null($a->is_correct))
                      <span style="margin-left:6px; font-weight:700; color:{{ $a->is_correct ? '#15803D' : '#B91C1C' }};">{{ $a->is_correct ? 'Benar' : 'Salah' }}</span>
                    @endif
                  </div>
                @else
                  <div class="small" style="white-space:pre-line;">Jawaban esai: {{ $a->answer_text ?? '-' }}</div>
                @endif
                @if(!is_null($a->score ?? null))
                  <div class="small muted">Skor: {{ rtrim(rtrim(number_format((float)$a->score,2,'.',''),'0'),'.') }} / {{ rtrim(rtrim(number_format((float)$q->points,2,'.',''),'0'),'.') }}</div>
                @endif
                @if(isset($a->recommended_score) && $a->recommended_score !== null)
                  <div class="small" style="color:#2563EB;">Rekomendasi: {{ rtrim(rtrim(number_format((float)$a->recommended_score,2,'.',''),'0'),'.') }} / {{ rtrim(rtrim(number_format((float)$q->points,2,'.',''),'0'),'.') }} @if(!empty($a->recommendation_note))<span class="muted">— {{ $a->recommendation_note }}</span>@endif</div>
                @endif
              </div>
            @endforeach
          </div>
        </details>
      @endif
    </td>
    <td style="min-width:320px;">
      <div style="margin-bottom:8px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
        <span style="display:inline-flex; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; background:{{ $st['bg'] }}; color:{{ $st['color'] }};">{{ $st['label'] }}</span>
        @if($cat)
          <span style="display:inline-flex; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; background:{{ $cat['bg'] }}; color:{{ $cat['color'] }};">{{ $cat['label'] }} @if($scoreVal!==null) ({{ rtrim(rtrim(number_format($scoreVal,2,'.',''),'0'),'.') }}) @endif</span>
        @elseif($status === 'accepted' && $scoreVal !== null)
          <span class="muted small">Nilai: {{ rtrim(rtrim(number_format($scoreVal,2,'.',''),'0'),'.') }}</span>
        @endif
        @php($sim = ($similarityBySubmission[$s->id] ?? null))
        @if($sim && (float)$sim->max_percent > 75)
          <span style="display:inline-flex; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; background:#FEE2E2; color:#B91C1C;">Kemiripan {{ number_format((float)$sim->max_percent,0) }}%</span>
          <a class="small" href="/teacher/submissions/{{ $s->id }}/similarity">Lihat perbandingan</a>
        @elseif($sim && (float)$sim->max_percent > 0)
          <span class="small muted">Kemiripan maks {{ number_format((float)$sim->max_percent,0) }}%</span>
        @endif
      </div>
      @php($notifSent = !empty($s->notif_sent) && ($s->status ?? 'submitted') !== 'submitted')
      @php($reviewedNoNotif = empty($s->notif_sent) && ($s->status ?? 'submitted') !== 'submitted')
      @if($notifSent)
        <div class="review-sent-box" id="review-sent-{{ $s->id }}" style="padding:12px; border-radius:12px; background:#F0FDF4; border:1px solid #BBF7D0; color:#166534; margin-bottom:8px;">
          <div style="font-weight:700; margin-bottom:4px;">Notifikasi sudah terkirim ke siswa.</div>
          <div class="small" style="color:#166534;">Status/nilai terakhir sudah tersimpan. Gunakan Edit jika perlu mengubah (notif lama akan diganti, log tetap tercatat).</div>
          <div style="margin-top:8px;"><button type="button" class="btn btn-light btn-xs" data-edit-review="{{ $s->id }}">Edit</button></div>
        </div>
      @elseif($reviewedNoNotif)
        <div style="padding:10px 12px; border-radius:12px; background:#FFF7ED; border:1px solid #FED7AA; color:#9A3412; margin-bottom:8px;" class="small">
          Status sudah tersimpan, tetapi notifikasi ke siswa belum terverifikasi. Simpan/Kirim ulang untuk memastikan notifikasi masuk.
        </div>
      @endif
      <form method="post" action="/teacher/submissions/{{ $s->id }}/grade" class="stack review-form" id="review-form-{{ $s->id }}" style="gap:8px; {{ $notifSent ? 'display:none;' : '' }}">@csrf
        <select name="status" class="review-status" required>
          <option value="accepted" {{ $status==='accepted'?'selected':'' }}>Diterima</option>
          <option value="revision" {{ $status==='revision'?'selected':'' }}>Perlu Revisi</option>
          <option value="rejected" {{ $status==='rejected'?'selected':'' }}>Ditolak</option>
        </select>
        <input type="number" name="score" min="0" max="{{ $s->max_score }}" step="0.01" placeholder="Nilai (0-{{ $s->max_score }}, opsional saat diterima)" value="{{ $s->score ?? '' }}">
        <div class="review-reason-wrap">
          <textarea name="review_reason" rows="2" placeholder="Alasan revisi/penolakan (wajib jika revisi/ditolak)">{{ $s->review_reason ?? '' }}</textarea>
        </div>
        <textarea name="feedback" rows="2" placeholder="Catatan guru (opsional)">{{ $s->feedback ?? '' }}</textarea>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <button class="btn btn-primary btn-xs" type="submit">{{ $notifSent ? 'Simpan Perubahan & Kirim Ulang Notifikasi' : 'Simpan & Kirim Notifikasi' }}</button>
          @if($notifSent)
            <button type="button" class="btn btn-ghost btn-xs" data-cancel-edit="{{ $s->id }}">Batal</button>
          @endif
        </div>
      </form>
      <small class="table-sub">Maks. {{ $s->max_score }}. Nilai hanya dipakai jika status Diterima.</small>
    </td>
  </tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada siswa mengumpulkan tugas.</td></tr>
@endforelse
</tbody></table></div></div>

<div id="imagePreviewModal" class="scu-backdrop" hidden style="align-items:center;">
  <div class="scu-dialog" role="dialog" aria-modal="true" aria-labelledby="imagePreviewTitle" style="max-width:980px;">
    <div class="scu-head">
      <h2 id="imagePreviewTitle">Preview Lampiran</h2>
      <button type="button" class="btn btn-ghost btn-xs" id="imagePreviewClose">Tutup</button>
    </div>
    <div id="imagePreviewBody" style="text-align:center;">
      <img id="imagePreviewImg" src="" alt="Preview lampiran" style="max-width:100%; max-height:72vh; border-radius:12px; border:1px solid rgba(15,23,42,0.08);">
    </div>
  </div>
</div>

@include('partials.pagination', ['paginator' => $submissions, 'label' => 'pengumpulan'])
@push('scripts')
<script>
(function(){
  function syncReviewForm(form){
    var status = form.querySelector('.review-status');
    var wrap = form.querySelector('.review-reason-wrap');
    var reason = form.querySelector('[name="review_reason"]');
    if(!status || !wrap) return;
    var needReason = status.value === 'revision' || status.value === 'rejected';
    wrap.style.display = needReason ? '' : 'none';
    if(reason){ reason.required = needReason; if(!needReason) reason.value = reason.value; }
  }
  document.querySelectorAll('.review-form').forEach(function(form){
    syncReviewForm(form);
    var status = form.querySelector('.review-status');
    if(status){ status.addEventListener('change', function(){ syncReviewForm(form); }); }
  });
  document.querySelectorAll('[data-edit-review]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var id = btn.getAttribute('data-edit-review');
      var form = document.getElementById('review-form-' + id);
      var box = document.getElementById('review-sent-' + id);
      if(form) form.style.display = '';
      if(box) box.style.display = 'none';
    });
  });
  document.querySelectorAll('[data-cancel-edit]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var id = btn.getAttribute('data-cancel-edit');
      var form = document.getElementById('review-form-' + id);
      var box = document.getElementById('review-sent-' + id);
      if(form) form.style.display = 'none';
      if(box) box.style.display = '';
    });
  });

  var modal = document.getElementById('imagePreviewModal');
  var img = document.getElementById('imagePreviewImg');
  var title = document.getElementById('imagePreviewTitle');
  var closeBtn = document.getElementById('imagePreviewClose');
  function close(){ modal.hidden = true; img.src=''; }
  closeBtn.addEventListener('click', close);
  modal.addEventListener('click', function(e){ if(e.target === modal) close(); });
  document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && !modal.hidden) close(); });
  document.querySelectorAll('[data-preview-image]').forEach(function(btn){
    btn.addEventListener('click', function(){
      img.src = btn.getAttribute('data-preview-image');
      title.textContent = btn.getAttribute('data-preview-title') || 'Preview Lampiran';
      modal.hidden = false;
    });
  });
  var hl = document.querySelector('.row-highlight');
  if (hl) { hl.scrollIntoView({behavior:'smooth', block:'center'}); }
})();
</script>
@endpush
@endsection