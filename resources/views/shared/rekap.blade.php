@extends('layouts.app')
@section('title', 'Rekap & Evaluasi')

@section('content')
@php
  $role = auth()->user()->role;
  $rekapRoute = route($role . '.rekap.index');
  $exportRoute = route($role . '.rekap.export');
  $baseParams = ['periode' => $periode, 'tab' => $tab, 'kelas_id' => $kelasId, 'status' => $filterStatus, 'mode' => $mode, 'q' => $q, 'start' => $startDate, 'end' => $endDate];
@endphp

<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Rekap & Evaluasi: {{ $tab === 'siswa' ? 'Kelas ' . ($selectedKelas?->nama_kelas ?? '-') : 'Data Guru' }}</h1>
      <div class="sub">Periode {{ $startDate }} s.d. {{ $endDate }}</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ $rekapRoute }}" class="row">
        @foreach ($baseParams as $k => $v)
          @if ($k !== 'q') <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endif
        @endforeach
        <div class="search-wrap">
          <label for="rk-q" class="sr-only">Cari nama, NIS/NIP, atau catatan</label>
          <input id="rk-q" type="search" name="q" value="{{ $q }}" placeholder="Cari nama, NIS/NIP, atau catatan...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <a href="{{ $exportRoute . '?' . http_build_query(array_merge($baseParams, ['format' => 'pdf'])) }}" class="btn pri">Ekspor PDF</a>
      <a href="{{ $exportRoute . '?' . http_build_query(array_merge($baseParams, ['format' => 'csv'])) }}" class="btn soft">Ekspor CSV</a>
    </div>
  </div>

  <form method="GET" action="{{ $rekapRoute }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <input type="hidden" name="mode" value="{{ $mode }}">
    <a href="{{ $rekapRoute . '?' . http_build_query(array_merge($baseParams, ['periode' => 'hari'])) }}" class="btn sm {{ $periode === 'hari' ? 'on' : '' }}">Harian</a>
    <a href="{{ $rekapRoute . '?' . http_build_query(array_merge($baseParams, ['periode' => 'minggu'])) }}" class="btn sm {{ $periode === 'minggu' ? 'on' : '' }}">Mingguan</a>
    <a href="{{ $rekapRoute . '?' . http_build_query(array_merge($baseParams, ['periode' => 'bulan'])) }}" class="btn sm {{ $periode === 'bulan' ? 'on' : '' }}">Bulanan</a>
    <a href="{{ $rekapRoute . '?' . http_build_query(array_merge($baseParams, ['periode' => 'kustom'])) }}" class="btn sm {{ $periode === 'kustom' ? 'on' : '' }}">Kustom</a>
    @if ($periode === 'kustom')
      <label for="fr-start" class="sr-only">Tanggal mulai</label>
      <input id="fr-start" type="date" name="start" value="{{ $startDate }}" onchange="this.form.submit()">
      <label for="fr-end" class="sr-only">Tanggal selesai</label>
      <input id="fr-end" type="date" name="end" value="{{ $endDate }}" onchange="this.form.submit()">
    @endif
    <a href="{{ $rekapRoute . '?' . http_build_query(array_merge($baseParams, ['tab' => 'siswa'])) }}" class="btn sm {{ $tab === 'siswa' ? 'on' : '' }}">Siswa</a>
    <a href="{{ $rekapRoute . '?' . http_build_query(array_merge($baseParams, ['tab' => 'guru'])) }}" class="btn sm {{ $tab === 'guru' ? 'on' : '' }}">Guru</a>

    <input type="hidden" name="periode" value="{{ $periode }}">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if ($tab === 'siswa' && $availableKelas->count() > 1)
      <label for="fr-kls" class="sr-only">Kelas</label>
      <select id="fr-kls" name="kelas_id" onchange="this.form.submit()">
        @foreach ($availableKelas as $k)
          <option value="{{ $k->id }}" @selected($k->id === $kelasId)>Kelas {{ $k->nama_kelas }}</option>
        @endforeach
      </select>
    @else
      <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
    @endif

    <label for="fr-st" class="sr-only">Kondisi</label>
    <select id="fr-st" name="status" onchange="this.form.submit()">
      <option value="Semua" @selected($filterStatus === 'Semua')>Semua Kondisi</option>
      <option value="Sempurna" @selected($filterStatus === 'Sempurna')>Hadir 100%</option>
      <option value="Bermasalah" @selected($filterStatus === 'Bermasalah')>Ada Izin/Sakit/Alpa</option>
      <option value="AdaCatatan" @selected($filterStatus === 'AdaCatatan')>Memiliki Catatan</option>
    </select>

    <a href="{{ $rekapRoute . '?' . http_build_query(array_merge($baseParams, ['mode' => $mode === 'card' ? 'table' : 'card'])) }}" class="btn sm" style="margin-left:auto">
      {{ $mode === 'card' ? 'Tampilan Tabel' : 'Tampilan Card' }}
    </a>
  </form>
