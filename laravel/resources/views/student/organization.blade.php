@extends('layouts.app')
@section('title', 'Organisasi Saya')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">PORTAL SISWA &middot; ORGANISASI</div>
    <h1>Pemilihan &amp; Pencalonan Saya</h1>
    <p>Pemilihan pengurus kelas Anda dan status pencalonan/suara Anda.</p>
  </div>
</div>

<section class="panel" aria-labelledby="school-organizations-heading">
  <div class="panel-head"><div><h2 id="school-organizations-heading">Organisasi sekolah</h2><p>Pilih organisasi yang Anda minati. Pendaftaran menunggu persetujuan admin.</p></div></div>
  <div class="table-wrap"><table class="table">
    <caption>Daftar organisasi sekolah dan status pendaftaran Anda</caption>
    <thead><tr><th scope="col">Organisasi</th><th scope="col">Deskripsi</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse($schoolOrganizations as $organization)
      <tr>
        <td>{{ $organization->name }}</td><td>{{ $organization->description ?? '-' }}</td>
        <td>{{ $organization->membership_status === 'active' ? 'Terdaftar' : ($organization->membership_status === 'pending' ? 'Menunggu persetujuan' : ($organization->membership_status === 'rejected' ? 'Ditolak' : 'Belum mendaftar')) }}</td>
        <td>
          @if(!in_array($organization->membership_status, ['active', 'pending'], true))
            <form method="post" action="/student/organization/enrollments">@csrf
              <input type="hidden" name="organization_id" value="{{ $organization->id }}">
              <textarea name="join_reason" rows="2" maxlength="1000" placeholder="Alasan bergabung (opsional)"></textarea>
              <button class="btn btn-primary btn-xs" type="submit">{{ $organization->membership_status === 'rejected' ? 'Ajukan lagi' : 'Daftar' }}</button>
            </form>
          @else
            -
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="4" class="empty-cell">Belum ada organisasi yang dibuka untuk pendaftaran.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>

@if(count($elections) === 0)
  <div class="panel">
    <div class="panel-head"><div><h2>Tidak ada pemilihan</h2><p>Belum ada pemilihan untuk kelas Anda.</p></div></div>
  </div>
@else
  @foreach($elections as $item)
    <div class="panel">
      <div class="panel-head"><div><h2>{{ $item['election']->title }}</h2><p>Status: <span class="status {{ $item['election']->status === 'active' ? 'status-on' : 'status-off' }}">{{ $item['election']->status }}</span></p></div></div>
      <div class="table-wrap"><table class="table"><thead><tr><th>Posisi</th><th>Nominasi</th><th>Suara</th><th>Aksi Saya</th></tr></thead><tbody>
        @foreach($item['positions'] as $p)
          <tr>
            <td>{{ $p['name'] }} <span class="mono">{{ $p['code'] }}</span></td>
            <td>{{ $p['nominations'] }}</td>
            <td>{{ $p['votes'] }}</td>
            <td>
              @if(in_array($p['position_id'], $item['my_nominations']))
                <span class="pill pill-blue">Sudah mencalon</span>
              @else
                <span class="pill pill-green">Belum mencalon</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody></table></div>
    </div>

    @if($item['election']->status === 'active')
      @php
        $canVote = (! $item['election']->voting_end || now()->lessThan($item['election']->voting_end)) && (! $item['election']->voting_start || now()->greaterThan($item['election']->voting_start));
      @endphp
      @if($canVote)
        @foreach($item['positions'] as $p)
          <form method="post" action="/student/organization/elections/{{ $item['election']->id }}/vote" class="form-grid">@csrf
            <input type="hidden" name="position_id" value="{{ $p['position_id'] }}">
            <label>Pilih
              <select name="candidate_nomination_id" class="input-control">
                <option value="">(kosong)</option>
                @foreach($p['candidates'] ?? [] as $c)
                  <option value="{{ $c['id'] }}">{{ $c['name'] }}</option>
                @endforeach
              </select>
            </label>
            <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Kirim Suara</button></div>
          </form>
        @endforeach
      @endif
    @endif

    @php
      $nominationOpen = in_array($item['election']->status, ['scheduled', 'active'], true)
        && (! $item['election']->nomination_start || now()->greaterThanOrEqualTo($item['election']->nomination_start))
        && (! $item['election']->nomination_end || now()->lessThanOrEqualTo($item['election']->nomination_end));
    @endphp
    @if($nominationOpen)
      <details class="panel" style="margin-top:-6px;">
        <summary class="btn btn-light">Ajukan Pencalonan</summary>
        @foreach($item['positions'] as $p)
          @if(!in_array($p['position_id'], $item['my_nominations']))
            <form method="post" action="/student/organization/nominations" class="form-grid" style="margin-top:12px;">
              @csrf
              <input type="hidden" name="election_id" value="{{ $item['election']->id }}">
              <input type="hidden" name="position_id" value="{{ $p['position_id'] }}">
              <label>Posisi<input value="{{ $p['name'] }}" disabled></label>
              <label>Alasan mencalon<textarea name="reason" rows="2" maxlength="255"></textarea></label>
              <label>Visi<textarea name="vision" rows="3" maxlength="1000"></textarea></label>
              <label>Misi<textarea name="mission" rows="3" maxlength="1000"></textarea></label>
              <label>Program kerja<textarea name="work_program" rows="3" maxlength="1000"></textarea></label>
              <label class="check-label span-2"><input type="checkbox" name="consent" value="1" required> Saya menyetujui pencalonan ini.</label>
              <div class="form-actions"><button class="btn btn-primary">Kirim Pencalonan</button></div>
            </form>
          @endif
        @endforeach
      </details>
    @endif
  @endforeach
@endif
@endsection
