<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Daftar Kelas {{ $school->nama_sekolah ?? '' }}</title>
<style>
  body { font-family: "Segoe UI", Arial, sans-serif; font-size: 12px; color: #111827; margin: 0; padding: 20px; }
  .kop { text-align:center; border-bottom:2px solid #111827; padding-bottom:10px; margin-bottom:14px; }
  .kop img { max-height:90px; max-width:100%; display:block; margin:0 auto 6px; }
  .kop h1 { font-size:15px; margin:0; text-transform:uppercase; letter-spacing:.04em; }
  .kop p { margin:2px 0 0; font-size:11px; color:#475569; }
  .meta { margin-bottom:12px; font-size:11.5px; }
  table { width:100%; border-collapse:collapse; }
  th, td { border:1px solid #94A3B8; padding:6px 8px; text-align:left; }
  th { background:#F1F5F9; font-size:11px; text-transform:uppercase; }
  td.num { text-align:center; width:40px; }
  .sign { margin-top:34px; text-align:right; width:100%; }
  .sign div { display:inline-block; text-align:center; }
  .sign .name { font-weight:700; text-decoration:underline; }
</style>
</head>
<body>
@if($kopUrl)
  @if($forPdf)
    <img src="{{ $kopPath }}" alt="Kop Surat" style="max-height:90px;max-width:100%;display:block;margin:0 auto 6px;">
  @else
    <img src="{{ $kopPath }}" alt="Kop Surat" style="max-height:90px;">
  @endif
@endif
<div class="kop">
  <h1>{{ $school->nama_sekolah ?? 'Sekolah' }}</h1>
  <p>{{ $school->lokasi ?? '' }} · Kop surat level: {{ $kopLevel }}</p>
</div>

<div class="meta">Daftar Kelas &middot; Dicetak {{ $dateLabel }} &middot; Total {{ count($rows) }} kelas</div>

<table>
  <thead><tr><th class="num">No</th><th>Jenjang</th><th>Kelas</th><th>Tahun Ajaran</th><th>Wali Kelas</th></tr></thead>
  <tbody>
    @forelse($rows as $i => $r)
      <tr><td class="num">{{ $i + 1 }}</td><td>{{ $r->level_code }}</td><td><b>{{ $r->class_name }}</b></td><td>{{ $r->year_name }}</td><td>{{ $r->homeroom_teacher ?: '-' }}</td></tr>
    @empty
      <tr><td colspan="5" style="text-align:center;">Belum ada kelas.</td></tr>
    @endforelse
  </tbody>
</table>

<div class="sign">
  <div>{{ $school->lokasi ?? '-' }}, {{ $dateLabel }}<br><br><br>
    <span class="name">Administrator</span><br>NIP : {{ \App\Support\DocSign::nipOf(auth()->user()) }}
  </div>
</div>
</body>
</html>
