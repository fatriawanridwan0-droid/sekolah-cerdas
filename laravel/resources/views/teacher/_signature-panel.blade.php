{{-- Panel Tanda tangan (TTD) guru: gambar di kanvas atau unggah gambar. --}}
<div class="panel" id="signature-panel" aria-labelledby="signature-heading">
  <div class="panel-head">
    <div>
      <h2 id="signature-heading">Tanda tangan (TTD) saya</h2>
      <p>Gambar tanda tangan pada kanvas atau unggah gambar. TTD ini otomatis dipakai saat mencetak/mengekspor absensi yang Anda setujui.</p>
    </div>
    <span class="pill pill-blue" id="sig-status">Memeriksa…</span>
  </div>

  <div class="form-grid">
    <div>
      <label for="sig-file">Unggah gambar TTD (PNG/JPG/WEBP, maks 3 MB)</label>
      <input type="file" id="sig-file" name="signature_file" accept="image/png,image/jpeg,image/webp">
      <p class="small muted">Pilih berkas untuk mengganti tanda tangan, atau gambar pada kanvas di sebelah kanan.</p>
    </div>
    <div>
      <label>Tanda tangan tersimpan</label>
      <div style="border:1px dashed var(--border-soft);border-radius:12px;padding:8px;min-height:86px;text-align:center;background:#fff;">
        <img id="sig-preview" alt="Pratinjau TTD tersimpan" style="max-height:70px;max-width:100%;display:none;">
        <span id="sig-preview-empty" class="small muted">Belum ada TTD tersimpan.</span>
      </div>
    </div>
  </div>

  <form method="post" action="/teacher/signature" enctype="multipart/form-data" id="sig-form" class="form-grid" style="margin-top:14px;">
    @csrf
    <div style="grid-column:1 / -1;">
      <label for="sig-canvas">Gambar di kanvas</label>
      <canvas id="sig-canvas" width="560" height="190" style="width:100%;max-width:560px;height:190px;border:1px solid var(--border-soft);border-radius:12px;background:#fff;touch-action:none;cursor:crosshair;"></canvas>
      <input type="hidden" name="signature_data" id="sig-data">
      <div class="inline-actions" style="margin-top:8px;">
        <button type="button" class="btn btn-light btn-sm" id="sig-clear">Bersihkan kanvas</button>
        <button type="submit" class="btn btn-primary btn-sm" id="sig-save">Simpan TTD</button>
      </div>
      <p class="small muted" id="sig-hint">Belum ada goresan. Gambar tanda tangan Anda, lalu tekan <b>Simpan TTD</b>.</p>
    </div>
  </form>

  <p class="small muted">Format pada dokumen cetak: <b>{{ $sigCity ?? 'Kota sekolah' }}, {tanggal}</b> &rarr; gambar TTD &rarr; <b>{{ auth()->user()->full_name }}</b> &rarr; <b>NIP : {{ auth()->user()->identifier ?? '-' }}</b>.</p>
</div>

@push('scripts')
<script>
(function () {
  var canvas = document.getElementById('sig-canvas');
  if (!canvas) return;
  var ctx = canvas.getContext('2d');
  var drawing = false;
  var hasStroke = false;
  var dataInput = document.getElementById('sig-data');
  var statusEl = document.getElementById('sig-status');
  var preview = document.getElementById('sig-preview');
  var previewEmpty = document.getElementById('sig-preview-empty');
  var hint = document.getElementById('sig-hint');
  var fileInput = document.getElementById('sig-file');
  var form = document.getElementById('sig-form');

  function pos(event) {
    var rect = canvas.getBoundingClientRect();
    var source = event.touches ? event.touches[0] : event;
    return {
      x: (source.clientX - rect.left) * (canvas.width / rect.width),
      y: (source.clientY - rect.top) * (canvas.height / rect.height)
    };
  }

  function start(event) {
    drawing = true;
    hasStroke = true;
    var p = pos(event);
    ctx.beginPath();
    ctx.moveTo(p.x, p.y);
    ctx.strokeStyle = '#111827';
    ctx.lineWidth = 2.6;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    event.preventDefault();
  }

  function move(event) {
    if (!drawing) return;
    var p = pos(event);
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    event.preventDefault();
  }

  function end() {
    if (drawing && hasStroke) {
      dataInput.value = canvas.toDataURL('image/png');
      hint.textContent = 'Goresan terdeteksi. Tekan Simpan TTD untuk menyimpan.';
    }
    drawing = false;
  }

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', move);
  window.addEventListener('mouseup', end);
  canvas.addEventListener('touchstart', start, { passive: false });
  canvas.addEventListener('touchmove', move, { passive: false });
  canvas.addEventListener('touchend', end);

  document.getElementById('sig-clear').addEventListener('click', function () {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    dataInput.value = '';
    hasStroke = false;
    hint.textContent = 'Kanvas dibersihkan. Gambar tanda tangan Anda, lalu tekan Simpan TTD.';
  });

  // Pilih file => reset kanvas agar file yang menang
  fileInput.addEventListener('change', function () {
    if (fileInput.files && fileInput.files[0]) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      dataInput.value = '';
      hasStroke = false;
      hint.textContent = 'Berkas dipilih: ' + fileInput.files[0].name + '. Tekan Simpan TTD.';
    }
  });

  form.addEventListener('submit', function (event) {
    var hasFile = fileInput.files && fileInput.files.length > 0;
    if (!hasFile && !dataInput.value) {
      event.preventDefault();
      hint.innerHTML = '<b>Belum ada tanda tangan.</b> Gambar pada kanvas atau unggah gambar terlebih dahulu.';
      hint.style.color = '#B91C1C';
      return;
    }
    hint.style.color = '';
    hint.textContent = 'Menyimpan TTD…';
  });

  // Muat pratinjau TTD tersimpan
  fetch('/teacher/signature', { credentials: 'same-origin' })
    .then(function (res) {
      if (!res.ok) throw new Error('empty');
      return res.blob();
    })
    .then(function (blob) {
      var url = URL.createObjectURL(blob);
      preview.src = url;
      preview.style.display = 'inline-block';
      previewEmpty.style.display = 'none';
      statusEl.textContent = 'TTD tersimpan';
      statusEl.className = 'pill pill-green';
    })
    .catch(function () {
      preview.style.display = 'none';
      previewEmpty.style.display = 'inline';
      statusEl.textContent = 'Belum diatur';
      statusEl.className = 'pill pill-amber';
    });
})();
</script>
@endpush
