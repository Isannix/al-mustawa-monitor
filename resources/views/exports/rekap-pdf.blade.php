<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Rekap Kehadiran - MI Al-Mustawa</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
    h1 { font-size: 16px; margin: 0 0 4px; color: #0f766e; }
    .meta { font-size: 10px; color: #4b5563; margin-bottom: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
    th { background: #f1f5f9; font-weight: bold; }
    td.c, th.c { text-align: center; }
    .kpi { margin: 10px 0; font-size: 11px; }
  </style>
</head>
<body>
  <h1>MI Al-Mustawa: Laporan Rekap Kehadiran ({{ ucfirst($tab) }})</h1>
  <div class="meta">
    {{ $tab === 'siswa' ? 'Kelas: ' . ($selectedKelas?->nama_kelas ?? '-') . ' | ' : '' }}
    Periode: {{ $startDate }} s.d. {{ $endDate }} | Dicetak: {{ now()->format('d M Y H:i') }} WIB
  </div>

  <div class="kpi">
    <b>Ringkasan:</b> Rata-rata Hadir {{ $kpi['avg_pct'] }}% | Total Hadir: {{ $kpi['hadir'] }} | Izin: {{ $kpi['izin'] }} | Sakit: {{ $kpi['sakit'] }} | Alpa: {{ $kpi['alpa'] }}
  </div>

  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Nama</th>
        <th>Kode</th>
        <th>Keterangan</th>
        <th class="c">Hadir</th>
        <th class="c">Izin</th>
        <th class="c">Sakit</th>
        <th class="c">Alpa</th>
        <th class="c">%</th>
        <th>Catatan</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($items as $i => $it)
        <tr>
          <td class="c">{{ $i + 1 }}</td>
          <td><b>{{ $it['nama'] }}</b></td>
          <td>{{ $it['kode'] }}</td>
          <td>{{ $it['sub'] }}</td>
          <td class="c">{{ $it['counts']['Hadir'] }}</td>
          <td class="c">{{ $it['counts']['Izin'] }}</td>
          <td class="c">{{ $it['counts']['Sakit'] }}</td>
          <td class="c">{{ $it['counts']['Alpa'] }}</td>
          <td class="c"><b>{{ $it['pct'] }}%</b></td>
          <td>{{ implode(' | ', $it['notes']) ?: '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
