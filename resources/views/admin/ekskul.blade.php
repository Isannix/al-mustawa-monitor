@extends('layouts.app')
@section('title', 'Manajemen Ekstrakurikuler')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Manajemen Ekstrakurikuler</h1>
      <div class="sub">Jadwal lengkap, lokasi, pembina, kuota peserta, dan pencatatan kegiatan lintas kelas</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('admin.ekskul.index') }}" class="row">
        <input type="hidden" name="hari" value="{{ $hari }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="search-wrap">
          <label for="ek-q" class="sr-only">Cari ekstrakurikuler</label>
          <input id="ek-q" type="search" name="q" value="{{ $q }}" placeholder="Cari nama ekskul, pembina, hari, lokasi...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-add-ekskul', this)">+ Tambah Ekskul</button>
    </div>
  </div>
  <form method="GET" action="{{ route('admin.ekskul.index') }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <span class="filter-lbl">Filter:</span>
    <label for="fe-hari" class="sr-only">Hari</label>
    <select id="fe-hari" name="hari" onchange="this.form.submit()">
      <option value="Semua">Semua Hari</option>
      @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
        <option value="{{ $h }}" @selected($hari === $h)>{{ $h }}</option>
      @endforeach
    </select>
    <label for="fe-st" class="sr-only">Status</label>
    <select id="fe-st" name="status" onchange="this.form.submit()">
      <option value="Semua" @selected($status === 'Semua')>Semua Status</option>
      <option value="Aktif" @selected($status === 'Aktif')>Aktif</option>
      <option value="Nonaktif" @selected($status === 'Nonaktif')>Nonaktif</option>
    </select>
  </form>
</div>

<div class="grid">
  <div class="stat-card c-pur"><div class="stat-top"><span class="lbl">Total Ekskul</span></div><div class="val">{{ $ekskulList->count() }}</div><div class="meta">Sesuai filter aktif</div></div>
  <div class="stat-card c-ok"><div class="stat-top"><span class="lbl">Total Peserta</span></div><div class="val">{{ $totalPeserta }}</div><div class="meta">Keanggotaan lintas kelas</div></div>
  <div class="stat-card c-info"><div class="stat-top"><span class="lbl">Guru Pembina</span></div><div class="val">{{ $totalPembina }}</div><div class="meta">Merangkap mapel dan ekskul</div></div>
</div>

@if ($ekskulList->isEmpty())
  <div class="empty">Tidak ada data ekstrakurikuler yang sesuai.</div>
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
        <div style="font-size:13.5px; color:var(--fg2)">{{ $e->deskripsi ?: 'Belum ada deskripsi kegiatan.' }}</div>
        <div class="row">
          <span class="badge b-pri">Pembina: {{ $e->pembina?->nama ?? '-' }}</span>
        </div>
        <div>
          <div class="row" style="justify-content:space-between; font-size:12px; margin-bottom:4px">
            <span class="mut">Kuota Peserta</span>
            <b>{{ $cnt }} / {{ $e->kuota }} siswa</b>
          </div>
          <div class="pbar"><i style="width:{{ $pct }}%; background:var(--pur)"></i></div>
        </div>
        <div class="kc-foot">
          <div class="row">
            <button type="button" class="btn xs soft" onclick="AlMustawa.openModal('modal-detail-eks-{{ $e->id }}', this)">Anggota ({{ $cnt }})</button>
            <button type="button" class="btn xs pri" onclick="AlMustawa.openModal('modal-catat-eks-{{ $e->id }}', this)">Catat Kegiatan</button>
          </div>
          <div class="row">
            <button type="button" class="btn xs" onclick="AlMustawa.openModal('modal-edit-eks-{{ $e->id }}', this)">Edit</button>
            <button type="button" class="btn xs del" onclick="AlMustawa.openModal('modal-del-eks-{{ $e->id }}', this)">Hapus</button>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@endif
@endsection

