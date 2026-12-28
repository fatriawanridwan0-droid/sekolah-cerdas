<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View></w:WordDocument></xml><![endif]-->
<title>Jadwal Piket {{ $class->name }}</title>
<style>
  body { font-family: Calibri, Arial, sans-serif; font-size: 12px; color: #111827; }
  h1 { font-size: 16px; margin: 0 0 6px; }
  table.meta { border-collapse: collapse; margin-bottom: 14px; }
  table.meta td { padding: 2px 8px 2px 0; vertical-align: top; }
  table.meta td.label { font-weight: bold; width: 150px; }
  table.data { border-collapse: collapse; width: 100%; }
  table.data th, table.data td { border: 1px solid #475569; padding: 5px 7px; text-align: left; }
  table.data th { background: #E2E8F0; font-weight: bold; }
  table.data td.num, table.data td.st { text-align: center; }
  .sign-table { border-collapse: collapse; width: 100%; margin-top: 28px; }
  .sign-table td { border: 0; vertical-align: top; }
  .sign-block { text-align: center; }
  .sign-img { height: 70px; }
  .sign-name { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>

<h1>LAPORAN JADWAL PIKET</h1>
<table class="meta">
  <tr><td class="label">Kelas</td><td>: {{ $class->name }}</td></tr>
  @if($activeSchedule)
  <tr><td class="label">Diterbitkan</td><td>: {{ $activeSchedule['schedule']->created_at }}</td></tr>
  @endif
</table>

<table class="data">
  <thead>
    <tr>
      <th class="num">No</th>
      <th>Hari</th>
      <th>Siswa piket</th>
      <th class="num">Jumlah</th>
    </tr>
  </thead>
  <tbody>
    @if($activeSchedule)
      @foreach($weekdayList as $day => $dayName)
        @php $dayStudents = $activeSchedule['days']->get($day, collect()); @endphp
        <tr>
          <td class="num">{{ $loop->index }}</td>
          <td>{{ $dayName }}</td>
          <td>{{ $dayStudents->map(fn ($s) => $s->full_name . ' (' . $s->identifier . ')')->implode(', ') ?: '-' }}</td>
          <td class="num">{{ $dayStudents->count() }}</td>
        </tr>
      @endforeach
    @else
      <tr><td colspan="4" style="text-align:center;">Belum ada jadwal piket yang diterbitkan untuk kelas ini.</td></tr>
    @endif
  </tbody>
</table>

<table class="sign-table">
  <tr>
    <td style="width:54%;"></td>
    <td>
      <div class="sign-block">
        <div>{{ $city }}, {{ $dateLabel }}</div>
        @if($signatureExcel)
          <img class="sign-img" src="{{ $signatureExcel }}" alt="TTD">
        @elseif($signature)
          <img class="sign-img" src="{{ $signature }}" alt="TTD">
        @else
          <div style="height:70px;line-height:70px;color:#94A3B8;">[ Tanda tangan belum diatur ]</div>
        @endif
        <div class="sign-name">{{ $wali->full_name ?? '-' }}</div>
        <div>NIP : {{ $nipLabel }}</div>
      </div>
    </td>
  </tr>
</table>

</body>
</html>
