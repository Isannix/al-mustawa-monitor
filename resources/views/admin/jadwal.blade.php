@extends('layouts.app')
@section('title', 'Jadwal Kelas')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Jadwal Kelas {{ $selectedKelas?->nama_kelas ?? '-' }}</h1>
      <div class="sub">Pengaturan jadwal pembelajaran, pembiasaan, dan ekstrakurikuler dengan validasi bentrok kelas dan guru</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('admin.jadwal.index') }}" class="row">
        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
        <input type="hidden" name="hari" value="{{ $hari }}">
        <input type="hidden" name="kategori" value="{{ $kategori }}">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <div class="search-wrap">
          <label for="jd-q" class="sr-only">Cari jadwal</label>
          <input id="jd-q" type="search" name="q" value="{{ $q }}" placeholder="Cari kegiatan, hari, atau guru...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-add-jadwal', this)">+ Tambah Jadwal</button>
    </div>
  </div>
  <form method="GET" action="{{ route('admin.jadwal.index') }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <span class="filter-lbl">Filter:</span>
    <label for="fj-k" class="sr-only">Kelas</label>
    <select id="fj-k" name="kelas_id" onchange="this.form.submit()">
      @foreach ($allKelas as $k)
        <option value="{{ $k->id }}" @selected($k->id === $kelasId)>Kelas {{ $k->nama_kelas }}</option>
      @endforeach
    </select>
    <label for="fj-h" class="sr-only">Hari</label>
    <select id="fj-h" name="hari" onchange="this.form.submit()">
      <option value="">Semua Hari</option>
      @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
        <option value="{{ $h }}" @selected($hari === $h)>{{ $h }}</option>
      @endforeach
    </select>
    <label for="fj-kat" class="sr-only">Kategori</label>
    <select id="fj-kat" name="kategori" onchange="this.form.submit()">
      <option value="Semua" @selected($kategori === 'Semua')>Semua Kategori</option>
      <option value="Pembelajaran" @selected($kategori === 'Pembelajaran')>Pembelajaran</option>
      <option value="Pembiasaan" @selected($kategori === 'Pembiasaan')>Pembiasaan</option>
      <option value="Ekskul" @selected($kategori === 'Ekskul')>Ekskul</option>
    </select>
    <label for="fj-st" class="sr-only">Status</label>
    <select id="fj-st" name="status" onchange="this.form.submit()">
      <option value="Aktif" @selected($statusFilter === 'Aktif')>Aktif</option>
      <option value="Semua" @selected($statusFilter === 'Semua')>Semua Status</option>
      <option value="Nonaktif" @selected($statusFilter === 'Nonaktif')>Nonaktif</option>
    </select>
  </form>
</div>

@if ($rows->isEmpty())
  <div class="empty">Tidak ada jadwal untuk filter ini. Tambah jadwal baru atau ubah filter di atas.</div>
