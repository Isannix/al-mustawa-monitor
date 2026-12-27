<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ganti Kata Sandi - Al-Mustawa Monitor</title>
  <link rel="stylesheet" href="{{ asset('css/almustawa.css') }}">
  <script src="{{ asset('js/almustawa.js') }}" defer></script>
</head>
<body>
<div class="login-shell">
  <main class="login-main">
    <div class="card" style="max-width:440px; width:100%">
      <h1 style="margin-bottom:6px">Wajib Ganti Kata Sandi</h1>
      <p class="sub" style="margin:0 0 16px">Demi keamanan akun <b>{{ auth()->user()->username }}</b>, buat kata sandi baru minimal 8 karakter sebelum melanjutkan.</p>

      @if ($errors->any())
        <div class="err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>
      @endif

      <form method="POST" action="{{ route('password.force.update') }}">
        @csrf
        <div class="fg" style="margin-bottom:12px">
          <label for="new_password">Kata Sandi Baru</label>
          <input id="new_password" type="password" name="password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="fg" style="margin-bottom:16px">
          <label for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
          <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
        </div>
        <div class="row" style="justify-content:space-between">
          <button type="submit" class="btn pri">Simpan Kata Sandi</button>
        </div>
      </form>
    </div>
  </main>
</div>
</body>
</html>
