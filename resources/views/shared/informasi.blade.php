@extends('layouts.app')
@section('title', 'Informasi & Jadwal')

@section('content')
@php
  $role = auth()->user()->role;
  $infoRoute = route($role . '.informasi.index');
  $jenisList = ['Libur Nasional', 'Libur Sekolah', 'Kegiatan Sekolah', 'Pengumuman', 'Info Ekskul'];
@endphp

<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>{{ $tab === 'info' ? 'Informasi & Kalender Madrasah' : 'Jadwal Aktif: Kelas ' . ($selectedKelas?->nama_kelas ?? '-') }}</h1>
      <div class="sub">{{ $tab === 'info' ? 'Pengumuman resmi, kalender akademik, dan info ekstrakurikuler (dengan tayang otomatis)' : 'Daftar jadwal pembelajaran, pembiasaan, dan ekskul aktif' }}</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ $infoRoute }}" class="row">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="hidden" name="jenis" value="{{ $jenis }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
        <input type="hidden" name="hari" value="{{ $hari }}">
        <div class="search-wrap">
          <label for="inf-q" class="sr-only">Cari informasi atau jadwal</label>
          <input id="inf-q" type="search" name="q" value="{{ $q }}" placeholder="{{ $tab === 'info' ? 'Cari judul, isi, atau kategori...' : 'Cari mapel, pembiasaan, atau guru...' }}">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      @if ($role === 'admin' && $tab === 'info')
        <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-add-info', this)">+ Tambah Informasi</button>
      @endif
    </div>
  </div>

  <form method="GET" action="{{ $infoRoute }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <a href="{{ route($role . '.informasi.index', ['tab' => 'info']) }}" class="btn sm {{ $tab === 'info' ? 'on' : '' }}">Pengumuman & Kalender</a>
    <a href="{{ route($role . '.informasi.index', ['tab' => 'jadwal']) }}" class="btn sm {{ $tab === 'jadwal' ? 'on' : '' }}">Jadwal Kelas & Ekskul</a>

    @if ($tab === 'info')
      <input type="hidden" name="tab" value="info">
      <label for="fi-jns" class="sr-only">Kategori</label>
      <select id="fi-jns" name="jenis" onchange="this.form.submit()">
        <option value="Semua">Semua Kategori</option>
        @foreach ($jenisList as $jn)
          <option value="{{ $jn }}" @selected($jenis === $jn)>{{ $jn }}</option>
        @endforeach
      </select>
      @if ($role === 'admin')
        <label for="fi-st" class="sr-only">Status Tayang</label>
        <select id="fi-st" name="status" onchange="this.form.submit()">
          <option value="Aktif" @selected($status === 'Aktif')>Aktif Tayang</option>
          <option value="Semua" @selected($status === 'Semua')>Semua (Termasuk Arsip)</option>
        </select>
      @endif
    @else
      <input type="hidden" name="tab" value="jadwal">
      @if ($role === 'wali')
        <span class="badge b-pri">Kelas {{ $selectedKelas?->nama_kelas }}</span>
      @else
        <label for="fi-kls" class="sr-only">Kelas</label>
        <select id="fi-kls" name="kelas_id" onchange="this.form.submit()">
          @foreach ($allKelas as $k)
            <option value="{{ $k->id }}" @selected($k->id === $kelasId)>Kelas {{ $k->nama_kelas }}</option>
          @endforeach
        </select>
      @endif
      <label for="fi-h" class="sr-only">Hari</label>
      <select id="fi-h" name="hari" onchange="this.form.submit()">
        <option value="">Semua Hari</option>
        @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h)
          <option value="{{ $h }}" @selected($hari === $h)>{{ $h }}</option>
        @endforeach
      </select>
    @endif
  </form>
</div>

@if ($tab === 'info')
  @if ($infoList->isEmpty())
    <div class="empty">Tidak ada informasi aktif yang cocok dengan filter Anda.</div>
  @else
    <div class="grid-2">
      @foreach ($infoList as $inf)
        @php
          $ev = $inf->pub_eval;
          $jCls = match($inf->jenis) {
              'Libur Nasional', 'Libur Sekolah' => 'b-bad',
              'Kegiatan Sekolah' => 'b-warn',
              'Info Ekskul' => 'b-pur',
              default => 'b-ok',
          };
        @endphp
        <div class="kc">
          <div class="kc-head">
            <span class="badge {{ $jCls }}">{{ $inf->jenis }}</span>
            <span class="badge {{ $ev['badgeClass'] }}">{{ $ev['label'] }}</span>
          </div>
          <b style="font-size:15px">{{ $inf->judul }}</b>
          <div class="sub">
            {{ $inf->tanggal_mulai->format('d M Y') }}
            @if ($inf->tanggal_selesai) s.d. {{ $inf->tanggal_selesai->format('d M Y') }} @endif
          </div>
          <div style="font-size:13.5px; color:var(--fg2)">{{ $inf->isi }}</div>
          @if ($role === 'admin')
            <div class="kc-foot">
              <form method="POST" action="{{ route('admin.informasi.toggle-auto', $inf) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn xs {{ $inf->auto_publish ? 'on' : '' }}">
                  {{ $inf->auto_publish ? 'Auto ON' : 'Manual' }}
                </button>
              </form>
              <div class="row">
                <button type="button" class="btn xs" onclick="AlMustawa.openModal('modal-edit-info-{{ $inf->id }}', this)">Edit</button>
                <form method="POST" action="{{ route('admin.informasi.destroy', $inf) }}" onsubmit="return confirm('Yakin menghapus informasi ini?')">
                  @csrf @method('DELETE')
                  <button type="submit" class="btn xs del">Hapus</button>
                </form>
              </div>
            </div>
          @endif
        </div>
      @endforeach
    </div>
  @endif
