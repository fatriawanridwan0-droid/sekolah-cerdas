@extends('layouts.app')
@section('title', 'Operasional Organisasi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ORGANISASI SEKOLAH</div><h1>Operasional Organisasi</h1><p>Kelola program kerja, rapat, notulen, keputusan, dan keuangan dalam satu dashboard.</p></div></div>

<div class="panel">
  <form method="get" action="/admin/school-organizations/operations" class="form-grid" style="align-items:end;">
    <label>Organisasi
      <select name="organization_id" required>
        @foreach($organizations as $organization)
          <option value="{{ $organization->id }}" @selected((int)$organizationId === (int)$organization->id)>{{ $organization->name }}</option>
        @endforeach
      </select>
    </label>
    <div class="form-actions"><button class="btn btn-primary">Tampilkan</button></div>
  </form>
</div>

@if($organizationId)
<div class="panel">
  <h2>Ringkasan</h2>
  <div class="form-grid">
    <div><span class="muted">Anggota aktif</span><h2>{{ $members->count() }}</h2></div>
    <div><span class="muted">Program kerja</span><h2>{{ $programs->count() }}</h2></div>
    <div><span class="muted">Rapat</span><h2>{{ $meetings->count() }}</h2></div>
    <div><span class="muted">Saldo disetujui</span><h2>Rp {{ number_format($balance, 0, ',', '.') }}</h2></div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Program Kerja</h2><p>Program, penanggung jawab, tanggal, dan progres.</p></div></div>
  <form method="post" action="/admin/school-organizations/operations/programs" class="form-grid" style="margin-bottom:16px;">
    @csrf
    <input type="hidden" name="organization_id" value="{{ $organizationId }}">
    <label>Nama program<input name="title" maxlength="180" required></label>
    <label>PIC<select name="pic_user_id"><option value="">Pilih PIC</option>@foreach($members as $member)<option value="{{ $member->student_id }}">{{ $member->full_name }}</option>@endforeach</select></label>
    <label>Tanggal mulai<input type="date" name="start_date"></label>
    <label>Tanggal selesai<input type="date" name="end_date"></label>
    <label class="span-2">Deskripsi<textarea name="description" rows="3" maxlength="3000"></textarea></label>
    <div class="form-actions"><button class="btn btn-primary">Tambah Program</button></div>
  </form>
  <div class="table-wrap"><table class="table"><thead><tr><th>Program</th><th>PIC</th><th>Periode</th><th>Progres</th><th>Status</th></tr></thead><tbody>
    @forelse($programs as $program)
      <tr>
        <td><b>{{ $program->title }}</b><div class="table-sub">{{ $program->description ?: '-' }}</div></td>
        <td>{{ $program->pic_name ?: '-' }}</td>
        <td>{{ $program->start_date ?: '-' }} s/d {{ $program->end_date ?: '-' }}</td>
        <td>
          <form method="post" action="/admin/school-organizations/operations/programs/{{ $program->id }}">
            @csrf
            <input type="number" name="progress" min="0" max="100" value="{{ $program->progress }}" style="width:80px;">
            <select name="status">
              @foreach(['planned','in_progress','completed','cancelled'] as $status)
                <option value="{{ $status }}" @selected($program->status === $status)>{{ $status }}</option>
              @endforeach
            </select>
            <button class="btn btn-light btn-xs">Simpan</button>
          </form>
        </td>
        <td>{{ $program->status }}</td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty-cell">Belum ada program kerja.</td></tr>
    @endforelse
  </tbody></table></div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Rapat dan Notulen</h2><p>Jadwal rapat, agenda, hasil rapat, dan tindak lanjut.</p></div></div>
  <form method="post" action="/admin/school-organizations/operations/meetings" class="form-grid" style="margin-bottom:16px;">
    @csrf
    <input type="hidden" name="organization_id" value="{{ $organizationId }}">
    <label>Judul rapat<input name="title" maxlength="180" required></label>
    <label>Mulai<input type="datetime-local" name="starts_at" required></label>
    <label>Selesai<input type="datetime-local" name="ends_at"></label>
    <label>Lokasi<input name="location" maxlength="255"></label>
    <label class="span-2">Agenda<textarea name="agenda" rows="3" maxlength="5000"></textarea></label>
    <div class="form-actions"><button class="btn btn-primary">Jadwalkan Rapat</button></div>
  </form>
  <div class="table-wrap"><table class="table"><thead><tr><th>Rapat</th><th>Waktu</th><th>Status</th><th>Notulen</th><th>Aksi</th></tr></thead><tbody>
    @forelse($meetings as $meeting)
      <tr>
        <td><b>{{ $meeting->title }}</b><div class="table-sub">{{ $meeting->location ?: '-' }}</div></td>
        <td>{{ $meeting->starts_at }}</td>
        <td>{{ $meeting->status }}</td>
        <td>{{ \Illuminate\Support\Str::limit($meeting->minutes ?? '-', 80) }}</td>
        <td>
          <form method="post" action="/admin/school-organizations/operations/meetings/{{ $meeting->id }}">
            @csrf
            <input type="hidden" name="status" value="completed">
            <textarea name="minutes" rows="3" maxlength="10000" placeholder="Notulen rapat">{{ $meeting->minutes }}</textarea>
            <button class="btn btn-light btn-xs" type="submit">Simpan Notulen</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty-cell">Belum ada rapat.</td></tr>
    @endforelse
  </tbody></table></div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Keuangan Organisasi</h2><p>Pemasukan dan pengeluaran menunggu persetujuan sebelum dihitung ke saldo.</p></div></div>
  <form method="post" action="/admin/school-organizations/operations/finance" enctype="multipart/form-data" class="form-grid" style="margin-bottom:16px;">
    @csrf
    <input type="hidden" name="organization_id" value="{{ $organizationId }}">
    <label>Jenis<select name="transaction_type"><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select></label>
    <label>Kategori<input name="category" maxlength="80" required></label>
    <label>Judul<input name="title" maxlength="180" required></label>
    <label>Jumlah<input type="number" name="amount" min="0.01" step="0.01" required></label>
    <label>Tanggal<input type="date" name="transaction_date" value="{{ now()->toDateString() }}" required></label>
    <label>Bukti<input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf"></label>
    <label class="span-2">Keterangan<textarea name="description" rows="2" maxlength="3000"></textarea></label>
    <div class="form-actions"><button class="btn btn-primary">Simpan Draft</button></div>
  </form>
  <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Kategori / Judul</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($finance as $item)
      <tr><td>{{ $item->transaction_date }}</td><td>{{ $item->transaction_type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td><td><b>{{ $item->title }}</b><div class="table-sub">{{ $item->category }}</div></td><td>Rp {{ number_format($item->amount, 0, ',', '.') }}</td><td>{{ $item->status }}</td><td>@if($item->status === 'draft')<form method="post" action="/admin/school-organizations/operations/finance/{{ $item->id }}/approve">@csrf<button class="btn btn-light btn-xs">Setujui</button></form>@else-@endif</td></tr>
    @empty
      <tr><td colspan="6" class="empty-cell">Belum ada transaksi.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@else
<div class="panel"><div class="empty-state">Belum ada organisasi aktif.</div></div>
@endif
@endsection
