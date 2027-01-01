@extends('layouts.app')
@section('title', 'Penerimaan Pendaftaran ALP')
@section('content')
<div class="page-heading"><div><div class="eyebrow">PENDAFTARAN ALP</div><h1>Penerimaan Pendaftaran</h1><p>Daftar permohonan menunggu persetujuan sesuai izin role penerima.</p></div></div>
<div class="panel">
  <div class="table-wrap"><table class="table"><thead><tr><th>Jenis</th><th>Nama</th><th>Identitas</th><th>Email</th><th>Jenjang / Tipe / Jurusan</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
  @forelse($requests as $registration)
    @php($payload = json_decode((string) $registration->payload, true) ?: [])
    <tr>
      <td>{{ $types[$registration->account_type] ?? $registration->account_type }}</td>
      <td>{{ $registration->full_name }}</td>
      <td>{{ $registration->identifier ?: '-' }}</td>
      <td>{{ $registration->email ?: '-' }}</td>
      <td>
        @if($registration->account_type === 'siswa')
          {{ $payload['school_level'] ?? '-' }} /
          {{ ucfirst($payload['class_type'] ?? '-') }} /
          {{ $payload['major'] ?? '-' }}
        @else
          -
        @endif
      </td>
      <td>{{ $registration->created_at }}</td>
      <td>
        <form method="post" action="{{ route('admin.alp-registration.approve', $registration->id) }}" class="registration-review-form">
          @csrf
          @if($registration->account_type === 'siswa')
            <label>Kelas aktual
              <select name="class_id" required>
                <option value="">-- Pilih kelas --</option>
                @foreach($classes as $class)
                  @if(($payload['school_level'] ?? '') === '' || $class->level_code === ($payload['school_level'] ?? ''))
                    <option value="{{ $class->id }}">{{ $class->level_code }} - {{ $class->name }} ({{ $class->year_name }})</option>
                  @endif
                @endforeach
              </select>
            </label>
          @endif
          <button class="btn btn-primary btn-sm">Setujui</button>
        </form>
        <form method="post" action="{{ route('admin.alp-registration.reject', $registration->id) }}" style="display:inline">@csrf<input type="text" name="review_note" placeholder="Catatan penolakan"><button class="btn btn-light btn-sm">Tolak</button></form>
      </td>
    </tr>
  @empty
    <tr><td colspan="7" class="empty-cell">Tidak ada permohonan menunggu.</td></tr>
  @endforelse
  </tbody></table></div>
  {{ $requests->links() }}
</div>
<style>
.registration-review-form{display:flex;align-items:flex-end;gap:8px;flex-wrap:wrap;margin-bottom:8px}
.registration-review-form label{display:grid;gap:4px;margin:0;font-size:12px}
.registration-review-form select{min-width:210px;margin:0;padding:8px 10px}
</style>
@endsection
