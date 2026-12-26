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
  @endforeach
@endif
@endsection
