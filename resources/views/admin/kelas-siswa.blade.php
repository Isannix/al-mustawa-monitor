@extends('layouts.app')
@section('title', 'Siswa & Kelas')

@section('content')
@if ($mode === 'kelas')
  <div class="page-bar">
    <div class="page-head">
      <div>
        <h1>Siswa & Kelas</h1>
        <div class="sub">Kelola rombongan belajar tingkat 1 sampai 6 dan data siswa per kelas</div>
      </div>
      <div class="row" style="flex:1; justify-content:flex-end">
        <form method="GET" action="{{ route('admin.kelas-siswa.index') }}" class="row">
          <input type="hidden" name="tingkat" value="{{ $tingkat }}">
          <div class="search-wrap">
            <label for="ks-q" class="sr-only">Cari kelas atau wali kelas</label>
            <input id="ks-q" type="search" name="q" value="{{ $q }}" placeholder="Cari nama kelas atau wali kelas...">
          </div>
          <button type="submit" class="btn sm">Cari</button>
        </form>
        <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-add-kelas', this)">+ Kelas</button>
        <button type="button" class="btn soft" onclick="AlMustawa.openModal('modal-add-siswa', this)">+ Siswa</button>
      </div>
    </div>
    <div class="filter-row">
      <span class="filter-lbl">Tingkat:</span>
      <a href="{{ route('admin.kelas-siswa.index', ['tingkat' => 0, 'q' => $q]) }}" class="btn sm {{ $tingkat === 0 ? 'on' : '' }}">Semua</a>
      @for ($t = 1; $t <= 6; $t++)
        <a href="{{ route('admin.kelas-siswa.index', ['tingkat' => $t, 'q' => $q]) }}" class="btn sm {{ $tingkat === $t ? 'on' : '' }}">Kelas {{ $t }}</a>
      @endfor
    </div>
  </div>

  @if ($kelasList->isEmpty())
    <div class="empty">Tidak ada kelas yang cocok dengan filter. Tambah kelas baru atau ubah kata kunci pencarian.</div>
  @else
    <div class="grid-3">
      @foreach ($kelasList as $k)
        <div class="kc">
          <div class="kc-head">
            <b style="font-size:15.5px">Kelas {{ $k->nama_kelas }}</b>
            <span class="badge b-pri">Tingkat {{ $k->tingkat }}</span>
          </div>
          <div class="sub">Wali kelas: <b>{{ $k->waliKelas?->nama ?? 'Belum ditetapkan' }}</b></div>
          <div class="sub">Jumlah siswa: <b>{{ $k->siswa_count }} siswa</b></div>
          <div class="kc-foot">
            <a href="{{ route('admin.kelas-siswa.index', ['kelas_id' => $k->id]) }}" class="btn xs pri">Lihat Siswa</a>
            <button type="button" class="btn xs" onclick="document.getElementById('add-siswa-kelas').value='{{ $k->id }}'; AlMustawa.openModal('modal-add-siswa', this)">+ Siswa</button>
          </div>
        </div>
      @endforeach
    </div>
  @endif
