@extends('layouts.app')
@section('title', 'Laporan #' . $report->id)
@section('content')
@php
  $basePath = $isOwner ? '/student/reports/' : (auth()->user()->role === 'admin' ? '/admin/student-reports/' : '/teacher/student-reports/');
  $categoryLabels = ['issue' => 'Kendala', 'violation' => 'Pelanggaran', 'emergency' => 'Darurat'];
  $statusLabels = ['awaiting_response' => 'Menunggu tanggapan', 'in_progress' => 'Sedang ditangani', 'unanswered' => 'Belum ditanggapi', 'unassigned' => 'Menunggu petugas', 'resolved' => 'Selesai', 'closed' => 'Ditutup'];
  $stageLabels = ['class_chair' => 'Ketua Kelas', 'homeroom' => 'Wali Kelas', 'counselor' => 'Guru BK', 'vice_principal' => 'Wakil Kepala Sekolah', 'principal' => 'Kepala Sekolah', 'organization_chair' => 'Ketua Organisasi', 'organization_vice_chair' => 'Wakil Ketua Organisasi', 'organization_advisor' => 'Guru Pembimbing Organisasi', 'unassigned' => 'Administrasi sekolah'];
@endphp
<div class="page-heading">
  <div><div class="eyebrow">LAPORAN #{{ $report->id }}</div><h1>{{ $report->title }}</h1><p>{{ $categoryLabels[$report->category] ?? $report->category }} · {{ $statusLabels[$report->status] ?? $report->status }}</p></div>
  <a class="btn btn-light" href="{{ $isOwner ? '/student/reports' : (auth()->user()->role === 'admin' ? '/admin/student-reports' : '/teacher/student-reports') }}">Kembali</a>
</div>
<section class="panel" aria-labelledby="report-details-heading">
  <h2 id="report-details-heading">Rincian laporan</h2>
  <div class="table-wrap"><table class="table"><tbody>
    @if(!$isOwner)<tr><th scope="row">Pelapor</th><td>{{ $report->reporter_name ?? 'Akun tidak tersedia' }}</td></tr>@endif
    <tr><th scope="row">Kelas</th><td>{{ $report->class_name ?? 'Tidak tercatat' }}</td></tr>
    @if($report->organization_name)<tr><th scope="row">Organisasi</th><td>{{ $report->organization_name }}</td></tr>@endif
    <tr><th scope="row">Jalur</th><td>{{ $report->route_context ?: 'Jalur siswa' }}</td></tr>
    <tr><th scope="row">Petugas saat ini</th><td>{{ $stageLabels[$report->current_stage] ?? 'Administrasi sekolah' }}</td></tr>
    <tr><th scope="row">Prioritas</th><td>{{ $report->urgency === 'high' ? 'Tinggi' : 'Normal' }}</td></tr>
    <tr><th scope="row">Dibuat</th><td>{{ formatDateTime($report->created_at) }}</td></tr>
    @if($report->response_deadline_at)<tr><th scope="row">Batas tanggapan</th><td>{{ formatDateTime($report->response_deadline_at) }}</td></tr>@endif
  </tbody></table></div>
  <h3>Uraian</h3><p style="white-space:pre-wrap">{{ $report->description }}</p>
  @php($initialAttachments = $attachmentsByMessage->get(null, collect()))
  @if($initialAttachments->isNotEmpty())
    <h3>Lampiran awal</h3>
    <ul>@foreach($initialAttachments as $attachment)<li><a href="/reports/attachments/{{ $attachment->id }}">Unduh lampiran {{ $loop->iteration }} ({{ strtoupper($attachment->extension) }}, {{ number_format($attachment->size_bytes / 1024, 0) }} KB)</a></li>@endforeach</ul>
  @endif
</section>

<section class="panel" aria-labelledby="conversation-heading">
  <h2 id="conversation-heading">Percakapan dan riwayat</h2>
  @forelse($messages as $message)
    <article class="panel" style="margin-top:12px">
      <div class="panel-head"><div><h3>{{ $message->message_type === 'system' ? 'Riwayat sistem' : ($message->author_name ?? 'Pengguna') }}</h3><p>{{ formatDateTime($message->created_at) }}</p></div></div>
      @if($message->body)<p style="white-space:pre-wrap">{{ $message->body }}</p>@endif
      @foreach($attachmentsByMessage->get($message->id, collect()) as $attachment)
        <p><a href="/reports/attachments/{{ $attachment->id }}">Unduh lampiran ({{ strtoupper($attachment->extension) }}, {{ number_format($attachment->size_bytes / 1024, 0) }} KB)</a></p>
      @endforeach
    </article>
  @empty
    <p>Belum ada percakapan.</p>
  @endforelse
  @if($canRespond && !in_array($report->status, ['resolved', 'closed'], true) && !($isOwner && $report->status === 'unanswered'))
    <form method="post" action="{{ $basePath . $report->id . '/messages' }}" enctype="multipart/form-data" class="form-grid" style="margin-top:18px">
      @csrf
      <label class="span-2" for="message-body">Kirim pesan
        <textarea id="message-body" name="body" rows="4" maxlength="10000">{{ old('body') }}</textarea>
      </label>
      @error('body')<p class="form-error span-2" role="alert">{{ $message }}</p>@enderror
      <label class="span-2" for="message-attachments">Lampiran (opsional, maksimal 5 file)
        <input id="message-attachments" type="file" name="attachments[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,application/pdf,.doc,.docx,.txt" data-attachment-input>
      </label>
      <div id="message-attachment-preview" class="small span-2" aria-live="polite"></div>
      @error('attachments')<p class="form-error span-2" role="alert">{{ $message }}</p>@enderror
      <div class="form-actions span-2"><button class="btn btn-primary" type="submit">Kirim pesan</button></div>
    </form>
  @endif
