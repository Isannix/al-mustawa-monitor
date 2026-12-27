@extends('layouts.app')
@section('title', 'Ekskul Saya')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Ekstrakurikuler yang Saya Bina</h1>
      <div class="sub">Catat kehadiran anggota ekstrakurikuler lintas kelas secara langsung</div>
    </div>
    <form method="GET" action="{{ route('guru.ekskul.index') }}" class="row" style="flex:1; justify-content:flex-end">
      <input type="hidden" name="hari" value="{{ $hari }}">
      <div class="search-wrap">
        <label for="ge-q" class="sr-only">Cari ekskul</label>
        <input id="ge-q" type="search" name="q" value="{{ $q }}" placeholder="Cari nama ekskul atau lokasi...">
      </div>
      <button type="submit" class="btn sm">Cari</button>
    </form>
  </div>
</div>

@if ($ekskulList->isEmpty())
  <div class="empty">Anda belum ditugaskan sebagai pembina ekstrakurikuler.</div>
@else
  <div class="grid-2">
    @foreach ($ekskulList as $e)
      @php
        $cnt = $e->anggota->count();
        $pct = $e->kuota > 0 ? min(100, (int) round(($cnt * 100) / $e->kuota)) : 0;
      @endphp
      <div class="kc">
        <div class="kc-head">
          <div>
            <b style="font-size:15px">{{ $e->nama }}</b>
            <div class="sub">{{ $e->hari }}, {{ $e->rentang_jam }} | {{ $e->lokasi }}</div>
          </div>
          <span class="badge {{ $e->is_active ? 'b-ok' : 'b-mut' }}">{{ $e->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <div style="font-size:13.5px; color:var(--fg2)">{{ $e->deskripsi ?: '-' }}</div>
        <div>
          <div class="row" style="justify-content:space-between; font-size:12px; margin-bottom:4px">
            <span class="mut">Kuota Peserta</span>
            <b>{{ $cnt }} / {{ $e->kuota }} siswa</b>
          </div>
          <div class="pbar"><i style="width:{{ $pct }}%; background:var(--pur)"></i></div>
        </div>
        <div class="kc-foot">
          <span class="sub">{{ $cnt }} anggota lintas kelas</span>
          <button type="button" class="btn xs pri" onclick="AlMustawa.openModal('modal-guru-eks-{{ $e->id }}', this)">Catat Kegiatan</button>
        </div>
      </div>
    @endforeach
  </div>
@endif
@endsection

@push('modals')
@foreach ($ekskulList as $e)
  <div id="modal-guru-eks-{{ $e->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-guru-eks-{{ $e->id }}')">
    <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-ge-{{ $e->id }}">
      <div class="modal-h">
        <h2 id="t-ge-{{ $e->id }}">Catat Kegiatan Ekskul: {{ $e->nama }}</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-guru-eks-{{ $e->id }}')" aria-label="Tutup">Tutup</button>
      </div>
      <form method="POST" action="{{ route('guru.ekskul.catat', $e) }}">
        @csrf
        <div class="modal-b">
          <div class="fg" style="max-width:220px">
            <label for="ge-tgl-{{ $e->id }}">Tanggal</label>
            <input id="ge-tgl-{{ $e->id }}" type="date" name="tanggal" value="{{ $today }}" required>
          </div>
          @if ($e->anggota->isEmpty())
            <div class="empty">Belum ada anggota terdaftar di ekstrakurikuler ini.</div>
          @else
            <div class="tw">
              <table>
                <thead><tr><th>Pilih</th><th>Anggota</th><th>Status</th><th>Catatan Pembina</th></tr></thead>
                <tbody>
                  @foreach ($e->anggota as $s)
                    @php
                      $ab = $absensiToday->get($s->id);
                      $defSt = ($ab && $ab->status !== 'Hadir') ? $ab->status : 'Terlaksana';
                    @endphp
                    <tr>
                      <td><input type="checkbox" name="siswa_ids[]" value="{{ $s->id }}" checked aria-label="Pilih {{ $s->nama }}"></td>
                      <td><b>{{ $s->nama }}</b><div class="sub">Kelas {{ $s->kelas?->nama_kelas ?? '-' }}</div></td>
                      <td>
                        <select name="statuses[{{ $s->id }}]" aria-label="Status {{ $s->nama }}">
                          @foreach (['Terlaksana', 'Belum terlaksana', 'Sakit', 'Izin', 'Alpa'] as $st)
                            <option value="{{ $st }}" @selected($st === $defSt)>{{ $st }}</option>
                          @endforeach
                        </select>
                      </td>
                      <td><input type="text" name="catatan[{{ $s->id }}]" value="{{ $ab?->catatan ?? '' }}" placeholder="Catatan pembina..." style="width:100%" aria-label="Catatan {{ $s->nama }}"></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
        <div class="modal-f">
          <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-guru-eks-{{ $e->id }}')">Batal</button>
          @if ($e->anggota->isNotEmpty())
            <button type="submit" class="btn pri">Simpan Catatan Ekskul</button>
          @endif
        </div>
      </form>
    </div>
  </div>
@endforeach
@endpush
