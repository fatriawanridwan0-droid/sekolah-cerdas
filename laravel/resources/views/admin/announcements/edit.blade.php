@extends('layouts.app')
@section('title', 'Edit Pengumuman')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KOMUNIKASI SEKOLAH</div><h1>Edit Pengumuman</h1><p>Perbarui judul, target, atau isi pengumuman. Perubahan langsung terlihat oleh penerima.</p></div></div>
<div class="panel"><form method="post" action="/admin/announcements/{{ $announcement->id }}/edit" class="form-stack">@csrf
<div class="form-grid">
<label>Judul<input name="title" maxlength="180" required value="{{ $announcement->title }}"></label>
<label>Target audiens<select name="audience"><option value="all" @selected($announcement->audience === 'all')>Semua pengguna</option><option value="students" @selected($announcement->audience === 'students')>Semua siswa</option><option value="teachers" @selected($announcement->audience === 'teachers')>Semua guru</option><option value="class" @selected($announcement->audience === 'class')>Satu kelas</option></select></label>
<label>Kelas (jika target satu kelas)<select name="class_id"><option value="">Pilih kelas</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) $announcement->class_id === (int) $c->id)>{{ $c->level_code }} &middot; {{ $c->name }}</option>@endforeach</select></label>
<label class="span-2">Isi pengumuman<textarea name="body" rows="6" required>{{ $announcement->body }}</textarea></label>
</div><div class="form-actions"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-ghost" href="/admin/announcements">Batal</a></div></form></div>
@endsection
