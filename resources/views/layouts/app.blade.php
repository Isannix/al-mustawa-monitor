<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Al-Mustawa Monitor') - MI Al-Mustawa</title>
  <link rel="stylesheet" href="{{ asset('css/almustawa.css') }}">
  <script src="{{ asset('js/almustawa.js') }}" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
@php
  $user = auth()->user();
  $role = $user->role;
  $ta = \App\Models\TahunAjaran::aktif();
  $simDate = app(\App\Services\AutoPublishService::class)->activeDate();

  $pendingIzinCount = 0;
  if ($role === 'guru' && $user->guru) {
      $kelasIds = $user->guru->accessibleKelas()->pluck('id');
      $pendingIzinCount = \App\Models\PengajuanIzin::where('status', 'Menunggu')
          ->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $kelasIds))
          ->count();
  }

  $navItems = match ($role) {
      'admin' => [
          ['admin.dashboard', 'Dashboard', 'Utama'],
          ['admin.kelas-siswa.index', 'Siswa & Kelas', 'Master Data'],
          ['admin.guru.index', 'Guru & Rangkap', 'Master Data'],
          ['admin.ekskul.index', 'Ekstrakurikuler', 'Master Data'],
          ['admin.akun.index', 'Akun Pengguna', 'Master Data'],
          ['admin.jadwal.index', 'Jadwal & Auto-Publish', 'Akademik'],
          ['admin.informasi.index', 'Informasi Sekolah', 'Akademik'],
          ['admin.rekap.index', 'Rekap & Evaluasi', 'Laporan'],
      ],
      'guru' => [
          ['guru.dashboard', 'Dashboard', 'Utama'],
          ['guru.absen-saya.index', 'Absen Saya', 'Kehadiran'],
          ['guru.absensi-siswa.index', 'Absensi Siswa', 'Kehadiran', $pendingIzinCount],
          ['guru.kegiatan.index', 'Catat Kegiatan', 'Aktivitas'],
          ['guru.ekskul.index', 'Ekskul Saya', 'Aktivitas'],
          ['guru.informasi.index', 'Informasi & Jadwal', 'Akademik'],
          ['guru.rekap.index', 'Rekap Kelas', 'Laporan'],
      ],
      default => [
          ['wali.monitoring', 'Monitoring Anak', 'Utama'],
          ['wali.informasi.index', 'Informasi & Jadwal', 'Akademik'],
      ],
  };
@endphp

<div class="shell">
  <aside class="sidebar" aria-label="Navigasi utama">
    <div class="side-brand">
      <div class="logo" aria-hidden="true">M</div>
      <div>
        <div class="brand-t">MI Al-Mustawa</div>
        <div class="brand-s">Monitoring & Absensi</div>
      </div>
    </div>

    <nav class="side-nav">
      @php $lastSec = ''; @endphp
      @foreach ($navItems as $item)
        @if ($item[2] !== $lastSec)
          @php $lastSec = $item[2]; @endphp
          <div class="nav-sec">{{ $item[2] }}</div>
        @endif
        @php $active = request()->routeIs($item[0] . '*'); @endphp
        <a href="{{ route($item[0]) }}" class="nav-btn {{ $active ? 'on' : '' }}" @if($active) aria-current="page" @endif>
          <span>{{ $item[1] }}</span>
          @if (!empty($item[3]))
            <span class="nav-pill" aria-label="{{ $item[3] }} pengajuan izin menunggu">{{ $item[3] }}</span>
          @endif
        </a>
      @endforeach
    </nav>

    <div class="side-foot">
      <div class="user-box">
        <div class="ava" aria-hidden="true">{{ $user->inisial }}</div>
        <div class="user-meta">
          <b>{{ $user->nama }}</b>
          <span>{{ strtoupper($role) }}</span>
        </div>
      </div>
      <button type="button" class="btn sm del" style="width:100%" onclick="AlMustawa.confirmLogout(this)">Keluar</button>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="row">
        <b style="font-size:13.5px">MI Al-Mustawa</b>
        <span class="sub">Semester {{ $ta?->semester ?? 'Ganjil' }} {{ $ta?->nama ?? '2026/2027' }}</span>
      </div>
      <div class="row">
        @if ($role === 'admin' && config('app.allow_sim_date'))
          <form method="POST" action="{{ route('admin.sim-date.update') }}" class="sim-chip">
            @csrf
            <label for="sim-date-input" class="sub" style="font-weight:600">Tanggal:</label>
            <input id="sim-date-input" type="date" name="sim_date" value="{{ $simDate }}" onchange="this.form.submit()">
          </form>
        @endif
        <button type="button" class="btn sm" onclick="AlMustawa.toggleTheme()">
          <span data-theme-label>Tema Gelap</span>
        </button>
        <button type="button" class="btn sm del mob-out" onclick="AlMustawa.confirmLogout(this)">Keluar</button>
      </div>
    </header>

    <nav class="mob-bar" aria-label="Navigasi mobile">
      @foreach ($navItems as $item)
        @php $active = request()->routeIs($item[0] . '*'); @endphp
        <a href="{{ route($item[0]) }}" class="mob-btn {{ $active ? 'on' : '' }}" @if($active) aria-current="page" @endif>
          {{ $item[1] }}
          @if (!empty($item[3]))
            <span class="nav-pill">{{ $item[3] }}</span>
          @endif
        </a>
      @endforeach
    </nav>

    <main id="main-content" class="content">
      @if ($errors->any())
        <div class="alert-box bad-a" role="alert">
          <div>
            <b>Terjadi kesalahan input:</b>
            <ul style="margin:4px 0 0; padding-left:18px">
              @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @yield('content')

      <footer class="app-footer">
        <span>MI Al-Mustawa: Sistem Informasi Monitoring Aktivitas, Pembiasaan & Absensi Siswa</span>
        <span>Masuk sebagai <b>{{ $user->nama }}</b> ({{ $role }})</span>
      </footer>
    </main>
  </div>
</div>

@if (session('toast'))
  <div id="flash-toast" class="toast" role="status" aria-live="polite">{{ session('toast') }}</div>
@endif

{{-- Modal Konfirmasi Logout --}}
<div id="modal-logout" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-logout')">
  <div class="modal sm" role="dialog" aria-modal="true" aria-labelledby="logout-title">
    <div class="modal-h">
      <h2 id="logout-title">Konfirmasi Keluar</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-logout')" aria-label="Tutup dialog">Tutup</button>
    </div>
    <div class="modal-b">
      <div class="row">
        <div class="ava" aria-hidden="true">{{ $user->inisial }}</div>
        <div>
          <b>{{ $user->nama }}</b>
          <div class="sub">Masuk sebagai {{ strtoupper($role) }}</div>
        </div>
      </div>
      <p class="mut" style="margin:4px 0 0">Apakah Anda yakin ingin mengakhiri sesi dari sistem monitoring MI Al-Mustawa?</p>
      <div id="logout-draft-warn" class="alert-box" style="display:none; margin:4px 0 0">
        <div class="sub"><b>Perhatian:</b> Anda memiliki perubahan absensi siswa yang belum disimpan. Jika keluar sekarang, perubahan tersebut akan hilang.</div>
      </div>
    </div>
    <div class="modal-f">
      <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-logout')">Batal</button>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn del">Ya, Keluar</button>
      </form>
    </div>
  </div>
</div>

@stack('modals')
@stack('scripts')
</body>
</html>
