@extends('layouts.app')
@section('title', 'Buat password baru')
@section('content')
<section class="auth-wrap"><div class="auth-card"><div class="eyebrow">PASSWORD BARU</div><h1>Buat password baru</h1><p class="muted">Tautan hanya dapat dipakai sekali dan berlaku selama 30 menit.</p>
<form method="post" action="/reset-password/{{ $token }}" class="form-stack">@csrf
<label>Password baru<input type="password" name="password" minlength="10" required></label><label>Ulangi password<input type="password" name="password_confirm" minlength="10" required></label>
<button class="btn btn-primary btn-block">Simpan Password</button></form></div></section>
@endsection