@else
  <div class="card">
    <div class="tw">
      <table>
        <thead>
          <tr><th>Hari</th><th>Jam</th><th>Kegiatan</th><th>Guru / Pembina</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          @foreach ($rows as $j)
            @php
              $cCls = $j->kategori === 'Pembiasaan' ? 'b-ok' : ($j->kategori === 'Ekskul' ? 'b-pur' : 'b-info');
            @endphp
            <tr>
              <td><b>{{ $j->hari }}</b></td>
              <td>{{ $j->rentang_jam }}</td>
              <td><b>{{ $j->nama_kegiatan }}</b><div><span class="badge {{ $cCls }}">{{ $j->kategori }}</span></div></td>
              <td>{{ $j->guru?->nama ?? '-' }}</td>
              <td><span class="badge {{ $j->manual_active ? 'b-ok' : 'b-mut' }}">{{ $j->manual_active ? 'Aktif' : 'Nonaktif' }}</span></td>
              <td>
                <div class="row">
                  <button type="button" class="btn xs" onclick="AlMustawa.openModal('modal-edit-jadwal-{{ $j->id }}', this)">Edit</button>
                  <form method="POST" action="{{ route('admin.jadwal.toggle-auto', $j) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn xs soft">{{ $j->manual_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                  </form>
                  <form method="POST" action="{{ route('admin.jadwal.destroy', $j) }}" onsubmit="return confirm('Yakin menghapus jadwal ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn xs del">Hapus</button>
                  </form>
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
<div id="modal-add-jadwal" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-add-jadwal')">
  <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-add-jad">
    <div class="modal-h">
      <h2 id="t-add-jad">Tambah Jadwal Kelas</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-add-jadwal')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.jadwal.store') }}">
      @csrf
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="aj-k">Untuk Kelas</label>
            <select id="aj-k" name="kelas_id" required>
              @foreach ($allKelas as $k)
                <option value="{{ $k->id }}" @selected($k->id === $kelasId)>Kelas {{ $k->nama_kelas }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg">
            <label for="aj-h">Hari</label>
            <select id="aj-h" name="hari" required>
              @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
                <option value="{{ $h }}">{{ $h }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="fg-row">
          <div class="fg"><label for="aj-m">Jam Mulai</label><input id="aj-m" type="time" name="jam_mulai" value="07:30" required></div>
          <div class="fg"><label for="aj-s">Jam Selesai</label><input id="aj-s" type="time" name="jam_selesai" value="09:00" required></div>
          <div class="fg">
            <label for="aj-kat">Kategori</label>
            <select id="aj-kat" name="kategori" required>
              <option value="Pembelajaran">Pembelajaran</option>
              <option value="Pembiasaan">Pembiasaan</option>
              <option value="Ekskul">Ekskul</option>
            </select>
          </div>
        </div>
        <div class="fg-row">
          <div class="fg">
            <label for="aj-keg">Pilih Mapel / Pembiasaan (Opsional)</label>
            <select id="aj-keg" name="kegiatan_id">
              <option value="">Isi manual di kolom Nama Kegiatan</option>
              @foreach ($allKegiatan as $km)
                <option value="{{ $km->id }}">{{ $km->nama }} ({{ $km->kategori }})</option>
              @endforeach
            </select>
          </div>
          <div class="fg">
            <label for="aj-eks">Atau Pilih Ekskul (Jika Kategori Ekskul)</label>
            <select id="aj-eks" name="ekskul_id">
              <option value="">Bukan Ekskul</option>
              @foreach ($allEkskul as $e)
                <option value="{{ $e->id }}">{{ $e->nama }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="fg-row">
          <div class="fg">
            <label for="aj-nk">Nama Kegiatan Khusus (Jika tidak memilih master)</label>
            <input id="aj-nk" type="text" name="nama_kegiatan" placeholder="Contoh: Praktik Ibadah">
          </div>
          <div class="fg">
            <label for="aj-g">Guru Pengampu / Pembina</label>
            <select id="aj-g" name="guru_id">
              <option value="">Pilih Guru</option>
              @foreach ($allGuru as $g)
                <option value="{{ $g->id }}">{{ $g->nama }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-add-jadwal')">Batal</button>
        <button type="submit" class="btn pri">Simpan Jadwal</button>
      </div>
    </form>
  </div>
</div>

@foreach ($rows as $j)
<div id="modal-edit-jadwal-{{ $j->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-edit-jadwal-{{ $j->id }}')">
  <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-ej-{{ $j->id }}">
    <div class="modal-h">
      <h2 id="t-ej-{{ $j->id }}">Edit Jadwal: {{ $j->nama_kegiatan }}</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-edit-jadwal-{{ $j->id }}')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.jadwal.update', $j) }}">
      @csrf @method('PUT')
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="ej-k-{{ $j->id }}">Untuk Kelas</label>
            <select id="ej-k-{{ $j->id }}" name="kelas_id" required>
              @foreach ($allKelas as $k)
                <option value="{{ $k->id }}" @selected($k->id === $j->kelas_id)>Kelas {{ $k->nama_kelas }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg">
            <label for="ej-h-{{ $j->id }}">Hari</label>
            <select id="ej-h-{{ $j->id }}" name="hari" required>
              @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
                <option value="{{ $h }}" @selected($j->hari === $h)>{{ $h }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="fg-row">
          <div class="fg"><label for="ej-m-{{ $j->id }}">Jam Mulai</label><input id="ej-m-{{ $j->id }}" type="time" name="jam_mulai" value="{{ substr($j->jam_mulai, 0, 5) }}" required></div>
          <div class="fg"><label for="ej-s-{{ $j->id }}">Jam Selesai</label><input id="ej-s-{{ $j->id }}" type="time" name="jam_selesai" value="{{ substr($j->jam_selesai, 0, 5) }}" required></div>
          <div class="fg">
            <label for="ej-kat-{{ $j->id }}">Kategori</label>
            <select id="ej-kat-{{ $j->id }}" name="kategori" required>
              @foreach (['Pembelajaran','Pembiasaan','Ekskul'] as $kt)
                <option value="{{ $kt }}" @selected($j->kategori === $kt)>{{ $kt }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="fg-row">
          <div class="fg">
            <label for="ej-keg-{{ $j->id }}">Mapel / Pembiasaan</label>
            <select id="ej-keg-{{ $j->id }}" name="kegiatan_id">
              <option value="">Isi manual di Nama Kegiatan</option>
              @foreach ($allKegiatan as $km)
                <option value="{{ $km->id }}" @selected($j->kegiatan_id === $km->id)>{{ $km->nama }} ({{ $km->kategori }})</option>
              @endforeach
            </select>
          </div>
          <div class="fg">
            <label for="ej-eks-{{ $j->id }}">Ekskul</label>
            <select id="ej-eks-{{ $j->id }}" name="ekskul_id">
              <option value="">Bukan Ekskul</option>
              @foreach ($allEkskul as $e)
                <option value="{{ $e->id }}" @selected($j->ekskul_id === $e->id)>{{ $e->nama }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="fg-row">
          <div class="fg"><label for="ej-nk-{{ $j->id }}">Nama Kegiatan</label><input id="ej-nk-{{ $j->id }}" type="text" name="nama_kegiatan" value="{{ $j->nama_kegiatan }}"></div>
          <div class="fg">
            <label for="ej-g-{{ $j->id }}">Guru Pengampu</label>
            <select id="ej-g-{{ $j->id }}" name="guru_id">
              <option value="">Pilih Guru</option>
              @foreach ($allGuru as $g)
                <option value="{{ $g->id }}" @selected($j->guru_id === $g->id)>{{ $g->nama }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-edit-jadwal-{{ $j->id }}')">Batal</button>
        <button type="submit" class="btn pri">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
@endforeach
@endpush