</div>

<div class="grid">
  <div class="stat-card"><div class="stat-top"><span class="lbl">Tingkat Kehadiran</span></div><div class="val">{{ $kpi['avg_pct'] }}%</div><div class="meta">Dari {{ $kpi['count'] }} {{ $tab }} terfilter</div></div>
  <div class="stat-card c-ok"><div class="stat-top"><span class="lbl">Total Hadir</span></div><div class="val">{{ $kpi['hadir'] }}</div><div class="meta">Sesi kehadiran tercatat</div></div>
  <div class="stat-card c-warn"><div class="stat-top"><span class="lbl">Izin & Sakit</span></div><div class="val">{{ $kpi['izin'] + $kpi['sakit'] }}</div><div class="meta">Izin {{ $kpi['izin'] }} | Sakit {{ $kpi['sakit'] }}</div></div>
  <div class="stat-card c-bad"><div class="stat-top"><span class="lbl">Alpa / Perlu Perhatian</span></div><div class="val">{{ $kpi['alpa'] }}</div><div class="meta">{{ $kpi['perhatian'] }} orang memiliki ketidakhadiran</div></div>
</div>

@if ($items->isEmpty())
  <div class="empty">Tidak ada data rekap yang cocok dengan pencarian atau filter.</div>
@elseif ($mode === 'card')
  <div class="grid-3">
    @foreach ($items as $it)
      @php
        $pCls = $it['pct'] >= 90 ? 'b-ok' : ($it['pct'] >= 75 ? 'b-warn' : 'b-bad');
        $barCol = $it['pct'] >= 90 ? 'var(--ok)' : ($it['pct'] >= 75 ? 'var(--warn)' : 'var(--bad)');
      @endphp
      <div class="kc">
        <div class="kc-head">
          <div>
            <b>{{ $it['nama'] }}</b>
            <div class="sub">{{ $it['kode'] }} | {{ $it['sub'] }}</div>
          </div>
          <span class="badge {{ $pCls }}">{{ $it['pct'] }}%</span>
        </div>
        <div class="pbar"><i style="width:{{ $it['pct'] }}%; background:{{ $barCol }}"></i></div>
        <div class="mini-grid">
          <div class="mini-box"><b class="ok">{{ $it['counts']['Hadir'] }}</b><span>Hadir</span></div>
          <div class="mini-box"><b class="warn">{{ $it['counts']['Izin'] }}</b><span>Izin</span></div>
          <div class="mini-box"><b class="warn">{{ $it['counts']['Sakit'] }}</b><span>Sakit</span></div>
          <div class="mini-box"><b class="bad">{{ $it['counts']['Alpa'] }}</b><span>Alpa</span></div>
        </div>
        <div class="day-dots">
          @foreach ($dates as $dt)
            @php
              $r = $it['records']->get($dt);
              $lt = $r ? substr($r->status, 0, 1) : '-';
              $lc = $r ? ($r->status === 'Hadir' ? 'ok' : ($r->status === 'Alpa' ? 'bad' : 'warn')) : 'mut';
            @endphp
            <div class="day-dot">
              <span>{{ \Carbon\Carbon::parse($dt)->format('d/m') }}</span>
              <b class="{{ $lc }}">{{ $lt }}</b>
            </div>
          @endforeach
        </div>
        @if ($tab === 'siswa' && $it['act_total'] > 0)
          <div class="sub">Aktivitas/Pembiasaan terlaksana: <b>{{ $it['act_ok'] }}/{{ $it['act_total'] }}</b> kegiatan</div>
        @endif
        @if (count($it['notes']) > 0)
          <div class="note-chip" title="{{ implode(' | ', $it['notes']) }}">{{ end($it['notes']) }}</div>
        @endif
        <div class="kc-foot">
          <span class="sub">{{ $it['issue'] ? 'Perlu tindak lanjut' : 'Performa baik' }}</span>
          <button type="button" class="btn xs soft" onclick="AlMustawa.openModal('modal-rekap-{{ $it['type'] }}-{{ $it['id'] }}', this)">Detail & Note</button>
        </div>
      </div>
    @endforeach
  </div>
