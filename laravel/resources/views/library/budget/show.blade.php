@extends('layouts.app')
@section('title', 'Detail Usulan Anggaran')
@section('content')
@php($u = auth()->user())
@php($canEditProposal = $proposal->status === 'pending' && ((int) $proposal->proposed_by === (int) $u->id || \Illuminate\Support\Facades\Gate::forUser($u)->allows('library.budget.reject')))
<div class="page-heading">
  <div>
    <div class="eyebrow">PERPUSTAKAAN &middot; ANGGARAN</div>
    <h1>{{ $proposal->title }}</h1>
    <p>Usulan anggaran &middot; {{ ['buku_baru' => 'Buku Baru', 'penggantian' => 'Penggantian', 'nonaktifan' => 'Nonaktifan', 'sarana' => 'Sarana'][$proposal->proposal_type] ?? $proposal->proposal_type }}</p>
  </div>
  <div class="inline-actions" style="margin-top:0;">
    <a class="btn btn-light btn-sm" href="{{ route('library.budget.index') }}">Kembali ke daftar</a>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Informasi Usulan</h2>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th style="width:40%;">Status</th><td>
            <span class="status {{ $proposal->status === 'approved' ? 'status-success' : ($proposal->status === 'rejected' ? 'status-danger' : 'status-pending') }}">
              {{ ['pending' => 'Pending', 'verified' => 'Terverifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$proposal->status] ?? $proposal->status }}
            </span>
          </td></tr>
          <tr><th>Nominal</th><td><b>Rp {{ number_format((float) $proposal->amount, 0, ',', '.') }}</b></td></tr>
          <tr><th>Pengusul</th><td>{{ $proposal->proposedBy?->full_name ?? '-' }}</td></tr>
          <tr><th>Dibuat</th><td>{{ $proposal->created_at?->format('d M Y H:i') ?? '-' }}</td></tr>
          <tr><th>Verifikasi</th><td>
            @if ($proposal->verified_by)
              {{ $proposal->verifiedBy?->full_name ?? '-' }} &middot; {{ $proposal->verified_at?->format('d M Y H:i') }}
            @else
              -
            @endif
          </td></tr>
          <tr><th>Persetujuan</th><td>
            @if ($proposal->approved_by)
              {{ $proposal->approvedBy?->full_name ?? '-' }} &middot; {{ $proposal->approved_at?->format('d M Y H:i') }}
            @else
              -
            @endif
          </td></tr>
          <tr><th>Catatan</th><td>{{ $proposal->approval_note ?: '-' }}</td></tr>
          @if ($proposal->description)
            <tr><th>Deskripsi</th><td>{{ $proposal->description }}</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2>Tindakan</h2>
    @if ($canVerify)
      <form method="post" action="{{ route('library.budget.verify', $proposal) }}" class="form-stack">
        @csrf
        <label>Catatan verifikasi (opsional)
          <input type="text" name="notes" maxlength="1000" placeholder="Mis. sesuai rencana anggaran">
        </label>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit">Verifikasi Usulan</button>
        </div>
      </form>
    @endif
    @if ($canApprove)
      <form method="post" action="{{ route('library.budget.approve', $proposal) }}" class="form-stack">
        @csrf
        <label>Catatan persetujuan (opsional)
          <input type="text" name="notes" maxlength="1000">
        </label>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit" onclick="return confirm('Setujui usulan anggaran ini?')">Setujui Usulan</button>
        </div>
      </form>
    @endif
    @if ($canReject)
      <form method="post" action="{{ route('library.budget.reject', $proposal) }}" class="form-stack" onsubmit="return confirm('Tolak usulan anggaran ini?')">
        @csrf
        <label>Alasan penolakan
          <input type="text" name="notes" maxlength="1000" placeholder="Alasan penolakan">
        </label>
        <div class="form-actions">
          <button class="btn btn-danger" type="submit">Tolak Usulan</button>
        </div>
      </form>
    @endif
    @if (! $canVerify && ! $canApprove && ! $canReject)
      <p class="muted">Tidak ada tindakan yang tersedia untuk Anda pada status usulan ini.</p>
    @endif
  </div>
</div>

@if ($canEditProposal)
<div class="panel">
  <h2>Ubah Usulan (Pending)</h2>
  <form method="post" action="{{ route('library.budget.update', $proposal) }}" class="form-grid">
    @csrf @method('PUT')
    <label>Judul usulan
      <input type="text" name="title" value="{{ old('title', $proposal->title) }}" required maxlength="200">
    </label>
    <label>Jenis usulan
      <select name="proposal_type" required>
        @foreach (['buku_baru' => 'Buku Baru', 'penggantian' => 'Penggantian', 'nonaktifan' => 'Nonaktifan', 'sarana' => 'Sarana'] as $value => $label)
          <option value="{{ $value }}" @selected(old('proposal_type', $proposal->proposal_type) === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <label>Nominal (Rp)
      <input type="number" name="amount" min="1" step="1" value="{{ old('amount', (float) $proposal->amount) }}" required>
    </label>
    <label style="grid-column:1 / -1;">Deskripsi
      <textarea name="description" rows="3" maxlength="2000">{{ old('description', $proposal->description) }}</textarea>
    </label>
    <div class="form-actions">
      <button class="btn btn-light" type="submit">Simpan Perubahan</button>
    </div>
  </form>
</div>
@endif

<div class="panel">
  <h2>Transaksi Anggaran Terkait</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Jenis</th><th>Nominal</th><th>Status</th><th>Disetujui</th><th>Selesai</th><th>Keterangan</th><th>Aksi</th></tr></thead>
      <tbody>
      @forelse ($proposal->transactions as $trx)
        <tr>
          <td>{{ $trx->transaction_type }}</td>
          <td>Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}</td>
          <td><span class="status {{ $trx->status === 'completed' ? 'status-success' : 'status-pending' }}">{{ $trx->status }}</span></td>
          <td>{{ $trx->approved_at?->format('d M Y') ?? '-' }}</td>
          <td>{{ $trx->completed_at?->format('d M Y') ?? '-' }}</td>
          <td>{{ $trx->description ?: '-' }}</td>
          <td>
            @can('library.budget.realize')
              @if (in_array($trx->status, ['approved', 'verified'], true))
                <form method="post" action="{{ route('library.budget.realize', $trx) }}" onsubmit="return confirm('Tandai transaksi ini sudah direalisasikan?')">
                  @csrf
                  <button class="btn btn-primary btn-xs" type="submit">Realisasikan</button>
                </form>
              @else
                -
              @endif
            @else
              -
            @endcan
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="empty-cell">Belum ada transaksi.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
