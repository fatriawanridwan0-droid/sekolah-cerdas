@extends('layouts.app')
@section('title', 'Pengumuman Sekolah')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KOMUNIKASI SEKOLAH</div><h1>Pengumuman</h1><p>Bagikan informasi kepada seluruh warga sekolah, guru, siswa, atau kelas tertentu.</p></div></div>
<div class="panel"><h2>Buat pengumuman</h2><form method="post" action="/admin/announcements" class="form-stack">@csrf
<div class="form-grid">
<label>Judul<input name="title" maxlength="180" required></label>
<label>Target audiens<select name="audience" id="audience"><option value="all">Semua pengguna</option><option value="students">Semua siswa</option><option value="teachers">Semua guru</option><option value="class">Satu kelas</option></select></label>
<label id="class-field" style="display:none">Kelas<select name="class_id"><option value="">Pilih kelas</option>@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
<label class="span-2">Isi pengumuman<textarea name="body" rows="4" required></textarea></label>
</div><button class="btn btn-primary">Publikasikan</button></form></div>
<div class="panel"><h2>Riwayat pengumuman</h2><div class="table-wrap"><table><thead><tr><th>Judul</th><th>Target</th><th>Kelas</th><th>Dibuat oleh</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
@forelse ($announcements as $a)
  <tr><td><b>{{ $a->title }}</b><small class="table-sub">{{ $a->body }}</small></td><td>{{ ['all' => 'Semua', 'students' => 'Siswa', 'teachers' => 'Guru', 'class' => 'Kelas'][$a->audience] ?? $a->audience }}</td><td>{{ $a->class_name ?? '-' }}</td><td>{{ $a->creator_name }}</td><td>{{ \Illuminate\Support\Carbon::parse($a->published_at)->format('d/m/Y H:i') }}</td>
  <td><div class="inline-actions"><a class="btn btn-light btn-xs" href="/admin/announcements/{{ $a->id }}/edit">Edit</a>
  <form method="post" action="/admin/announcements/{{ $a->id }}/delete" onsubmit="return confirm('Hapus pengumuman ini?')">@csrf<button class="btn btn-ghost btn-xs">Hapus</button></form></div></td></tr>
@empty
  <tr><td colspan="6" class="empty-cell">Belum ada pengumuman.</td></tr>
@endforelse
</tbody></table></div></div>
<script>const audience=document.getElementById('audience');const classField=document.getElementById('class-field');function updateClass(){classField.style.display=audience.value==='class'?'grid':'none'}audience.addEventListener('change',updateClass);updateClass();</script>
@endsection