@else
  <div class="card">
    <div class="tw">
      <table>
        <thead>
          <tr>
            <th>Nama</th>
            @foreach ($dates as $dt)
              <th class="c">{{ \Carbon\Carbon::parse($dt)->format('d/m') }}</th>
            @endforeach
            <th class="c">H</th><th class="c">I</th><th class="c">S</th><th class="c">A</th><th class="c">%</th><th>Catatan</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $it)
            <tr>
              <td><b>{{ $it['nama'] }}</b><div class="sub">{{ $it['kode'] }}</div></td>
              @foreach ($dates as $dt)
                @php
                  $r = $it['records']->get($dt);
                  $lc = $r ? ($r->status === 'Hadir' ? 'ok' : ($r->status === 'Alpa' ? 'bad' : 'warn')) : '';
                @endphp
                <td class="c">
                  @if ($r)
                    <span class="L {{ $lc }}">{{ substr($r->status, 0, 1) }}</span>
                  @else
                    <span class="mut">-</span>
                  @endif
                </td>
              @endforeach
              <td class="c">{{ $it['counts']['Hadir'] }}</td>
              <td class="c">{{ $it['counts']['Izin'] }}</td>
              <td class="c">{{ $it['counts']['Sakit'] }}</td>
              <td class="c">{{ $it['counts']['Alpa'] }}</td>
              <td class="c"><b>{{ $it['pct'] }}%</b></td>
              <td>{{ count($it['notes']) ? $it['notes'][0] : '-' }}</td>
              <td><button type="button" class="btn xs" onclick="AlMustawa.openModal('modal-rekap-{{ $it['type'] }}-{{ $it['id'] }}', this)">Detail</button></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif
@endsection

@push('modals')
@foreach ($items as $it)
  <div id="modal-rekap-{{ $it['type'] }}-{{ $it['id'] }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-rekap-{{ $it['type'] }}-{{ $it['id'] }}')">
    <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-rk-{{ $it['type'] }}-{{ $it['id'] }}">
      <div class="modal-h">
        <h2 id="t-rk-{{ $it['type'] }}-{{ $it['id'] }}">Detail Rekap: {{ $it['nama'] }}</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-rekap-{{ $it['type'] }}-{{ $it['id'] }}')" aria-label="Tutup">Tutup</button>
      </div>
      <div class="modal-b">
        <div class="row"><span class="badge b-pri">{{ $it['sub'] }}</span><span class="badge b-mut">{{ $it['kode'] }}</span></div>
        <div class="tw">
          <table>
            <thead><tr><th>Tanggal</th><th>Status</th><th>Catatan</th></tr></thead>
            <tbody>
              @foreach ($dates as $dt)
                @php $r = $it['records']->get($dt); @endphp
                <tr>
                  <td>{{ \Carbon\Carbon::parse($dt)->format('d M Y') }}</td>
                  <td>{{ $r?->status ?? 'Belum diisi' }}</td>
                  <td>{{ $r ? ($r->catatan ?? $r->keterangan ?? '-') : '-' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @if ($it['type'] === 'siswa' && $it['acts']->isNotEmpty())
          <h3>Catatan Kegiatan, Pembiasaan & Ekskul</h3>
          <div class="tw">
            <table>
              <thead><tr><th>Tanggal</th><th>Kegiatan</th><th>Kategori</th><th>Status</th><th>Catatan</th></tr></thead>
              <tbody>
                @foreach ($it['acts'] as $act)
                  <tr>
                    <td>{{ $act->tanggal->format('d M') }}</td>
                    <td><b>{{ $act->nama_kegiatan }}</b></td>
                    <td>{{ $act->kategori }}</td>
                    <td>{{ $act->status }}</td>
                    <td>{{ $act->catatan ?: '-' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
      <div class="modal-f">
        <button type="button" class="btn pri" onclick="AlMustawa.closeModal('modal-rekap-{{ $it['type'] }}-{{ $it['id'] }}')">Tutup</button>
      </div>
    </div>
  </div>
@endforeach
@endpush
