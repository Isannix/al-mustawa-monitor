@extends('layouts.app')
@section('title', 'Guru & Penugasan Rangkap')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Data Guru & Penugasan Rangkap</h1>
      <div class="sub">Guru dapat merangkap sebagai Wali Kelas, Pengajar Mapel, dan Pembina Ekskul</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('admin.guru.index') }}" class="row">
        <input type="hidden" name="tingkat" value="{{ $fTk }}">
        <input type="hidden" name="peran" value="{{ $fRole }}">
        <input type="hidden" name="absen" value="{{ $fAbs }}">
        <div class="search-wrap">
          <label for="g-q" class="sr-only">Cari guru</label>
          <input id="g-q" type="search" name="q" value="{{ $q }}" placeholder="Cari nama guru, NIP, mapel, atau ekskul...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-add-guru', this)">+ Tambah Guru</button>
    </div>
  </div>
  <form method="GET" action="{{ route('admin.guru.index') }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <span class="filter-lbl">Filter:</span>
    <label for="fg-tk" class="sr-only">Penempatan</label>
    <select id="fg-tk" name="tingkat" onchange="this.form.submit()">
      <option value="Semua" @selected($fTk === 'Semua')>Semua Penempatan</option>
      @for ($t = 1; $t <= 6; $t++)
        <option value="{{ $t }}" @selected($fTk === (string) $t)>Wali Tingkat {{ $t }}</option>
      @endfor
      <option value="NonWali" @selected($fTk === 'NonWali')>Non-Wali Kelas</option>
    </select>
    <label for="fg-role" class="sr-only">Peran</label>
    <select id="fg-role" name="peran" onchange="this.form.submit()">
      <option value="Semua" @selected($fRole === 'Semua')>Semua Peran</option>
      <option value="Rangkap" @selected($fRole === 'Rangkap')>Merangkap Pembina Ekskul</option>
      <option value="Mapel" @selected($fRole === 'Mapel')>Hanya Mapel/Wali</option>
    </select>
    <label for="fg-abs" class="sr-only">Absensi</label>
    <select id="fg-abs" name="absen" onchange="this.form.submit()">
      <option value="Semua" @selected($fAbs === 'Semua')>Semua Absensi Hari Ini</option>
      <option value="Hadir" @selected($fAbs === 'Hadir')>Sudah Hadir</option>
      <option value="Belum" @selected($fAbs === 'Belum')>Belum Absen</option>
    </select>
  </form>
</div>

@if ($guruList->isEmpty())
  <div class="empty">Tidak ada data guru yang cocok dengan filter.</div>
@else
  <div class="card">
    <div class="tw">
      <table>
        <thead>
          <tr><th>NIP</th><th>Nama Guru</th><th>Wali Kelas & Mapel</th><th>Merangkap Ekskul</th><th>Absensi ({{ $today }})</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          @foreach ($guruList as $g)
            @php $abs = $absToday->get($g->id); @endphp
            <tr>
              <td>{{ $g->nip }}</td>
              <td><b>{{ $g->nama }}</b><div class="sub">{{ $g->user?->username ?? '-' }}</div></td>
              <td>
                @if ($g->waliKelas)
                  <span class="badge b-pri">Wali {{ $g->waliKelas->nama_kelas }}</span>
                @else
                  <span class="badge b-mut">Guru Mapel</span>
                @endif
                <div class="sub" style="margin-top:3px">{{ $g->mapel->pluck('nama')->implode(', ') ?: '-' }}</div>
              </td>
              <td>
                @forelse ($g->ekskulDibina as $e)
                  <span class="badge b-pur">{{ $e->nama }}</span>
                @empty
                  <span class="mut">-</span>
                @endforelse
              </td>
              <td>
                @if ($abs)
                  @php $lc = $abs->status === 'Hadir' ? 'ok' : ($abs->status === 'Alpa' ? 'bad' : 'warn'); @endphp
                  <span class="L {{ $lc }}">{{ $abs->status }}</span>
                  <span class="sub">{{ $abs->jam_masuk ? substr($abs->jam_masuk, 0, 5) : '-' }}</span>
                @else
                  <span class="badge b-warn">Belum absen</span>
                @endif
              </td>
              <td>
                <div class="row">
                  <button type="button" class="btn xs" onclick="AlMustawa.openModal('modal-edit-guru-{{ $g->id }}', this)">Edit</button>
                  <button type="button" class="btn xs soft" onclick="AlMustawa.openModal('modal-koreksi-guru-{{ $g->id }}', this)">Koreksi</button>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif
@endsection

@push('modals')
{{-- Modal Tambah Guru --}}
<div id="modal-add-guru" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-add-guru')">
  <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-add-guru">
    <div class="modal-h">
      <h2 id="t-add-guru">Tambah Guru Baru</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-add-guru')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.guru.store') }}">
      @csrf
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="ag-nama">Nama Guru & Gelar</label>
            <input id="ag-nama" type="text" name="nama" placeholder="Nama lengkap dan gelar" required>
          </div>
          <div class="fg">
            <label for="ag-nip">NIP / Kode Guru</label>
            <input id="ag-nip" type="text" name="nip" placeholder="Contoh: G-014" required>
          </div>
        </div>
        <div class="fg">
          <label for="ag-wali">Wali Kelas (Opsional, 1 kelas maksimal 1 wali)</label>
          <select id="ag-wali" name="wali_kelas_id">
            <option value="">Bukan Wali Kelas (Guru Mapel / Pembina)</option>
            @foreach ($allKelas as $k)
              <option value="{{ $k->id }}">Kelas {{ $k->nama_kelas }} {{ $k->waliKelas ? '(Saat ini: ' . $k->waliKelas->nama . ')' : '' }}</option>
            @endforeach
          </select>
        </div>
        <div class="fg">
          <label>Mata Pelajaran / Pembiasaan yang Diajar</label>
          <div class="chk-grid">
            @foreach ($allMapel as $m)
              <label class="chk-item"><input type="checkbox" name="mapel_ids[]" value="{{ $m->id }}"> {{ $m->nama }}</label>
            @endforeach
          </div>
        </div>
        <div class="fg">
          <label>Merangkap Pembina Ekstrakurikuler</label>
          <div class="chk-grid">
            @foreach ($allEkskul as $e)
              <label class="chk-item"><input type="checkbox" name="ekskul_ids[]" value="{{ $e->id }}"> {{ $e->nama }} ({{ $e->hari }})</label>
            @endforeach
          </div>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-add-guru')">Batal</button>
        <button type="submit" class="btn pri">Simpan Guru</button>
      </div>
    </form>
  </div>
