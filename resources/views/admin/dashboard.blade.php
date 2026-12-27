@extends('layouts.app')
@section('title', 'Dashboard Admin')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Dashboard Admin</h1>
      <div class="sub">Ringkasan operasional MI Al-Mustawa per {{ \Carbon\Carbon::parse($today)->translatedFormat('d M Y') }}</div>
    </div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="row" style="flex:1; justify-content:flex-end; min-width:240px">
      <div class="search-wrap">
        <label for="dash-q" class="sr-only">Cari pengumuman atau ekskul</label>
        <input id="dash-q" type="search" name="q" value="{{ $q }}" placeholder="Cari cepat ekskul atau pengumuman tayang...">
      </div>
      <button type="submit" class="btn sm">Cari</button>
      <a href="{{ route('admin.jadwal.index') }}" class="btn pri">Kelola Jadwal</a>
    </form>
  </div>
</div>

<div class="grid">
  <a href="{{ route('admin.kelas-siswa.index') }}" class="stat-card">
    <div class="stat-top"><span class="lbl">Total Kelas</span></div>
    <div class="val">{{ $stats['kelas'] }}</div>
    <div class="meta">Tingkat 1 sampai 6 (Arafah & Badar)</div>
  </a>
  <a href="{{ route('admin.rekap.index') }}" class="stat-card c-info">
    <div class="stat-top"><span class="lbl">Total Siswa</span></div>
    <div class="val">{{ $stats['siswa'] }}</div>
    <div class="meta">{{ $stats['absen_siswa_today'] }} absen terisi hari ini</div>
  </a>
  <a href="{{ route('admin.guru.index') }}" class="stat-card c-ok">
    <div class="stat-top"><span class="lbl">Guru & Pembina</span></div>
    <div class="val">{{ $stats['guru'] }}</div>
    <div class="meta">{{ $stats['guru_hadir_today'] }} hadir, {{ $stats['guru_rangkap'] }} rangkap ekskul</div>
  </a>
  <a href="{{ route('admin.ekskul.index') }}" class="stat-card c-pur">
    <div class="stat-top"><span class="lbl">Ekstrakurikuler</span></div>
    <div class="val">{{ $stats['ekskul'] }}</div>
    <div class="meta">Jadwal dan pembina terintegrasi</div>
  </a>
  <a href="{{ route('admin.jadwal.index') }}" class="stat-card c-warn">
    <div class="stat-top"><span class="lbl">Jadwal Tayang</span></div>
    <div class="val">{{ $stats['jadwal_live'] }}</div>
    <div class="meta">{{ $stats['jadwal_exp'] }} jadwal auto-kadaluarsa</div>
  </a>
</div>

<div class="grid-2">
  <div class="card">
    <div class="kc-head" style="margin-bottom:8px">
      <div>
        <h2>Tren Kehadiran Siswa (5 Hari Terakhir)</h2>
        <div class="sub">Persentase kehadiran seluruh kelas per hari</div>
      </div>
      <a href="{{ route('admin.rekap.index') }}" class="btn xs soft">Lihat Rekap</a>
    </div>
    @if ($trend->isEmpty())
      <div class="empty">Belum ada data absensi siswa. Data tren muncul setelah guru menyimpan absensi harian.</div>
    @else
      <div class="chart-bars" role="img" aria-label="Grafik batang persentase kehadiran siswa 5 hari terakhir">
        @foreach ($trend as $t)
          <div class="cbar-col" title="{{ $t['label'] }}: {{ $t['hadir'] }}/{{ $t['total'] }} hadir ({{ $t['pct'] }}%)">
            <div class="cbar-val">{{ $t['pct'] }}%</div>
            <div class="cbar-track">
              <div class="cbar-fill" style="height:{{ max(4, $t['pct']) }}%"></div>
            </div>
            <div class="cbar-lbl">{{ $t['label'] }}</div>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <div class="card">
    <div class="kc-head" style="margin-bottom:8px">
      <div>
        <h2>Informasi Sedang Tayang</h2>
        <div class="sub">Tersaring otomatis sesuai tanggal aktif</div>
      </div>
      <a href="{{ route('admin.informasi.index') }}" class="btn xs soft">Kelola</a>
    </div>
    @forelse ($infoLive as $inf)
      @php
        $badgeCls = match($inf->jenis) {
            'Libur Nasional', 'Libur Sekolah' => 'b-bad',
            'Kegiatan Sekolah' => 'b-warn',
            'Info Ekskul' => 'b-pur',
            default => 'b-ok',
        };
      @endphp
      <div style="padding:8px 0; border-bottom:1px solid var(--bd)">
        <span class="badge {{ $badgeCls }}">{{ $inf->jenis }}</span>
        <b>{{ $inf->judul }}</b>
        <div class="sub">{{ $inf->tanggal_mulai->format('d M Y') }} : {{ Str::limit($inf->isi, 110) }}</div>
      </div>
    @empty
      <div class="empty">Tidak ada informasi aktif yang cocok dengan pencarian Anda.</div>
    @endforelse
  </div>
</div>

<div class="card">
  <div class="kc-head" style="margin-bottom:10px">
    <div>
      <h2>Ringkasan Ekstrakurikuler Aktif</h2>
      <div class="sub">Daftar ekskul beserta jadwal, pembina, dan keterisian kuota</div>
    </div>
    <a href="{{ route('admin.ekskul.index') }}" class="btn xs soft">Kelola Ekskul</a>
  </div>
  @if ($ekskulList->isEmpty())
    <div class="empty">Tidak ada ekstrakurikuler yang cocok.</div>
  @else
    <div class="tw">
      <table>
        <thead>
          <tr><th>Ekskul</th><th>Jadwal</th><th>Lokasi</th><th>Pembina</th><th>Peserta</th></tr>
        </thead>
        <tbody>
          @foreach ($ekskulList as $e)
            <tr>
              <td><b>{{ $e->nama }}</b></td>
              <td>{{ $e->hari }}, {{ $e->rentang_jam }}</td>
              <td>{{ $e->lokasi }}</td>
              <td>{{ $e->pembina?->nama ?? '-' }}</td>
              <td><span class="badge b-pur">{{ $e->anggota_count }} / {{ $e->kuota }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
