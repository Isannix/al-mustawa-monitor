@extends('layouts.app')
@section('title', 'Monitoring Anak')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Monitoring Anak: {{ $siswa->nama }}</h1>
      <div class="sub">
        Kelas {{ $siswa->kelas?->nama_kelas ?? '-' }} | Wali Kelas: {{ $siswa->kelas?->waliKelas?->nama ?? '-' }} | NIS {{ $siswa->nis }}
      </div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('wali.monitoring') }}" class="row">
        <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">
        <div class="search-wrap">
          <label for="wm-q" class="sr-only">Cari riwayat kegiatan</label>
          <input id="wm-q" type="search" name="q" value="{{ $q }}" placeholder="Cari riwayat kegiatan atau catatan guru...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-wali-izin', this)">Kirim Info Sakit / Izin</button>
    </div>
  </div>
  @if ($anakList->count() > 1)
    <form method="GET" action="{{ route('wali.monitoring') }}" class="filter-row">
      <span class="filter-lbl">Pilih Anak:</span>
      <label for="wm-anak" class="sr-only">Pilih anak</label>
      <select id="wm-anak" name="siswa_id" onchange="this.form.submit()">
        @foreach ($anakList as $an)
          <option value="{{ $an->id }}" @selected($an->id === $siswa->id)>{{ $an->nama }} (Kelas {{ $an->kelas?->nama_kelas }})</option>
        @endforeach
      </select>
    </form>
  @endif
</div>

<div class="grid">
  <div class="stat-card"><div class="stat-top"><span class="lbl">Kehadiran Minggu Ini</span></div><div class="val">{{ $pct }}%</div><div class="meta">{{ $weekDays[0] }} s.d. {{ $weekDays[4] }}</div></div>
  <div class="stat-card c-ok"><div class="stat-top"><span class="lbl">Total Hadir</span></div><div class="val">{{ $counts['Hadir'] }}</div><div class="meta">Hari masuk tercatat</div></div>
  <div class="stat-card c-warn"><div class="stat-top"><span class="lbl">Izin & Sakit</span></div><div class="val">{{ $counts['Izin'] + $counts['Sakit'] }}</div><div class="meta">Izin {{ $counts['Izin'] }} | Sakit {{ $counts['Sakit'] }}</div></div>
  <div class="stat-card c-pur"><div class="stat-top"><span class="lbl">Ekskul Diikuti</span></div><div class="val">{{ $siswa->ekskul->count() }}</div><div class="meta">{{ $siswa->ekskul->pluck('nama')->implode(', ') ?: 'Belum ada' }}</div></div>
</div>

<div class="grid-2">
  <div class="card">
    <h2 style="margin-bottom:10px">Kehadiran Harian & Catatan Guru</h2>
    <div class="day-dots" style="margin-bottom:12px">
      @foreach ($weekDays as $wd)
        @php
          $rec = $absensiMinggu->get($wd);
          $lc = $rec ? ($rec->status === 'Hadir' ? 'ok' : ($rec->status === 'Alpa' ? 'bad' : 'warn')) : 'mut';
        @endphp
        <div class="day-dot">
          <span>{{ \Carbon\Carbon::parse($wd)->format('d M') }}</span>
          <b class="{{ $lc }}">{{ $rec?->status ?? 'Belum' }}</b>
        </div>
      @endforeach
    </div>
    @if (count($notes) > 0)
      <div class="sched-box">
        <b>Catatan Absensi dari Guru:</b>
        @foreach ($notes as $n)
          <div class="sub">{{ $n }}</div>
        @endforeach
      </div>
    @else
      <div class="sub">Tidak ada catatan ketidakhadiran minggu ini.</div>
    @endif
  </div>

  <div class="card">
    <h2 style="margin-bottom:10px">Ekstrakurikuler & Laporan Izin</h2>
    @forelse ($siswa->ekskul as $e)
      <div style="padding:7px 0; border-bottom:1px solid var(--bd)">
        <b>{{ $e->nama }}</b>
        <span class="badge b-pur">{{ $e->hari }}, {{ $e->rentang_jam }}</span>
        <div class="sub">Pembina: {{ $e->pembina?->nama ?? '-' }} | {{ $e->lokasi }}</div>
      </div>
    @empty
      <p class="mut">Belum terdaftar pada ekstrakurikuler.</p>
    @endforelse

    @if ($riwayatIzin->isNotEmpty())
      <div class="sched-box" style="margin-top:10px">
        <b>Riwayat Info Sakit / Izin Terkirim:</b>
        @foreach ($riwayatIzin as $qIzin)
          <div class="sub">
            {{ $qIzin->tanggal->format('d M Y') }} ({{ $qIzin->jenis }}): "{{ $qIzin->alasan }}"
            <span class="badge {{ $qIzin->status === 'Diterapkan' ? 'b-ok' : 'b-warn' }}">{{ $qIzin->status }}</span>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>

<div class="card">
  <h2 style="margin-bottom:10px">Riwayat Aktivitas, Pembiasaan & Ekskul</h2>
  @if ($riwayatKegiatan->isEmpty())
    <div class="empty">Belum ada catatan kegiatan atau pembiasaan untuk {{ $siswa->nama }}.</div>
  @else
    <div class="tw">
      <table>
        <thead>
          <tr><th>Tanggal</th><th>Jam</th><th>Kegiatan</th><th>Kategori</th><th>Status</th><th>Catatan Guru</th></tr>
        </thead>
        <tbody>
          @foreach ($riwayatKegiatan as $keg)
            @php $stCls = $keg->status === 'Terlaksana' ? 'b-ok' : (in_array($keg->status, ['Sakit', 'Izin']) ? 'b-warn' : 'b-bad'); @endphp
            <tr>
              <td>{{ $keg->tanggal->format('d M Y') }}</td>
              <td>{{ $keg->rentang_jam }}</td>
              <td><b>{{ $keg->nama_kegiatan }}</b></td>
              <td><span class="badge b-mut">{{ $keg->kategori }}</span></td>
              <td><span class="badge {{ $stCls }}">{{ $keg->status }}</span></td>
              <td>{{ $keg->catatan ?: '-' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection

@push('modals')
<div id="modal-wali-izin" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-wali-izin')">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="t-wali-izin">
    <div class="modal-h">
      <h2 id="t-wali-izin">Kirim Info Sakit / Izin ke Guru</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-wali-izin')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('wali.pengajuan-izin.store') }}">
      @csrf
      <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">
      <div class="modal-b">
        <p class="mut" style="margin:0">Kirim pemberitahuan ketidakhadiran untuk <b>{{ $siswa->nama }}</b> (Kelas {{ $siswa->kelas?->nama_kelas }}). Guru akan menerima notifikasi di halaman Absensi Siswa.</p>
        <div class="fg-row">
          <div class="fg"><label for="wi-tgl">Tanggal</label><input id="wi-tgl" type="date" name="tanggal" value="{{ $today }}" required></div>
          <div class="fg">
            <label for="wi-jns">Jenis Keterangan</label>
            <select id="wi-jns" name="jenis" required>
              <option value="Sakit">Sakit</option>
              <option value="Izin">Izin</option>
            </select>
          </div>
        </div>
        <div class="fg">
          <label for="wi-al">Alasan / Catatan Orang Tua</label>
          <textarea id="wi-al" name="alasan" placeholder="Contoh: Anak demam sejak tadi malam, izin istirahat di rumah..." required></textarea>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-wali-izin')">Batal</button>
        <button type="submit" class="btn pri">Kirim Pemberitahuan</button>
      </div>
    </form>
  </div>
</div>
@endpush
