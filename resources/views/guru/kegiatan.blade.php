@extends('layouts.app')
@section('title', 'Catat Kegiatan & Pembiasaan')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Catat Kegiatan & Pembiasaan: Kelas {{ $selectedKelas?->nama_kelas }}</h1>
      <div class="sub">Isi seluruh siswa sekaligus untuk 1 kegiatan atau semua kegiatan hari ini, sinkron otomatis dengan absensi</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('guru.kegiatan.index') }}" class="row">
        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
        <input type="hidden" name="tanggal" value="{{ $fTgl }}">
        <input type="hidden" name="kategori" value="{{ $fKat }}">
        <input type="hidden" name="status" value="{{ $fSt }}">
        <div class="search-wrap">
          <label for="kg-q" class="sr-only">Cari catatan kegiatan</label>
          <input id="kg-q" type="search" name="q" value="{{ $q }}" placeholder="Cari siswa, kegiatan, atau catatan...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-catat-kegiatan', this)">Catat Kegiatan Batch</button>
    </div>
  </div>
  <form method="GET" action="{{ route('guru.kegiatan.index') }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <span class="filter-lbl">Filter Riwayat:</span>
    @if ($accessibleKelas->count() > 1)
      <label for="fk-kls" class="sr-only">Kelas</label>
      <select id="fk-kls" name="kelas_id" onchange="this.form.submit()">
        @foreach ($accessibleKelas as $k)
          <option value="{{ $k->id }}" @selected($k->id === $kelasId)>Kelas {{ $k->nama_kelas }}</option>
        @endforeach
      </select>
    @endif
    <label for="fk-tgl" class="sr-only">Tanggal</label>
    <input id="fk-tgl" type="date" name="tanggal" value="{{ $fTgl }}" onchange="this.form.submit()">
    <label for="fk-kat" class="sr-only">Kategori</label>
    <select id="fk-kat" name="kategori" onchange="this.form.submit()">
      <option value="Semua" @selected($fKat === 'Semua')>Semua Kategori</option>
      <option value="Pembelajaran" @selected($fKat === 'Pembelajaran')>Pembelajaran</option>
      <option value="Pembiasaan" @selected($fKat === 'Pembiasaan')>Pembiasaan</option>
      <option value="Ekskul" @selected($fKat === 'Ekskul')>Ekskul</option>
    </select>
    <label for="fk-st" class="sr-only">Status</label>
    <select id="fk-st" name="status" onchange="this.form.submit()">
      <option value="Semua" @selected($fSt === 'Semua')>Semua Status</option>
      @foreach (['Terlaksana', 'Belum terlaksana', 'Sakit', 'Izin', 'Alpa'] as $st)
        <option value="{{ $st }}" @selected($fSt === $st)>{{ $st }}</option>
      @endforeach
    </select>
    @if ($fTgl || $fKat !== 'Semua' || $fSt !== 'Semua' || $q)
      <a href="{{ route('guru.kegiatan.index', ['kelas_id' => $kelasId]) }}" class="btn xs">Reset Filter</a>
    @endif
  </form>
</div>

@if ($catatanList->isEmpty())
  <div class="empty">Belum ada catatan kegiatan untuk filter ini. Klik <b>Catat Kegiatan Batch</b> untuk menambahkan.</div>
@else
  <div class="card">
    <div class="tw">
      <table>
        <thead>
          <tr><th>Tanggal</th><th>Jam</th><th>Siswa</th><th>Kegiatan</th><th>Status</th><th>Catatan Guru</th></tr>
        </thead>
        <tbody>
          @foreach ($catatanList as $c)
            @php
              $stCls = $c->status === 'Terlaksana' ? 'b-ok' : (in_array($c->status, ['Sakit', 'Izin']) ? 'b-warn' : 'b-bad');
            @endphp
            <tr>
              <td>{{ $c->tanggal->format('d M Y') }}</td>
              <td>{{ $c->rentang_jam }}</td>
              <td><b>{{ $c->siswa?->nama ?? '-' }}</b></td>
              <td><b>{{ $c->nama_kegiatan }}</b> <span class="badge b-mut">{{ $c->kategori }}</span></td>
              <td><span class="badge {{ $stCls }}">{{ $c->status }}</span></td>
              <td>{{ $c->catatan ?: '-' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="margin-top:12px">{{ $catatanList->links() }}</div>
  </div>
@endif
@endsection

@push('modals')
<div id="modal-catat-kegiatan" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-catat-kegiatan')">
  <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-ck-batch">
    <div class="modal-h">
      <h2 id="t-ck-batch">Catat Kegiatan Batch: Kelas {{ $selectedKelas?->nama_kelas }}</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-catat-kegiatan')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('guru.kegiatan.batch') }}">
      @csrf
      <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="ck-tgl">Tanggal Pencatatan</label>
            <input id="ck-tgl" type="date" name="tanggal" value="{{ $modalDate }}" required onchange="window.location.href='{{ route('guru.kegiatan.index') }}?kelas_id={{ $kelasId }}&modal_tanggal=' + encodeURIComponent(this.value) + '&open_modal=1'">
          </div>
          <div class="fg">
            <label for="ck-target">Target Kegiatan (Jadwal Aktif)</label>
            <select id="ck-target" name="target_jadwal" required>
              <option value="ALL">SEMUA KEGIATAN HARI INI ({{ $jadwalModal->count() }} kegiatan sekaligus)</option>
              @foreach ($jadwalModal as $j)
                <option value="{{ $j->id }}">{{ $j->rentang_jam }} | {{ $j->nama_kegiatan }} ({{ $j->kategori }})</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="sub">Siswa yang berstatus Sakit/Izin/Alpa pada absensi tanggal {{ $modalDate }} otomatis terisi default status dan catatannya.</div>
        <div class="tw">
          <table>
            <thead><tr><th>Pilih</th><th>Siswa</th><th>Status Kegiatan</th><th>Catatan / Note Guru</th></tr></thead>
            <tbody>
              @foreach ($siswaKelas as $s)
                @php
                  $ab = $absensiModal->get($s->id);
                  $defSt = ($ab && $ab->status !== 'Hadir') ? $ab->status : 'Terlaksana';
                  $defNote = $ab?->catatan ?? '';
                @endphp
                <tr>
                  <td><input type="checkbox" name="siswa_ids[]" value="{{ $s->id }}" checked aria-label="Pilih {{ $s->nama }}"></td>
                  <td>
                    <b>{{ $s->nama }}</b>
                    @if ($ab && $ab->status !== 'Hadir')
                      <span class="badge b-warn">Absen: {{ $ab->status }}</span>
                    @endif
                  </td>
                  <td>
                    <select name="statuses[{{ $s->id }}]" aria-label="Status kegiatan {{ $s->nama }}">
                      @foreach (['Terlaksana', 'Belum terlaksana', 'Sakit', 'Izin', 'Alpa'] as $st)
                        <option value="{{ $st }}" @selected($st === $defSt)>{{ $st }}</option>
                      @endforeach
                    </select>
                  </td>
                  <td><input type="text" name="catatan[{{ $s->id }}]" value="{{ $defNote }}" placeholder="Catatan guru..." style="width:100%" aria-label="Catatan {{ $s->nama }}"></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-catat-kegiatan')">Batal</button>
        <button type="submit" class="btn pri">Simpan Catatan</button>
      </div>
    </form>
  </div>
</div>
@endpush

@if (request()->boolean('open_modal'))
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  AlMustawa.openModal('modal-catat-kegiatan');
});
</script>
@endpush
@endif
