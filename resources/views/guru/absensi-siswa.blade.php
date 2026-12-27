@extends('layouts.app')
@section('title', 'Absensi Siswa')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Absensi Siswa: Kelas {{ $selectedKelas?->nama_kelas }}</h1>
      <div class="sub">
        Hadir {{ $counts['Hadir'] }} | Izin {{ $counts['Izin'] }} | Sakit {{ $counts['Sakit'] }} | Alpa {{ $counts['Alpa'] }}
      </div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('guru.absensi-siswa.index') }}" class="row">
        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <input type="hidden" name="status" value="{{ $fStatus }}">
        <div class="search-wrap">
          <label for="abs-q" class="sr-only">Cari siswa</label>
          <input id="abs-q" type="search" name="q" value="{{ $q }}" placeholder="Cari nama siswa, NIS, atau catatan...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="submit" form="form-absensi-siswa" class="btn pri">Simpan Absensi</button>
    </div>
  </div>
  <form method="GET" action="{{ route('guru.absensi-siswa.index') }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <span class="filter-lbl">Filter:</span>
    @if ($accessibleKelas->count() > 1)
      <label for="fa-kls" class="sr-only">Kelas</label>
      <select id="fa-kls" name="kelas_id" onchange="this.form.submit()">
        @foreach ($accessibleKelas as $k)
          <option value="{{ $k->id }}" @selected($k->id === $kelasId)>Kelas {{ $k->nama_kelas }}</option>
        @endforeach
      </select>
    @endif
    <label for="fa-tgl" class="sr-only">Tanggal</label>
    <input id="fa-tgl" type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()">
    <label for="fa-st" class="sr-only">Status</label>
    <select id="fa-st" name="status" onchange="this.form.submit()">
      <option value="Semua" @selected($fStatus === 'Semua')>Semua Status</option>
      <option value="Hadir" @selected($fStatus === 'Hadir')>Hadir</option>
      <option value="Izin" @selected($fStatus === 'Izin')>Izin</option>
      <option value="Sakit" @selected($fStatus === 'Sakit')>Sakit</option>
      <option value="Alpa" @selected($fStatus === 'Alpa')>Alpa</option>
      <option value="Belum" @selected($fStatus === 'Belum')>Belum Diisi</option>
    </select>
    <button type="button" class="btn sm soft" onclick="markAllStatus('Hadir')">Tandai Semua Hadir</button>
    <button type="button" class="btn sm" onclick="resetAllStatus()">Reset</button>
  </form>
</div>

@foreach ($pendingIzin as $req)
  <div class="alert-box">
    <div>
      <span class="badge b-warn">Info Wali: {{ $req->jenis }}</span>
      <b>{{ $req->siswa->nama }}</b>
      <div class="sub" style="margin-top:2px">"{{ $req->alasan }}"</div>
    </div>
    <div class="row">
      <form method="POST" action="{{ route('guru.pengajuan-izin.apply', $req) }}">
        @csrf
        <button type="submit" class="btn sm pri">Terapkan ke Absensi</button>
      </form>
      <form method="POST" action="{{ route('guru.pengajuan-izin.reject', $req) }}">
        @csrf
        <button type="submit" class="btn sm del">Tolak</button>
      </form>
    </div>
  </div>
@endforeach

<form id="form-absensi-siswa" method="POST" action="{{ route('guru.absensi-siswa.store') }}">
  @csrf
  <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
  <input type="hidden" name="tanggal" value="{{ $tanggal }}">

  {{-- Hanya pertahankan siswa tersembunyi yang memang sudah punya record di DB; jangan pernah default diam-diam ke Hadir --}}
  @foreach ($allSiswa as $s)
    @if (! $siswaList->contains('id', $s->id))
      @php $rec = $existing->get($s->id); @endphp
      @if ($rec)
        <input type="hidden" name="entries[{{ $s->id }}][status]" value="{{ $rec->status }}">
        <input type="hidden" name="entries[{{ $s->id }}][catatan]" value="{{ $rec->catatan ?? '' }}">
      @endif
    @endif
  @endforeach

  <div class="card">
    @if ($siswaList->isEmpty())
      <div class="empty">Tidak ada siswa yang sesuai filter di Kelas {{ $selectedKelas?->nama_kelas }}.</div>
    @else
      <div class="tw">
        <table>
          <thead>
            <tr><th>Siswa</th><th>Status Kehadiran</th><th>Catatan / Note Guru</th></tr>
          </thead>
          <tbody>
            @foreach ($siswaList as $s)
              @php
                $rec = $existing->get($s->id);
                $curSt = old("entries.{$s->id}.status", $rec?->status ?? '');
                $curNote = old("entries.{$s->id}.catatan", $rec?->catatan ?? '');
              @endphp
              <tr>
                <td>
                  <b>{{ $s->nama }}</b>
                  <div class="sub">NIS {{ $s->nis }}</div>
                </td>
                <td>
                  <label for="st-{{ $s->id }}" class="sr-only">Status {{ $s->nama }}</label>
                  <select id="st-{{ $s->id }}" name="entries[{{ $s->id }}][status]" class="abs-status-select" required onchange="onStatusChange(this, {{ $s->id }})">
                    <option value="">Pilih status...</option>
                    @foreach (['Hadir', 'Izin', 'Sakit', 'Alpa'] as $st)
                      <option value="{{ $st }}" @selected($curSt === $st)>{{ $st }}</option>
                    @endforeach
                  </select>
                </td>
                <td>
                  @php $needNote = in_array($curSt, ['Sakit', 'Izin', 'Alpa']) && trim($curNote) === ''; @endphp
                  <label for="nt-{{ $s->id }}" class="sr-only">Catatan {{ $s->nama }}</label>
                  <input id="nt-{{ $s->id }}" type="text" name="entries[{{ $s->id }}][catatan]" value="{{ $curNote }}" placeholder="Catatan guru (opsional)..." style="width:100%; {{ $needNote ? 'border-color:var(--warn); background:var(--warn-s);' : '' }}" oninput="onNoteInput(this, {{ $s->id }})">
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</form>
@endsection

@push('scripts')
<script>
function highlightNote(sid) {
  var sel = document.getElementById('st-' + sid);
  var inp = document.getElementById('nt-' + sid);
  if (!sel || !inp) return;
  var need = ['Sakit', 'Izin', 'Alpa'].indexOf(sel.value) > -1 && inp.value.trim() === '';
  inp.style.borderColor = need ? 'var(--warn)' : '';
  inp.style.background = need ? 'var(--warn-s)' : '';
}
function onStatusChange(sel, sid) {
  AlMustawa.draftDirty = true;
  highlightNote(sid);
}
function onNoteInput(inp, sid) {
  AlMustawa.draftDirty = true;
  highlightNote(sid);
}
function markAllStatus(val) {
  document.querySelectorAll('.abs-status-select').forEach(function (sel) {
    sel.value = val;
    highlightNote(sel.id.replace('st-', ''));
  });
  AlMustawa.draftDirty = true;
}
function resetAllStatus() {
  document.querySelectorAll('.abs-status-select').forEach(function (sel) {
    sel.value = '';
    var sid = sel.id.replace('st-', '');
    var inp = document.getElementById('nt-' + sid);
    if (inp) { inp.value = ''; }
    highlightNote(sid);
  });
  AlMustawa.draftDirty = true;
}
</script>
@endpush
