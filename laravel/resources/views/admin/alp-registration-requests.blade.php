@extends('layouts.app')
@section('title', 'Penerimaan Pendaftaran ALP')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PENDAFTARAN ALP</div><h1>Penerimaan Pendaftaran</h1><p>Daftar permohonan menunggu persetujuan sesuai izin role penerima.</p></div></div>
<div class="panel">
  <div class="table-wrap"><table class="table"><thead><tr><th>Jenis</th><th>Nama</th><th>Identitas</th><th>Email</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
  @forelse($requests as $registration)
    <tr>
      <td>{{ $types[$registration->account_type] ?? $registration->account_type }}</td>
      <td>{{ $registration->full_name }}</td>
      <td>{{ $registration->identifier ?: '-' }}</td>
      <td>{{ $registration->email ?: '-' }}</td>
      <td>{{ $registration->created_at }}</td>
      <td>
        <form method="post" action="{{ route('admin.alp-registration.approve', $registration->id) }}" style="display:inline">@csrf<button class="btn btn-primary btn-sm">Setujui</button></form>
        <form method="post" action="{{ route('admin.alp-registration.reject', $registration->id) }}" style="display:inline">@csrf<input type="text" name="review_note" placeholder="Catatan penolakan"><button class="btn btn-light btn-sm">Tolak</button></form>
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="empty-cell">Tidak ada permohonan menunggu.</td></tr>
  @endforelse
  </tbody></table></div>
  {{ $requests->links() }}
</div>
@endsection