@else
  <div class="page-bar">
    <div class="page-head">
      <div>
        <h1>Daftar Siswa: Kelas {{ $selectedKelas->nama_kelas }}</h1>
        <div class="sub">Wali kelas: {{ $selectedKelas->waliKelas?->nama ?? 'Belum ditetapkan' }} ({{ $siswaList->count() }} siswa ditampilkan)</div>
      </div>
      <div class="row" style="flex:1; justify-content:flex-end">
        <form method="GET" action="{{ route('admin.kelas-siswa.index') }}" class="row">
          <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
          <input type="hidden" name="jk" value="{{ $jk }}">
          <input type="hidden" name="ekskul_id" value="{{ $ekskulId }}">
          <div class="search-wrap">
            <label for="sis-q" class="sr-only">Cari siswa</label>
            <input id="sis-q" type="search" name="q" value="{{ $q }}" placeholder="Cari nama siswa atau NIS...">
          </div>
          <button type="submit" class="btn sm">Cari</button>
        </form>
        <button type="button" class="btn pri" onclick="document.getElementById('add-siswa-kelas').value='{{ $selectedKelas->id }}'; AlMustawa.openModal('modal-add-siswa', this)">+ Tambah Siswa</button>
      </div>
    </div>
    <form method="GET" action="{{ route('admin.kelas-siswa.index') }}" class="filter-row">
      <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
      <input type="hidden" name="q" value="{{ $q }}">
      <a href="{{ route('admin.kelas-siswa.index') }}" class="btn sm">Kembali ke Semua Kelas</a>
      <label for="f-jk" class="sr-only">Filter Jenis Kelamin</label>
      <select id="f-jk" name="jk" onchange="this.form.submit()">
        <option value="Semua" @selected($jk === 'Semua')>Semua L/P</option>
        <option value="L" @selected($jk === 'L')>Laki-laki (L)</option>
        <option value="P" @selected($jk === 'P')>Perempuan (P)</option>
      </select>
      <label for="f-eks" class="sr-only">Filter Ekskul</label>
      <select id="f-eks" name="ekskul_id" onchange="this.form.submit()">
        <option value="0">Semua Ekskul</option>
        @foreach ($allEkskul as $e)
          <option value="{{ $e->id }}" @selected($ekskulId === $e->id)>{{ $e->nama }}</option>
        @endforeach
      </select>
    </form>
  </div>

  @if ($siswaList->isEmpty())
    <div class="empty">Tidak ada siswa yang sesuai filter di Kelas {{ $selectedKelas->nama_kelas }}.</div>
  @else
    <div class="card">
      <div class="tw">
        <table>
          <thead>
            <tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>L/P</th><th>Akun Wali</th><th>Ekskul Diikuti</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            @foreach ($siswaList as $i => $s)
              <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $s->nis }}</td>
                <td><b>{{ $s->nama }}</b></td>
                <td>{{ $s->jenis_kelamin }}</td>
                <td class="sub">{{ $s->wali?->username ?? '-' }}</td>
                <td>
                  @forelse ($s->ekskul as $e)
                    <span class="badge b-pur">{{ $e->nama }}</span>
                  @empty
                    <span class="mut">-</span>
                  @endforelse
                </td>
                <td>
                  <button type="button" class="btn xs" onclick="AlMustawa.openModal('modal-edit-siswa-{{ $s->id }}', this)">Edit</button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
@endif
@endsection

@push('modals')
{{-- Modal Tambah Kelas --}}
<div id="modal-add-kelas" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-add-kelas')">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="t-add-kelas">
    <div class="modal-h">
      <h2 id="t-add-kelas">Tambah Kelas Baru</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-add-kelas')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.kelas.store') }}">
      @csrf
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="k-tingkat">Tingkat Kelas</label>
            <select id="k-tingkat" name="tingkat" required>
              @for ($t = 1; $t <= 6; $t++)
                <option value="{{ $t }}">Tingkat {{ $t }}</option>
              @endfor
            </select>
          </div>
          <div class="fg">
            <label for="k-rombel">Nama Rombel</label>
            <input id="k-rombel" type="text" name="nama_rombel" placeholder="Contoh: Uhud atau Mina" required>
          </div>
        </div>
        <p class="mut" style="margin:0">Nama kelas otomatis digabung menjadi format: [Tingkat] [Nama Rombel].</p>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-add-kelas')">Batal</button>
        <button type="submit" class="btn pri">Simpan Kelas</button>
      </div>
    </form>
  </div>
</div>

