<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class KelasSiswaController extends Controller
{
    public function index(Request $request): View
    {
        $tingkat = (int) $request->query('tingkat', 0);
        $kelasId = $request->query('kelas_id') ? (int) $request->query('kelas_id') : null;
        $jk = $request->query('jk', 'Semua');
        $ekskulId = (int) $request->query('ekskul_id', 0);
        $q = trim((string) $request->query('q', ''));

        $allKelas = Kelas::with('waliKelas')->withCount('siswa')->orderBy('tingkat')->orderBy('nama_kelas')->get();
        $allEkskul = Ekstrakurikuler::where('is_active', true)->orderBy('nama')->get();

        if (! $kelasId) {
            $filteredKelas = $allKelas->filter(function ($k) use ($tingkat, $q) {
                if ($tingkat > 0 && (int) $k->tingkat !== $tingkat) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                $hay = mb_strtolower($k->nama_kelas . ' ' . ($k->waliKelas?->nama ?? ''));
                return str_contains($hay, mb_strtolower($q));
            });

            return view('admin.kelas-siswa', [
                'mode' => 'kelas',
                'kelasList' => $filteredKelas,
                'allKelas' => $allKelas,
                'allEkskul' => $allEkskul,
                'tingkat' => $tingkat,
                'q' => $q,
            ]);
        }

        $selectedKelas = Kelas::with('waliKelas')->findOrFail($kelasId);
        $siswaList = Siswa::with(['ekskul', 'wali'])
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->when($jk !== 'Semua', fn ($query) => $query->where('jenis_kelamin', $jk))
            ->when($ekskulId > 0, fn ($query) => $query->whereHas('ekskul', fn ($eq) => $eq->where('ekstrakurikuler.id', $ekskulId)))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', "%{$q}%")->orWhere('nis', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama')
            ->get();

        return view('admin.kelas-siswa', [
            'mode' => 'siswa',
            'selectedKelas' => $selectedKelas,
            'siswaList' => $siswaList,
            'allKelas' => $allKelas,
            'allEkskul' => $allEkskul,
            'jk' => $jk,
            'ekskulId' => $ekskulId,
            'q' => $q,
        ]);
    }

    public function storeKelas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tingkat' => ['required', 'integer', 'between:1,6'],
            'nama_rombel' => ['required', 'string', 'max:30'],
        ]);

        $namaKelas = $data['tingkat'] . ' ' . trim($data['nama_rombel']);
        if (Kelas::whereRaw('LOWER(nama_kelas) = ?', [mb_strtolower($namaKelas)])->exists()) {
            return back()->withErrors(['nama_rombel' => "Kelas {$namaKelas} sudah ada."]);
        }

        Kelas::create([
            'tingkat' => $data['tingkat'],
            'nama_rombel' => trim($data['nama_rombel']),
            'nama_kelas' => $namaKelas,
        ]);

        return back()->with('toast', "Kelas {$namaKelas} berhasil ditambahkan.");
    }

    public function storeSiswa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nis' => ['required', 'string', 'max:30', 'unique:siswa,nis'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'ekskul_ids' => ['nullable', 'array'],
            'ekskul_ids.*' => ['integer', 'exists:ekstrakurikuler,id'],
        ]);

        $username = DB::transaction(function () use ($data) {
            $base = 'wali_' . preg_replace('/[^a-zA-Z0-9]/', '', $data['nis']);
            $uname = $base;
            $i = 1;
            while (User::withTrashed()->where('username', $uname)->exists()) {
                $uname = $base . '_' . $i++;
            }

            $wali = User::create([
                'username' => $uname,
                'password' => Hash::make('wali1234'),
                'nama' => 'Wali ' . trim($data['nama']),
                'role' => 'wali',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $siswa = Siswa::create([
                'wali_user_id' => $wali->id,
                'nis' => trim($data['nis']),
                'nama' => trim($data['nama']),
                'jenis_kelamin' => $data['jenis_kelamin'],
                'kelas_id' => $data['kelas_id'],
                'is_active' => true,
            ]);

            $siswa->ekskul()->sync($data['ekskul_ids'] ?? []);
            return $uname;
        });

        return back()->with('toast', "Siswa {$data['nama']} ditambahkan (akun wali: {$username}, sandi awal: wali1234).");
    }

    public function updateSiswa(Request $request, Siswa $siswa): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nis' => ['required', 'string', 'max:30', 'unique:siswa,nis,' . $siswa->id],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'ekskul_ids' => ['nullable', 'array'],
            'ekskul_ids.*' => ['integer', 'exists:ekstrakurikuler,id'],
        ]);

        DB::transaction(function () use ($siswa, $data) {
            $siswa->update([
                'nama' => trim($data['nama']),
                'nis' => trim($data['nis']),
                'kelas_id' => $data['kelas_id'],
                'jenis_kelamin' => $data['jenis_kelamin'],
            ]);

            $siswa->ekskul()->sync($data['ekskul_ids'] ?? []);

            if ($siswa->wali) {
                $siswa->wali->update(['nama' => 'Wali ' . trim($data['nama'])]);
            }
        });

        return back()->with('toast', "Data siswa {$data['nama']} diperbarui.");
    }
}
