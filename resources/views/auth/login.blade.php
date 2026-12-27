<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - Al-Mustawa Monitor</title>
  <link rel="stylesheet" href="{{ asset('css/almustawa.css') }}">
  <script src="{{ asset('js/almustawa.js') }}" defer></script>
</head>
<body>
<div class="login-shell">
  <header class="login-top">
    <div class="row">
      <div class="logo" aria-hidden="true">M</div>
      <div>
        <div class="brand-t">MI Al-Mustawa</div>
        <div class="brand-s">Sistem Informasi Monitoring Aktivitas & Absensi</div>
      </div>
    </div>
    <div class="row">
      <span class="badge b-ok">TA 2026/2027 Aktif</span>
      <button type="button" class="btn sm" onclick="AlMustawa.toggleTheme()">
        <span data-theme-label>Tema Gelap</span>
      </button>
    </div>
  </header>

  <main class="login-main">
    <div class="login-split">
      <section class="login-hero">
        <div>
          <h1 class="hero-title">Pantau Kehadiran, Pembiasaan & Ekskul Siswa dalam Satu Sistem</h1>
          <p class="hero-desc">Portal terpadu MI Al-Mustawa yang menghubungkan Admin, Guru Wali, Guru Mapel, Pembina Ekskul, dan Wali Murid secara terstruktur.</p>
        </div>

        <div class="hero-feats">
          <div class="hero-feat">
            <div>
              <b>Absensi & Catatan Siswa Terintegrasi</b>
              <span>Pengisian cepat seluruh siswa sekaligus catatan khusus jika siswa sakit atau izin.</span>
            </div>
          </div>
          <div class="hero-feat">
            <div>
              <b>Jadwal Unik per Kelas & Auto-Publish</b>
              <span>Penjadwalan pelajaran, pembiasaan, dan ekskul dengan jadwal tayang serta arsip otomatis.</span>
            </div>
          </div>
          <div class="hero-feat">
            <div>
              <b>Rekap Evaluasi & Transparansi Wali Murid</b>
              <span>Ringkasan performa kehadiran berbentuk kartu, ekspor PDF/CSV, dan laporan sakit/izin langsung ke guru.</span>
            </div>
          </div>
        </div>

        <div class="hero-stats" aria-label="Ringkasan data madrasah">
          <div class="hero-stat"><b>{{ $stats['kelas'] }}</b><span>Kelas</span></div>
          <div class="hero-stat"><b>{{ $stats['siswa'] }}</b><span>Siswa</span></div>
          <div class="hero-stat"><b>{{ $stats['guru'] }}</b><span>Guru</span></div>
          <div class="hero-stat"><b>{{ $stats['ekskul'] }}</b><span>Ekskul</span></div>
        </div>
      </section>

      <section class="login-panel">
        <div style="margin-bottom:20px">
          <h2 style="font-size:21px; margin:0 0 4px">Masuk ke Ruang Kerja</h2>
          <div class="sub">Gunakan akun Admin, Guru, atau Wali Murid yang terdaftar.</div>
        </div>

        @if ($errors->any())
          <div class="err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>
        @endif

        @if (session('toast'))
          <div class="alert-box ok-a" role="status" style="margin-bottom:14px">{{ session('toast') }}</div>
        @endif

        <form id="login-form" method="POST" action="{{ route('login.post') }}">
          @csrf
          <div class="fg" style="margin-bottom:13px">
            <label for="username">Username</label>
            <div class="inp-group">
              <input id="username" type="text" name="username" value="{{ old('username') }}" autocomplete="username" placeholder="Masukkan username" required autofocus>
            </div>
          </div>

          <div class="fg" style="margin-bottom:12px">
            <label for="password">Kata Sandi</label>
            <div class="inp-group">
              <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
              <button type="button" class="pwd-eye" onclick="AlMustawa.togglePwd('password', this)" aria-label="Tampilkan kata sandi" style="width:auto; padding:0 8px; font-size:12px">Lihat</button>
            </div>
          </div>

          <div class="row" style="justify-content:space-between; margin-bottom:14px">
            <label class="chk-item" for="remember" style="font-size:12.5px; color:var(--fg2)">
              <input id="remember" type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Ingat sesi saya
            </label>
            <span class="sub">Lupa sandi? Hubungi TU</span>
          </div>

          <button type="submit" class="btn pri login-btn">Masuk ke Sistem</button>
        </form>

        @if (app()->environment('local'))
          <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--bd)">
            <div class="sub" style="font-weight:700; margin-bottom:4px">Akses Cepat Akun Uji (Mode Lokal):</div>
            <div class="demo-grid">
              <button type="button" class="demo-btn" onclick="AlMustawa.fillDemo('admin', 'admin123')">
                <b>Admin Madrasah</b><span>Master, Ekskul & Auto-Publish</span>
              </button>
              <button type="button" class="demo-btn" onclick="AlMustawa.fillDemo('guru', 'guru123')">
                <b>Guru Wali + Pembina</b><span>Ust. Ahmad (3 Arafah + Pramuka)</span>
              </button>
              <button type="button" class="demo-btn" onclick="AlMustawa.fillDemo('guru13', 'guru123')">
                <b>Guru Mapel Non-Wali</b><span>Ust. Zaki (Lintas Kelas + Tahfidz)</span>
              </button>
              <button type="button" class="demo-btn" onclick="AlMustawa.fillDemo('wali', 'wali123')">
                <b>Wali Murid</b><span>Orang Tua Aisyah (3 Arafah)</span>
              </button>
            </div>
          </div>
        @endif
      </section>
    </div>
  </main>

  <footer class="login-foot">MI Al-Mustawa: Sistem Monitoring Aktivitas, Pembiasaan & Absensi Siswa</footer>
</div>
</body>
</html>
