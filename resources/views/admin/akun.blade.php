@extends('layouts.app')
@section('title', 'Manajemen Akun Pengguna')

@section('content')
<div class="page-bar">
  <div class="page-head">
    <div>
      <h1>Manajemen Akun Pengguna</h1>
      <div class="sub">Total {{ $totalAkun }} akun terdaftar di sistem</div>
    </div>
    <div class="row" style="flex:1; justify-content:flex-end">
      <form method="GET" action="{{ route('admin.akun.index') }}" class="row">
        <input type="hidden" name="role" value="{{ $role }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="search-wrap">
          <label for="ak-q" class="sr-only">Cari akun</label>
          <input id="ak-q" type="search" name="q" value="{{ $q }}" placeholder="Cari username, nama, atau peran...">
        </div>
        <button type="submit" class="btn sm">Cari</button>
      </form>
      <button type="button" class="btn pri" onclick="AlMustawa.openModal('modal-add-admin', this)">+ Akun Admin</button>
    </div>
  </div>
  <form method="GET" action="{{ route('admin.akun.index') }}" class="filter-row">
    <input type="hidden" name="q" value="{{ $q }}">
    <span class="filter-lbl">Filter:</span>
    <label for="fa-r" class="sr-only">Peran</label>
    <select id="fa-r" name="role" onchange="this.form.submit()">
      <option value="Semua" @selected($role === 'Semua')>Semua Peran</option>
      <option value="admin" @selected($role === 'admin')>Admin</option>
      <option value="guru" @selected($role === 'guru')>Guru</option>
      <option value="wali" @selected($role === 'wali')>Wali Murid</option>
    </select>
    <label for="fa-s" class="sr-only">Status</label>
    <select id="fa-s" name="status" onchange="this.form.submit()">
      <option value="Semua" @selected($status === 'Semua')>Semua Status</option>
      <option value="Aktif" @selected($status === 'Aktif')>Aktif</option>
      <option value="Nonaktif" @selected($status === 'Nonaktif')>Nonaktif</option>
    </select>
  </form>
</div>

@if ($accounts->isEmpty())
  <div class="empty">Tidak ada akun pengguna yang ditemukan.</div>
@else
  <div class="card">
    <div class="tw">
      <table>
        <thead>
          <tr><th>Username</th><th>Nama</th><th>Peran</th><th>Penempatan</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          @foreach ($accounts as $acc)
            @php
              $place = match ($acc->role) {
                  'admin' => 'Administrator',
                  'guru' => $acc->guru?->waliKelas ? 'Wali Kelas ' . $acc->guru->waliKelas->nama_kelas : 'Guru Mapel',
                  default => $acc->anakList->first()?->kelas ? 'Kelas ' . $acc->anakList->first()->kelas->nama_kelas : 'Wali Murid',
              };
            @endphp
            <tr>
              <td><b>{{ $acc->username }}</b></td>
              <td>{{ $acc->nama }}</td>
              <td><span class="badge b-info">{{ $acc->role }}</span></td>
              <td>{{ $place }}</td>
              <td><span class="badge {{ $acc->is_active ? 'b-ok' : 'b-bad' }}">{{ $acc->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
              <td>
                <div class="row">
                  <form method="POST" action="{{ route('admin.akun.reset', $acc) }}">
                    @csrf
                    <button type="submit" class="btn xs">Reset Sandi</button>
                  </form>
                  @if ($acc->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.akun.toggle', $acc) }}">
                      @csrf @method('PATCH')
                      <button type="submit" class="btn xs {{ $acc->is_active ? 'del' : 'soft' }}">
                        {{ $acc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="margin-top:12px">{{ $accounts->links() }}</div>
  </div>
@endif
@endsection

@push('modals')
<div id="modal-add-admin" class="modal-bg" aria-hidden="true" onclick="if(event.target===this)AlMustawa.closeModal('modal-add-admin')">
  <div class="modal sm" role="dialog" aria-modal="true" aria-labelledby="t-add-adm">
    <div class="modal-h">
      <h2 id="t-add-adm">Tambah Akun Admin</h2>
      <button type="button" class="btn xs" onclick="AlMustawa.closeModal('modal-add-admin')" aria-label="Tutup">Tutup</button>
    </div>
    <form method="POST" action="{{ route('admin.akun.store') }}">
      @csrf
      <div class="modal-b">
        <div class="fg"><label for="aa-n">Nama Lengkap</label><input id="aa-n" type="text" name="nama" placeholder="Contoh: Operator TU" required></div>
        <div class="fg"><label for="aa-u">Username</label><input id="aa-u" type="text" name="username" placeholder="Contoh: admin_tu" required></div>
        <p class="mut" style="margin:0">Kata sandi sementara akan dibuat acak dan wajib diganti saat login pertama.</p>
      </div>
      <div class="modal-f">
        <button type="button" class="btn" onclick="AlMustawa.closeModal('modal-add-admin')">Batal</button>
        <button type="submit" class="btn pri">Buat Akun</button>
      </div>
    </form>
  </div>
</div>
@endpush
