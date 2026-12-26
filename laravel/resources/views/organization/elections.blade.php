@extends('layouts.app')
@section('title', 'Pemilihan Organisasi')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">ORGANISASI &amp; TATA KELAS</div>
    <h1>Pemilihan Pengurus</h1>
    <p>Jadwalkan, tutup, dan sahkan hasil pemilihan per kelas.</p>
  </div>
</div>

{{-- Form buat pemilihan --}}
@if($canManage)
<div class="panel">
  <div class="panel-head"><div><h2>Buat Pemilihan</h2><p>Membuat pemilihan (draft/scheduled/active) untuk kelas.</p></div></div>
  <form method="post" action="/admin/organization/elections" class="form-grid">@csrf
    <label>Kelas
      <select name="class_id" class="input-control" required>
        @foreach(($classes ?? []) as $c)
          <option value="{{ $c->id }}">{{ $c->name }}</option>
        @endforeach
      </select>
    </label>
    <label>Judul
      <input type="text" name="title" maxlength="180" required>
    </label>
    <label>Mulai nominasi
      <input type="datetime-local" name="nomination_start">
    </label>
    <label>Akhir nominasi
      <input type="datetime-local" name="nomination_end">
    </label>
    <label>Mulai voting
      <input type="datetime-local" name="voting_start">
    </label>
    <label>Akhir voting
      <input type="datetime-local" name="voting_end">
    </label>
    <div class="form-actions align-end"><button class="btn btn-primary" type="submit">Buat</button></div>
  </form>
</div>
@endif

@if(count($elections) === 0)
  <div class="panel"><div class="panel-head"><div><h2>Tidak ada pemilihan</h2><p>Belum ada pemilihan.</p></div></div></div>
@else
  @foreach($elections as $item)
    @php $e = $item['election']; @endphp
    <div class="panel">
      <div class="panel-head"><div><h2>{{ $e->title }}</h2><p>Status: <span class="status {{ $e->status === 'active' ? 'status-on' : 'status-off' }}">{{ $e->status }}</span></p></div></div>
      <div class="table-wrap"><table class="table"><thead><tr><th>Posisi</th><th>Nominasi</th><th>Suara</th><th>Aksi Pengesahan</th></tr></thead><tbody>
        @foreach($item['positions'] as $p)
          <tr>
            <td>{{ $p['name'] }} <span class="mono">{{ $p['code'] }}</span></td>
            <td>{{ $p['nominations'] }}</td>
            <td>{{ $p['votes'] }}</td>
            <td>
              @if($canManage)
                <form method="post" action="/admin/organization/elections/{{ $e->id }}/approve" class="form-inline">@csrf
                  <input type="hidden" name="position_id" value="{{ $p['id'] }}">
                  <select name="decision" class="input-control">
                    <option value="top">Top</option>
                    <option value="override">Override</option>
                  </select>
                  @if(!empty($p['approved'] ?? []))
                    <select name="override_student_id" class="input-control">
                      @foreach($p['approved'] as $a)
                        <option value="{{ $a['student_id'] }}">{{ $a['name'] }}</option>
                      @endforeach
                    </select>
                    <input type="text" name="override_reason" maxlength="255" placeholder="Alasan override (wajib jika override)">
                  @endif
                  <button class="btn btn-primary btn-xs" type="submit">Sahkan</button>
                </form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody></table></div>
      @if($canManage)
        <div class="form-actions">
          @if(in_array($e->status, ['active', 'scheduled']))
            <form method="post" action="/admin/organization/elections/{{ $e->id }}/close" class="inline-form">@csrf<button class="btn btn-light btn-sm" type="submit">Tutup</button></form>
          @endif
          @if($e->status !== 'cancelled')
            <form method="post" action="/admin/organization/elections/{{ $e->id }}/cancel" class="inline-form">@csrf
              <input type="text" name="cancel_reason" placeholder="Alasan (wajib)">
              <button class="btn btn-ghost btn-sm" type="submit">Batalkan</button>
            </form>
          @endif
        </div>
      @endif
    </div>
  @endforeach
@endif
@endsection