@push('modals')
{{-- Modal Tambah Ekskul --}}
<div id="modal-add-ekskul" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-add-ekskul')">
  <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-add-eks">
    <div class="modal-h">
      <h2 id="t-add-eks">Tambah Ekstrakurikuler Baru</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-add-ekskul')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.ekskul.store') }}">
      @csrf
      <div class="modal-b">
        <div class="fg">
          <label for="ae-nama">Nama Ekstrakurikuler</label>
          <input id="ae-nama" type="text" name="nama" placeholder="Contoh: English Club atau Robotik" required>
        </div>
        <div class="fg-row">
          <div class="fg">
            <label for="ae-hari">Hari</label>
            <select id="ae-hari" name="hari" required>
              @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
                <option value="{{ $h }}">{{ $h }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg"><label for="ae-m">Jam Mulai</label><input id="ae-m" type="time" name="jam_mulai" value="13:30" required></div>
          <div class="fg"><label for="ae-s">Jam Selesai</label><input id="ae-s" type="time" name="jam_selesai" value="15:00" required></div>
        </div>
        <div class="fg-row">
          <div class="fg">
            <label for="ae-p">Guru Pembina</label>
            <select id="ae-p" name="pembina_id" required>
              @foreach ($allGuru as $g)
                <option value="{{ $g->id }}">{{ $g->nama }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg"><label for="ae-l">Lokasi</label><input id="ae-l" type="text" name="lokasi" placeholder="Lapangan / Aula" required></div>
          <div class="fg"><label for="ae-k">Kuota Siswa</label><input id="ae-k" type="number" name="kuota" min="1" max="200" value="25" required></div>
        </div>
        <div class="fg"><label for="ae-d">Deskripsi Kegiatan</label><textarea id="ae-d" name="deskripsi"></textarea></div>
        <label class="chk-item"><input type="checkbox" name="is_active" value="1" checked> Status Ekskul Aktif</label>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-add-ekskul')">Batal</button>
        <button type="submit" class="btn pri">Simpan Ekskul</button>
      </div>
    </form>
  </div>
</div>

@foreach ($ekskulList as $e)
  {{-- Detail Anggota --}}
  <div id="modal-detail-eks-{{ $e->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-detail-eks-{{ $e->id }}')">
    <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-de-{{ $e->id }}">
      <div class="modal-h">
        <h2 id="t-de-{{ $e->id }}">Anggota Ekskul: {{ $e->nama }}</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-detail-eks-{{ $e->id }}')" aria-label="Tutup">Tutup</button>
      </div>
      <div class="modal-b">
        <div class="row"><span class="badge b-pur">{{ $e->hari }}, {{ $e->rentang_jam }}</span><span class="badge b-info">{{ $e->lokasi }}</span></div>
        @if ($e->anggota->isEmpty())
          <div class="empty">Belum ada siswa yang terdaftar pada ekstrakurikuler ini.</div>
        @else
          <div class="tw">
            <table>
              <thead><tr><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>L/P</th></tr></thead>
              <tbody>
                @foreach ($e->anggota as $s)
                  <tr><td>{{ $s->nis }}</td><td><b>{{ $s->nama }}</b></td><td>Kelas {{ $s->kelas?->nama_kelas ?? '-' }}</td><td>{{ $s->jenis_kelamin }}</td></tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
      <div class="modal-f"><button type="button" class="btn pri" onclick="AlMustawa.closeModal('modal-detail-eks-{{ $e->id }}')">Tutup</button></div>
    </div>
  </div>

  {{-- Catat Kegiatan Ekskul Lintas Kelas --}}
  <div id="modal-catat-eks-{{ $e->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-catat-eks-{{ $e->id }}')">
    <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-ce-{{ $e->id }}">
      <div class="modal-h">
        <h2 id="t-ce-{{ $e->id }}">Catat Kegiatan Ekskul: {{ $e->nama }}</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-catat-eks-{{ $e->id }}')" aria-label="Tutup">Tutup</button>
      </div>
      <form method="POST" action="{{ route('admin.ekskul.catat', $e) }}">
        @csrf
        <div class="modal-b">
          <div class="fg" style="max-width:220px">
            <label for="ce-tgl-{{ $e->id }}">Tanggal Pelaksanaan</label>
            <input id="ce-tgl-{{ $e->id }}" type="date" name="tanggal" value="{{ $today }}" required>
          </div>
          @if ($e->anggota->isEmpty())
            <div class="empty">Belum ada anggota terdaftar untuk dicatat.</div>
          @else
            <div class="tw">
              <table>
                <thead><tr><th>Pilih</th><th>Anggota</th><th>Status</th><th>Catatan Pembina</th></tr></thead>
                <tbody>
                  @foreach ($e->anggota as $s)
                    <tr>
                      <td><input type="checkbox" name="siswa_ids[]" value="{{ $s->id }}" checked aria-label="Pilih {{ $s->nama }}"></td>
                      <td><b>{{ $s->nama }}</b><div class="sub">Kelas {{ $s->kelas?->nama_kelas ?? '-' }}</div></td>
                      <td>
                        <select name="statuses[{{ $s->id }}]" aria-label="Status {{ $s->nama }}">
                          @foreach (['Terlaksana', 'Belum terlaksana', 'Sakit', 'Izin', 'Alpa'] as $st)
                            <option value="{{ $st }}">{{ $st }}</option>
                          @endforeach
                        </select>
                      </td>
                      <td><input type="text" name="catatan[{{ $s->id }}]" placeholder="Catatan pembina..." style="width:100%" aria-label="Catatan {{ $s->nama }}"></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
        <div class="modal-f">
          <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-catat-eks-{{ $e->id }}')">Batal</button>
          @if ($e->anggota->isNotEmpty())
            <button type="submit" class="btn pri">Simpan Catatan Ekskul</button>
          @endif
        </div>
      </form>
    </div>
  </div>

  {{-- Edit Ekskul --}}
  <div id="modal-edit-eks-{{ $e->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-edit-eks-{{ $e->id }}')">
    <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-ee-{{ $e->id }}">
      <div class="modal-h">
        <h2 id="t-ee-{{ $e->id }}">Edit Ekskul: {{ $e->nama }}</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-edit-eks-{{ $e->id }}')" aria-label="Tutup">Tutup</button>
      </div>
      <form method="POST" action="{{ route('admin.ekskul.update', $e) }}">
        @csrf @method('PUT')
        <div class="modal-b">
          <div class="fg"><label for="ee-n-{{ $e->id }}">Nama Ekskul</label><input id="ee-n-{{ $e->id }}" type="text" name="nama" value="{{ $e->nama }}" required></div>
          <div class="fg-row">
            <div class="fg">
              <label for="ee-h-{{ $e->id }}">Hari</label>
              <select id="ee-h-{{ $e->id }}" name="hari" required>
                @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
                  <option value="{{ $h }}" @selected($e->hari === $h)>{{ $h }}</option>
                @endforeach
              </select>
            </div>
            <div class="fg"><label for="ee-m-{{ $e->id }}">Jam Mulai</label><input id="ee-m-{{ $e->id }}" type="time" name="jam_mulai" value="{{ substr($e->jam_mulai, 0, 5) }}" required></div>
            <div class="fg"><label for="ee-s-{{ $e->id }}">Jam Selesai</label><input id="ee-s-{{ $e->id }}" type="time" name="jam_selesai" value="{{ substr($e->jam_selesai, 0, 5) }}" required></div>
          </div>
          <div class="fg-row">
            <div class="fg">
              <label for="ee-p-{{ $e->id }}">Guru Pembina</label>
              <select id="ee-p-{{ $e->id }}" name="pembina_id" required>
                @foreach ($allGuru as $g)
                  <option value="{{ $g->id }}" @selected($e->pembina_id === $g->id)>{{ $g->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="fg"><label for="ee-l-{{ $e->id }}">Lokasi</label><input id="ee-l-{{ $e->id }}" type="text" name="lokasi" value="{{ $e->lokasi }}" required></div>
            <div class="fg"><label for="ee-k-{{ $e->id }}">Kuota</label><input id="ee-k-{{ $e->id }}" type="number" name="kuota" value="{{ $e->kuota }}" min="1" max="200" required></div>
          </div>
          <div class="fg"><label for="ee-d-{{ $e->id }}">Deskripsi</label><textarea id="ee-d-{{ $e->id }}" name="deskripsi">{{ $e->deskripsi }}</textarea></div>
          <label class="chk-item"><input type="checkbox" name="is_active" value="1" @checked($e->is_active)> Status Ekskul Aktif</label>
        </div>
        <div class="modal-f">
          <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-edit-eks-{{ $e->id }}')">Batal</button>
          <button type="submit" class="btn pri">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Konfirmasi Hapus Ekskul --}}
  <div id="modal-del-eks-{{ $e->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-del-eks-{{ $e->id }}')">
    <div class="modal sm" role="dialog" aria-modal="true" aria-labelledby="t-del-e-{{ $e->id }}">
      <div class="modal-h">
        <h2 id="t-del-e-{{ $e->id }}">Hapus Ekstrakurikuler</h2>
        <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-del-eks-{{ $e->id }}')" aria-label="Tutup">Tutup</button>
      </div>
      <div class="modal-b">
        <p style="margin:0">Menghapus <b>{{ $e->nama }}</b> juga akan membersihkan relasi pembina, keanggotaan siswa, dan jadwal ekskul terkait secara permanen.</p>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-del-eks-{{ $e->id }}')">Batal</button>
        <form method="POST" action="{{ route('admin.ekskul.destroy', $e) }}">
          @csrf @method('DELETE')
          <button type="submit" class="btn del">Ya, Hapus</button>
        </form>
      </div>
    </div>
  </div>
@endforeach
@endpush