</section>

@if($isOwner && in_array($report->status, ['awaiting_response', 'in_progress'], true))
  <section class="panel" aria-labelledby="appeal-heading">
    <h2 id="appeal-heading">Banding</h2>
    <p>Banding pada tingkat penanganan ini: {{ $appealCount }}. Setelah tiga banding, laporan dapat dieskalasikan.</p>
    <form method="post" action="{{ $basePath . $report->id . '/appeals' }}" class="form-grid">
      @csrf
      <label class="span-2" for="appeal-reason">Alasan banding<textarea id="appeal-reason" name="reason" rows="4" minlength="5" maxlength="5000" required>{{ old('reason') }}</textarea></label>
      @error('reason')<p class="form-error span-2" role="alert">{{ $message }}</p>@enderror
      <div class="form-actions span-2"><button class="btn btn-light" type="submit">Ajukan banding</button></div>
    </form>
  </section>
@endif

@if($isOwner && $report->status === 'unanswered')
  <section class="panel" aria-labelledby="timeout-heading">
    <h2 id="timeout-heading">Belum ada tanggapan</h2>
    <p>Anda dapat memulai kembali batas waktu tanggapan atau menutup laporan.</p>
    <div class="inline-actions">
      <form method="post" action="{{ $basePath . $report->id . '/continue' }}">@csrf<button class="btn btn-primary" type="submit">Lanjutkan laporan</button></form>
      <form method="post" action="{{ $basePath . $report->id . '/close' }}">@csrf<button class="btn btn-light" type="submit">Tutup laporan</button></form>
    </div>
  </section>
@endif

@if($canHandle && !in_array($report->status, ['resolved', 'closed'], true))
  <section class="panel" aria-labelledby="handler-actions-heading">
    <h2 id="handler-actions-heading">Tindakan petugas</h2>
    @if($report->category === 'emergency')
      <form method="post" action="{{ $basePath . $report->id . '/escalate' }}" class="form-grid">
        @csrf<input type="hidden" name="trigger" value="emergency">
        <label class="span-2" for="emergency-stage">Eskalasi segera (laporan darurat)
          <select id="emergency-stage" name="stage" required>@foreach($escalationOptions as $option)<option value="{{ $option['stage'] }}">{{ $option['label'] }}{{ $option['has_recipients'] ? '' : ' — petugas belum ditugaskan' }}</option>@endforeach</select>
        </label>
        <label class="span-2" for="emergency-reason">Alasan (opsional)<input id="emergency-reason" name="reason" maxlength="255"></label>
        <div class="form-actions span-2"><button class="btn btn-light" type="submit">Eskalasi darurat</button></div>
      </form>
    @endif
    @if($appealCount >= 3)
      <form method="post" action="{{ $basePath . $report->id . '/escalate' }}" class="form-grid" style="margin-top:16px">
        @csrf<input type="hidden" name="trigger" value="appeal">
        <label class="span-2" for="appeal-stage">Eskalasi setelah tiga banding
          <select id="appeal-stage" name="stage" required>@foreach($escalationOptions as $option)<option value="{{ $option['stage'] }}">{{ $option['label'] }}{{ $option['has_recipients'] ? '' : ' — petugas belum ditugaskan' }}</option>@endforeach</select>
        </label>
        <label class="span-2" for="appeal-escalation-reason">Alasan (opsional)<input id="appeal-escalation-reason" name="reason" maxlength="255"></label>
        <div class="form-actions span-2"><button class="btn btn-light" type="submit">Teruskan laporan</button></div>
      </form>
    @endif
    @if($report->current_stage === 'organization_chair')
      <form method="post" action="{{ $basePath . $report->id . '/escalate' }}" class="form-grid" style="margin-top:16px">
        @csrf<input type="hidden" name="trigger" value="organization_direct_homeroom"><input type="hidden" name="stage" value="homeroom">
        <label class="span-2" for="direct-escalation-reason">Teruskan langsung ke wali kelas (opsional)
          <input id="direct-escalation-reason" name="reason" maxlength="255">
        </label>
        <div class="form-actions span-2"><button class="btn btn-light" type="submit">Teruskan ke wali kelas</button></div>
      </form>
    @endif
    <form method="post" action="{{ $basePath . $report->id . '/resolve' }}" class="form-grid" style="margin-top:16px">
      @csrf
      <label class="span-2" for="resolve-reason">Catatan penyelesaian (opsional)<input id="resolve-reason" name="reason" maxlength="255"></label>
      <div class="form-actions span-2"><button class="btn btn-primary" type="submit">Tandai selesai</button></div>
    </form>
  </section>
@endif
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-attachment-input]').forEach((input) => {
  const preview = document.getElementById('message-attachment-preview');
  if (!preview) return;
  const objectUrls = [];
  const clearPreview = () => {
    objectUrls.forEach((url) => URL.revokeObjectURL(url));
    objectUrls.length = 0;
    preview.replaceChildren();
  };
  input.addEventListener('change', () => {
    clearPreview();
    Array.from(input.files || []).forEach((file) => {
      const item = document.createElement('div');
      item.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
      if (file.type.startsWith('image/') || file.type.startsWith('video/')) {
        const url = URL.createObjectURL(file);
        objectUrls.push(url);
        const media = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
        media.src = url;
        if (media instanceof HTMLVideoElement) media.controls = true;
        else media.alt = `Pratinjau ${file.name}`;
        item.append(media);
      }
      preview.append(item);
    });
  });
  window.addEventListener('pagehide', clearPreview, { once: true });
});
</script>
@endpush
