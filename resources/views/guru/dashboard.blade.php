@extends('layouts.app')
@section('title', 'Dashboard Guru')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Selamat Datang, {{ $guru->nama }}</h1>
      <div class="sub">
        {{ $guru->waliKelas ? 'Wali Kelas ' . $guru->waliKelas->nama_kelas : 'Guru Mapel Lintas Kelas' }}
        | Mengajar: {{ $guru->mapel->pluck('nama')->implode(', ') ?: '-' }}
        @if ($guru->ekskulDibina->isNotEmpty())
          | Pembina: {{ $guru->ekskulDibina->pluck('nama')->implode(', ') }}
        @endif
      </div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('guru.dashboard') }}" class="row">
        <input type="hidden" name="kelas_id" value="{{ $activeKelas?->id }}">
        <div class="search-wrap">
          <label for="gd-q" class="sr-only">Cari jadwal hari ini</label>
          <input id="gd-q" type="search" name="q" value="{{ $q }}" placeholder="Cari jadwal hari ini...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <a href="{{ route('guru.kegiatan.index', ['kelas_id' => $activeKelas?->id]) }}" class="btn pri">Catat Kegiatan</a>
    </div>
  </div>
  @if (! $guru->wali_kelas_id && $accessibleKelas->count() > 1)
    <form method="GET" action="{{ route('guru.dashboard') }}" class="filter-row">
      <span class="filter-lbl">Kelas Aktif:</span>
      <label for="gd-kls" class="sr-only">Pilih kelas aktif</label>
      <select id="gd-kls" name="kelas_id" onchange="this.form.submit()">
        @foreach ($accessibleKelas as $k)
          <option value="{{ $k->id }}" @selected($k->id === $activeKelas?->id)>Kelas {{ $k->nama_kelas }}</option>
        @endforeach
      </select>
    </form>
  @endif
</div>

@if ($pendingIzin->isNotEmpty())
  <div class="alert-box">
    <div>
      <b>{{ $pendingIzin->count() }} Pemberitahuan Izin/Sakit Baru dari Wali Murid</b>
      <div class="sub">
        @foreach ($pendingIzin->take(3) as $pi)
          {{ $pi->siswa->nama }} ({{ $pi->jenis }}): "{{ $pi->alasan }}"{{ !$loop->last ? ' | ' : '' }}
        @endforeach
      </div>
    </div>
    <a href="{{ route('guru.absensi-siswa.index', ['kelas_id' => $activeKelas?->id]) }}" class="btn sm warn-b">Tinjau di Absensi</a>
  </div>
@endif

<div class="grid">
  <a href="{{ route('guru.absensi-siswa.index', ['kelas_id' => $activeKelas?->id]) }}" class="stat-card">
    <div class="stat-top"><span class="lbl">Siswa Kelas {{ $activeKelas?->nama_kelas }}</span></div>
    <div class="val">{{ $siswaKelas->count() }}</div>
    <div class="meta">Siswa aktif terdaftar</div>
  </a>
  <a href="{{ route('guru.absen-saya.index') }}" class="stat-card {{ $absenSaya ? 'c-ok' : 'c-warn' }}">
    <div class="stat-top"><span class="lbl">Absen Saya Hari Ini</span></div>
    <div class="val">{{ $absenSaya?->status ?? 'Belum' }}</div>
    <div class="meta">{{ $absenSaya ? 'Jam masuk ' . ($absenSaya->jam_masuk ? substr($absenSaya->jam_masuk, 0, 5) : '-') : 'Klik untuk absen masuk' }}</div>
  </a>
  <a href="{{ route('guru.absensi-siswa.index', ['kelas_id' => $activeKelas?->id]) }}" class="stat-card c-info">
    <div class="stat-top"><span class="lbl">Absensi Siswa Hari Ini</span></div>
    <div class="val">{{ $absensiSiswaToday->count() }} / {{ $siswaKelas->count() }}</div>
    <div class="meta">Tanggal {{ $today }}</div>
  </a>
  <a href="{{ route('guru.ekskul.index') }}" class="stat-card c-pur">
    <div class="stat-top"><span class="lbl">Ekskul Dibina</span></div>
    <div class="val">{{ $guru->ekskulDibina->count() }}</div>
    <div class="meta">{{ $guru->ekskulDibina->pluck('nama')->implode(', ') ?: 'Tidak merangkap ekskul' }}</div>
  </a>
</div>

<div class="card">
  <div class="kc-head" style="margin-bottom:10px">
    <div>
      <h2>Jadwal Aktif Hari Ini ({{ $hariIni }}, {{ $today }})</h2>
      <div class="sub">{{ $guru->wali_kelas_id ? 'Jadwal Kelas ' . $activeKelas?->nama_kelas : 'Jadwal mengajar Anda lintas kelas' }}</div>
    </div>
    <a href="{{ route('guru.absen-saya.index') }}" class="btn sm soft">Absen Saya</a>
  </div>
  @if ($jadwalHariIni->isEmpty())
    <div class="empty">Tidak ada jadwal aktif pada hari {{ $hariIni }}. Ubah tanggal aktif di topbar jika ingin menguji hari kerja lain.</div>
  @else
    <div class="tw">
      <table>
        <thead><tr><th>Jam</th><th>Kelas</th><th>Kegiatan</th><th>Kategori</th><th>Aksi</th></tr></thead>
        <tbody>
          @foreach ($jadwalHariIni as $j)
            @php $cCls = $j->kategori === 'Pembiasaan' ? 'b-ok' : ($j->kategori === 'Ekskul' ? 'b-pur' : 'b-info'); @endphp
            <tr>
              <td><b>{{ $j->rentang_jam }}</b></td>
              <td>Kelas {{ $j->kelas?->nama_kelas }}</td>
              <td><b>{{ $j->nama_kegiatan }}</b></td>
              <td><span class="badge {{ $cCls }}">{{ $j->kategori }}</span></td>
              <td><a href="{{ route('guru.kegiatan.index', ['kelas_id' => $j->kelas_id, 'modal_tanggal' => $today]) }}" class="btn xs pri">Catat Siswa</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