{{-- Modal Tambah Siswa --}}
<div id="modal-add-siswa" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-add-siswa')">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="t-add-siswa">
    <div class="modal-h">
      <h2 id="t-add-siswa">Tambah Siswa Baru</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-add-siswa')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.siswa.store') }}">
      @csrf
      <div class="modal-b">
        <div class="fg-row">
          <div class="fg">
            <label for="add-siswa-nama">Nama Lengkap Siswa</label>
            <input id="add-siswa-nama" type="text" name="nama" placeholder="Nama lengkap siswa" required>
          </div>
          <div class="fg">
            <label for="add-siswa-nis">NIS</label>
            <input id="add-siswa-nis" type="text" name="nis" placeholder="Contoh: 26201" required>
          </div>
        </div>
        <div class="fg-row">
          <div class="fg">
            <label for="add-siswa-kelas">Kelas</label>
            <select id="add-siswa-kelas" name="kelas_id" required>
              @foreach ($allKelas as $k)
                <option value="{{ $k->id }}">Kelas {{ $k->nama_kelas }}</option>
              @endforeach
            </select>
          </div>
          <div class="fg">
            <label for="add-siswa-jk">Jenis Kelamin</label>
            <select id="add-siswa-jk" name="jenis_kelamin" required>
              <option value="L">Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>
        </div>
        <div class="fg">
          <label>Ekstrakurikuler yang Diikuti</label>
          <div class="chk-grid">
            @foreach ($allEkskul as $e)
              <label class="chk-item"><input type="checkbox" name="ekskul_ids[]" value="{{ $e->id }}"> {{ $e->nama }}</label>
            @endforeach
          </div>
        </div>
        <p class="mut" style="margin:0">Akun Wali Murid dibuat otomatis dengan sandi awal <b>wali1234</b> (wajib diganti saat login pertama).</p>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-add-siswa')">Batal</button>
        <button type="submit" class="btn pri">Simpan Siswa</button>
      </div>
    </form>
  </div>
</div>

@if ($mode === 'siswa')
  @foreach ($siswaList as $s)
    @php $sEksIds = $s->ekskul->pluck('id')->all(); @endphp
    <div id="modal-edit-siswa-{{ $s->id }}" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-edit-siswa-{{ $s->id }}')">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="t-edit-s-{{ $s->id }}">
        <div class="modal-h">
          <h2 id="t-edit-s-{{ $s->id }}">Edit Siswa: {{ $s->nama }}</h2>
          <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-edit-siswa-{{ $s->id }}')" aria-label="Tutup">Tutup</button>
        </div>
        <form method="POST" action="{{ route('admin.siswa.update', $s) }}">
          @csrf @method('PUT')
          <div class="modal-b">
            <div class="fg-row">
              <div class="fg">
                <label for="es-nama-{{ $s->id }}">Nama Lengkap</label>
                <input id="es-nama-{{ $s->id }}" type="text" name="nama" value="{{ $s->nama }}" required>
              </div>
              <div class="fg">
                <label for="es-nis-{{ $s->id }}">NIS</label>
                <input id="es-nis-{{ $s->id }}" type="text" name="nis" value="{{ $s->nis }}" required>
              </div>
            </div>
            <div class="fg-row">
              <div class="fg">
                <label for="es-kls-{{ $s->id }}">Kelas</label>
                <select id="es-kls-{{ $s->id }}" name="kelas_id" required>
                  @foreach ($allKelas as $k)
                    <option value="{{ $k->id }}" @selected($s->kelas_id === $k->id)>Kelas {{ $k->nama_kelas }}</option>
                  @endforeach
                </select>
              </div>
              <div class="fg">
                <label for="es-jk-{{ $s->id }}">Jenis Kelamin</label>
                <select id="es-jk-{{ $s->id }}" name="jenis_kelamin" required>
                  <option value="L" @selected($s->jenis_kelamin === 'L')>Laki-laki (L)</option>
                  <option value="P" @selected($s->jenis_kelamin === 'P')>Perempuan (P)</option>
                </select>
              </div>
            </div>
            <div class="fg">
              <label>Ekstrakurikuler</label>
              <div class="chk-grid">
                @foreach ($allEkskul as $e)
                  <label class="chk-item">
                    <input type="checkbox" name="ekskul_ids[]" value="{{ $e->id }}" @checked(in_array($e->id, $sEksIds))> {{ $e->nama }}
                  </label>
                @endforeach
              </div>
            </div>
          </div>
          <div class="modal-f">
            <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-edit-siswa-{{ $s->id }}')">Batal</button>
            <button type="submit" class="btn pri">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  @endforeach
@endif
@endpush
