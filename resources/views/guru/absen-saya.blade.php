@extends('layouts.app')
@section('title', 'Absen Saya')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Absensi Saya</h1>
      <div class="sub">Status kehadiran pribadi hari ini ({{ $today }}) dan riwayat kehadiran</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('guru.absen-saya.index') }}" class="row">
        <div class="search-wrap">
          <label for="as-q" class="sr-only">Cari riwayat absen</label>
          <input id="as-q" type="search" name="q" value="{{ $q }}" placeholder="Cari tanggal, status, atau catatan...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-absen-saya', this)">
        {{ $todayRecord ? 'Perbarui Absen' : 'Absen Masuk Sekarang' }}
      </button>
    </div>
  </div>
</div>

<div class="card">
  <div class="row" style="justify-content:space-between">
    <div>
      <b>Status Hari Ini ({{ $today }})</b>
      <div class="sub">
        @if ($todayRecord)
          Tercatat pukul {{ $todayRecord->jam_masuk ? substr($todayRecord->jam_masuk, 0, 5) : '-' }}
          @if ($todayRecord->keterangan) | Catatan: {{ $todayRecord->keterangan }} @endif
        @else
          Anda belum melakukan absensi untuk hari ini.
        @endif
      </div>
    </div>
    <span class="badge {{ $todayRecord ? ($todayRecord->status === 'Hadir' ? 'b-ok' : 'b-warn') : 'b-warn' }}">
      {{ $todayRecord?->status ?? 'Belum Absen' }}
    </span>
  </div>
</div>

<div class="card">
  <h2 style="margin-bottom:10px">Riwayat Kehadiran</h2>
  @if ($riwayat->isEmpty())
    <div class="empty">Belum ada riwayat absensi yang tercatat.</div>
  @else
    <div class="tw">
      <table>
        <thead><tr><th>Tanggal</th><th>Status</th><th>Jam Masuk</th><th>Catatan</th></tr></thead>
        <tbody>
          @foreach ($riwayat as $r)
            @php $lc = $r->status === 'Hadir' ? 'ok' : ($r->status === 'Alpa' ? 'bad' : 'warn'); @endphp
            <tr>
              <td><b>{{ $r->tanggal->format('d M Y') }}</b></td>
              <td><span class="L {{ $lc }}">{{ $r->status }}</span></td>
              <td>{{ $r->jam_masuk ? substr($r->jam_masuk, 0, 5) : '-' }}</td>
              <td>{{ $r->keterangan ?: '-' }} @if($r->is_corrected_by_admin) <span class="badge b-info">Koreksi Admin</span> @endif</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection

@push('modals')
<div id="modal-absen-saya" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-absen-saya')">
  <div class="modal sm" role="dialog" aria-modal="true" aria-labelledby="t-as-form">
    <div class="modal-h">
      <h2 id="t-as-form">Form Absensi Guru</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-absen-saya')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('guru.absen-saya.store') }}">
      @csrf
      <div class="modal-b">
        <p class="mut" style="margin:0">Catat kehadiran Anda untuk tanggal <b>{{ $today }}</b>.</p>
        <div class="fg">
          <label for="ags-st">Status Kehadiran</label>
          <select id="ags-st" name="status" required>
            @foreach (['Hadir', 'Izin', 'Sakit'] as $st)
              <option value="{{ $st }}" @selected(($todayRecord?->status ?? 'Hadir') === $st)>{{ $st }}</option>
            @endforeach
          </select>
        </div>
        <div class="fg">
          <label for="ags-ket">Catatan (wajib diisi jika Izin atau Sakit)</label>
          <textarea id="ags-ket" name="keterangan" placeholder="Keterangan kehadiran...">{{ $todayRecord?->keterangan }}</textarea>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-absen-saya')">Batal</button>
        <button type="submit" class="btn pri">Simpan Absen</button>
      </div>
    </form>
  </div>
</div>
@endpush