@else
  @if ($jadwalList->isEmpty())
    <div class="empty">Tidak ada jadwal tayang untuk kelas dan hari yang dipilih.</div>
  @else
    <div class="card">
      <div class="tw">
        <table>
          <thead><tr><th>Hari</th><th>Jam</th><th>Kegiatan</th><th>Kategori</th><th>Guru / Pembina</th></tr></thead>
          <tbody>
            @foreach ($jadwalList as $j)
              @php $cCls = $j->kategori === 'Pembiasaan' ? 'b-ok' : ($j->kategori === 'Ekskul' ? 'b-pur' : 'b-info'); @endphp
              <tr>
                <td><b>{{ $j->hari }}</b></td>
                <td>{{ $j->rentang_jam }}</td>
                <td><b>{{ $j->nama_kegiatan }}</b></td>
                <td><span class="badge {{ $cCls }}">{{ $j->kategori }}</span></td>
                <td>{{ $j->guru?->nama ?? '-' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
@endif
@endsection

@if ($role === 'admin')
@push('modals')
<div id="modal-add-info" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-add-info')">
  <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-add-inf">
    <div class="modal-h">
      <h2 id="t-add-inf">Publikasikan Informasi Sekolah</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-add-info')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.informasi.store') }}">
      @csrf
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="ai-jns">Kategori</label>
            <select id="ai-jns" name="jenis" required>
              @foreach ($jenisList as $jn)
                <option value="{{ $jn }}">{{ $jn }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg"><label for="ai-jdl">Judul Informasi</label><input id="ai-jdl" type="text" name="judul" placeholder="Judul pengumuman" required></div>
        </div>
        <div class="fg-row">
          <div class="fg"><label for="ai-m">Tanggal Acara Mulai</label><input id="ai-m" type="date" name="tanggal_mulai" value="{{ $today }}" required></div>
          <div class="fg"><label for="ai-s">Tanggal Acara Selesai (Opsional)</label><input id="ai-s" type="date" name="tanggal_selesai"></div>
        </div>
        <div class="fg"><label for="ai-isi">Isi / Keterangan</label><textarea id="ai-isi" name="isi" required></textarea></div>
        <div class="sched-box">
          <label class="chk-item"><input type="checkbox" name="auto_publish" value="1" checked> <b>Auto-Publish & Auto-Hilang</b></label>
          <div class="fg-row">
            <div class="fg"><label for="ai-pub">Mulai Tampil</label><input id="ai-pub" type="date" name="publish_at" value="{{ $today }}"></div>
            <div class="fg"><label for="ai-exp">Hilang Otomatis Setelah</label><input id="ai-exp" type="date" name="expire_at" value="2027-01-31"></div>
          </div>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-add-info')">Batal</button>
        <button type="submit" class="btn pri">Publikasikan</button>
      </div>
    </form>
  </div>
</div>

@foreach ($infoList as $inf)
<div id="modal-edit-info-{{ $inf->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-edit-info-{{ $inf->id }}')">
  <div class="modal lg" role="dialog" aria-modal="true" aria-labelledby="t-ei-{{ $inf->id }}">
    <div class="modal-h">
      <h2 id="t-ei-{{ $inf->id }}">Edit Informasi: {{ $inf->judul }}</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-edit-info-{{ $inf->id }}')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.informasi.update', $inf) }}">
      @csrf @method('PUT')
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="ei-jns-{{ $inf->id }}">Kategori</label>
            <select id="ei-jns-{{ $inf->id }}" name="jenis" required>
              @foreach ($jenisList as $jn)
                <option value="{{ $jn }}" @selected($inf->jenis === $jn)>{{ $jn }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg"><label for="ei-jdl-{{ $inf->id }}">Judul Informasi</label><input id="ei-jdl-{{ $inf->id }}" type="text" name="judul" value="{{ $inf->judul }}" required></div>
        </div>
        <div class="fg-row">
          <div class="fg"><label for="ei-m-{{ $inf->id }}">Tanggal Acara Mulai</label><input id="ei-m-{{ $inf->id }}" type="date" name="tanggal_mulai" value="{{ $inf->tanggal_mulai->toDateString() }}" required></div>
          <div class="fg"><label for="ei-s-{{ $inf->id }}">Tanggal Acara Selesai (Opsional)</label><input id="ei-s-{{ $inf->id }}" type="date" name="tanggal_selesai" value="{{ $inf->tanggal_selesai?->toDateString() }}"></div>
        </div>
        <div class="fg"><label for="ei-isi-{{ $inf->id }}">Isi / Keterangan</label><textarea id="ei-isi-{{ $inf->id }}" name="isi" required>{{ $inf->isi }}</textarea></div>
        <div class="sched-box">
          <label class="chk-item"><input type="checkbox" name="auto_publish" value="1" @checked($inf->auto_publish)> <b>Auto-Publish & Auto-Hilang</b></label>
          <div class="fg-row">
            <div class="fg"><label for="ei-pub-{{ $inf->id }}">Mulai Tampil</label><input id="ei-pub-{{ $inf->id }}" type="date" name="publish_at" value="{{ $inf->publish_at?->toDateString() }}"></div>
            <div class="fg"><label for="ei-exp-{{ $inf->id }}">Hilang Otomatis Setelah</label><input id="ei-exp-{{ $inf->id }}" type="date" name="expire_at" value="{{ $inf->expire_at?->toDateString() }}"></div>
          </div>
        </div>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-edit-info-{{ $inf->id }}')">Batal</button>
        <button type="submit" class="btn pri">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
@endforeach
@endpush
@endif