</div>

@foreach ($guruList as $g)
  @php
    $gMapelIds = $g->mapel->pluck('id')->all();
    $gEksIds = $g->ekskulDibina->pluck('id')->all();
    $abs = $absToday->get($g->id);
  @endphp
  {{-- Modal Edit Guru --}}
  <div id="modal-edit-guru-{{ $g->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-edit-guru-{{ $g->id }}')">
    <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-eg-{{ $g->id }}">
      <div class="modal-h">
        <h2 id="t-eg-{{ $g->id }}">Edit Guru: {{ $g->nama }}</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-edit-guru-{{ $g->id }}')" aria-label="Tutup">Tutup</button>
      </div>
      <form method="POST" action="{{ route('admin.guru.update', $g) }}">
        @csrf @method('PUT')
        <div class="modal-b">
          <div class="fg-row">
            <div class="fg">
              <label for="eg-n-{{ $g->id }}">Nama Guru & Gelar</label>
              <input id="eg-n-{{ $g->id }}" type="text" name="nama" value="{{ $g->nama }}" required>
            </div>
            <div class="fg">
              <label for="eg-nip-{{ $g->id }}">NIP / Kode Guru</label>
              <input id="eg-nip-{{ $g->id }}" type="text" name="nip" value="{{ $g->nip }}" required>
            </div>
          </div>
          <div class="fg">
            <label for="eg-w-{{ $g->id }}">Wali Kelas</label>
            <select id="eg-w-{{ $g->id }}" name="wali_kelas_id">
              <option value="">Bukan Wali Kelas (Guru Mapel / Pembina)</option>
              @foreach ($allKelas as $k)
                <option value="{{ $k->id }}" @selected($g->wali_kelas_id === $k->id)>
                  Kelas {{ $k->nama_kelas }} {{ $k->waliKelas && $k->waliKelas->id !== $g->id ? '(Saat ini: ' . $k->waliKelas->nama . ')' : '' }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="fg">
            <label>Mata Pelajaran / Pembiasaan</label>
            <div class="chk-grid">
              @foreach ($allMapel as $m)
                <label class="chk-item"><input type="checkbox" name="mapel_ids[]" value="{{ $m->id }}" @checked(in_array($m->id, $gMapelIds))> {{ $m->nama }}</label>
              @endforeach
            </div>
          </div>
          <div class="fg">
            <label>Merangkap Pembina Ekstrakurikuler</label>
            <div class="chk-grid">
              @foreach ($allEkskul as $e)
                <label class="chk-item"><input type="checkbox" name="ekskul_ids[]" value="{{ $e->id }}" @checked(in_array($e->id, $gEksIds))> {{ $e->nama }}</label>
              @endforeach
            </div>
          </div>
        </div>
        <div class="modal-f">
          <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-edit-guru-{{ $g->id }}')">Batal</button>
          <button type="submit" class="btn pri">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Modal Koreksi Absen Guru --}}
  <div id="modal-koreksi-guru-{{ $g->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-koreksi-guru-{{ $g->id }}')">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="t-kg-{{ $g->id }}">
      <div class="modal-h">
        <h2 id="t-kg-{{ $g->id }}">Koreksi Absensi: {{ $g->nama }}</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-koreksi-guru-{{ $g->id }}')" aria-label="Tutup">Tutup</button>
      </div>
      <form method="POST" action="{{ route('admin.guru.koreksi-absen', $g) }}">
        @csrf
        <div class="modal-b">
          <input type="hidden" name="tanggal" value="{{ $today }}">
          <div class="fg-row">
            <div class="fg">
              <label for="kg-st-{{ $g->id }}">Status Kehadiran ({{ $today }})</label>
              <select id="kg-st-{{ $g->id }}" name="status" required>
                @foreach (['Hadir', 'Izin', 'Sakit', 'Alpa'] as $st)
                  <option value="{{ $st }}" @selected(($abs?->status ?? 'Hadir') === $st)>{{ $st }}</option>
                @endforeach
              </select>
            </div>
            <div class="fg">
              <label for="kg-jam-{{ $g->id }}">Jam Masuk (HH:MM)</label>
              <input id="kg-jam-{{ $g->id }}" type="text" name="jam_masuk" value="{{ $abs?->jam_masuk ? substr($abs->jam_masuk, 0, 5) : '06:55' }}" placeholder="06:45">
            </div>
          </div>
          <div class="fg">
            <label for="kg-ket-{{ $g->id }}">Catatan Koreksi Admin</label>
            <textarea id="kg-ket-{{ $g->id }}" name="keterangan">{{ $abs?->keterangan ?? 'Dikoreksi oleh admin' }}</textarea>
          </div>
        </div>
        <div class="modal-f">
          <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-koreksi-guru-{{ $g->id }}')">Batal</button>
          <button type="submit" class="btn pri">Simpan Koreksi</button>
        </div>
      </form>
    </div>
  </div>
@endforeach
@endpush
