@extends('layouts.app')
@section('title', 'Kenaikan Kelas')
@section('content')
<div class="page-heading"><div><div class="eyebrow">AKHIR TAHUN AJARAN</div><h1>Kenaikan Kelas</h1><p>Petakan kelas tahun asal ke tahun tujuan, siapkan kelas tujuan, lalu jalankan. Data siswa yang ditandai "tinggal kelas" tidak dipindahkan.</p></div></div>
@if ($years->isEmpty())
  <div class="panel empty-state">Belum ada tahun ajaran. Buat dulu di menu Tahun Ajaran.</div>
@else
<div class="panel"><form method="get" action="/admin/promotion" class="toolbar-form">
  <label>Tahun asal<select name="source_year_id">@foreach ($years as $y)<option value="{{ $y->id }}" @selected((int) $sourceYearId === (int) $y->id)>{{ $y->name }}{{ $y->is_active ? ' (Aktif)' : '' }}</option>@endforeach</select></label>
  <label>Tahun tujuan<select name="target_year_id">@foreach ($years as $y)<option value="{{ $y->id }}" @selected((int) $targetYearId === (int) $y->id)>{{ $y->name }}{{ $y->is_active ? ' (Aktif)' : '' }}</option>@endforeach</select></label>
  <button class="btn btn-light">Tampilkan</button>
</form></div>

<div class="panel">
  <div class="panel-head"><div><h2>1. Siapkan kelas tujuan (rollover)</h2><p>Membuat kelas tingkat berikutnya di tahun tujuan untuk setiap kelas asal (contoh 5A &rarr; 6A). Kelas yang sudah ada dilewati.</p></div></div>
  <form method="post" action="/admin/promotion/rollover">@csrf
    <input type="hidden" name="source_year_id" value="{{ $sourceYearId }}"><input type="hidden" name="target_year_id" value="{{ $targetYearId }}">
    <button class="btn btn-light">Buat kelas tujuan yang belum ada</button>
  </form>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>2. Petakan kelas dan jalankan</h2><p>Saran kelas tujuan sudah diisi otomatis (tingkat +1, rombel sama). Ubah bila perlu. Kosongkan bila kelas tidak diproses.</p></div></div>
  <form method="post" action="/admin/promotion" onsubmit="return confirm('Jalankan kenaikan kelas? Siswa akan dipindahkan ke kelas tujuan.')">@csrf
    <input type="hidden" name="source_year_id" value="{{ $sourceYearId }}"><input type="hidden" name="target_year_id" value="{{ $targetYearId }}">
    <div class="table-wrap"><table><thead><tr><th>Kelas asal</th><th>Siswa</th><th>Kelas tujuan</th><th>Tinggal kelas</th></tr></thead><tbody>
    @forelse ($sourceClasses as $c)
      <tr>
        <td><b>{{ $c->level_code }} {{ $c->name }}</b></td>
        <td>{{ $c->student_count }}</td>
        <td><select name="target[{{ $c->id }}]"><option value="">- tidak diproses -</option>@foreach ($targetClasses as $t)<option value="{{ $t->id }}" @selected((int) ($suggested[$c->id] ?? 0) === (int) $t->id)>{{ $t->level_code }} {{ $t->name }}</option>@endforeach</select></td>
        <td>
          @php($students = $studentsByClass->get($c->id, collect()))
          @if ($students->isEmpty())
            <span class="muted small">-</span>
          @else
            <details><summary class="btn btn-ghost btn-xs">Pilih siswa tinggal kelas</summary>
              <select name="retain[{{ $c->id }}][]" multiple size="6">
                @foreach ($students as $s)<option value="{{ $s->id }}">{{ $s->identifier }} - {{ $s->full_name }}</option>@endforeach
              </select>
            </details>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="4" class="empty-cell">Tidak ada kelas pada tahun asal.</td></tr>
    @endforelse
    </tbody></table></div>
    <div class="form-actions"><button class="btn btn-primary">Jalankan Kenaikan Kelas</button><span class="muted small">Tahun asal tidak dihapus; hanya kelas siswa yang dipindahkan.</span></div>
  </form>
</div>
@endif
@endsection
