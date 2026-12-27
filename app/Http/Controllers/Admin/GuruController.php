<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiGuru;
use App\Models\AuditLog;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\KegiatanMaster;
use App\Models\Kelas;
use App\Models\User;
use App\Services\AutoPublishService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $today = $pub->activeDate();
        $fTk = $request->query('tingkat', 'Semua');
        $fRole = $request->query('peran', 'Semua');
        $fAbs = $request->query('absen', 'Semua');
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $absToday = AbsensiGuru::where('tanggal', $today)->get()->keyBy('guru_id');

        $guruList = Guru::with(['waliKelas', 'mapel', 'ekskulDibina', 'user'])
            ->orderBy('nip')
            ->get()
            ->filter(function ($g) use ($fTk, $fRole, $fAbs, $q, $absToday) {
                $abs = $absToday->get($g->id);
                if ($fTk === 'NonWali' && $g->wali_kelas_id) {
                    return false;
                }
                if ($fTk !== 'Semua' && $fTk !== 'NonWali' && (string) ($g->waliKelas?->tingkat ?? '') !== $fTk) {
                    return false;
                }
                if ($fRole === 'Rangkap' && $g->ekskulDibina->isEmpty()) {
                    return false;
                }
                if ($fRole === 'Mapel' && $g->ekskulDibina->isNotEmpty()) {
                    return false;
                }
                if ($fAbs === 'Hadir' && (! $abs || $abs->status !== 'Hadir')) {
                    return false;
                }
                if ($fAbs === 'Belum' && $abs) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                $hay = mb_strtolower(
                    $g->nama . ' ' . $g->nip . ' ' .
                    ($g->waliKelas?->nama_kelas ?? '') . ' ' .
                    $g->mapel->pluck('nama')->implode(' ') . ' ' .
                    $g->ekskulDibina->pluck('nama')->implode(' ')
                );
                return str_contains($hay, $q);
            });

        return view('admin.guru', [
            'today' => $today,
            'guruList' => $guruList,
            'absToday' => $absToday,
            'allKelas' => Kelas::with('waliKelas')->orderBy('tingkat')->orderBy('nama_kelas')->get(),
            'allMapel' => KegiatanMaster::where('is_active', true)->orderBy('nama')->get(),
            'allEkskul' => Ekstrakurikuler::orderBy('nama')->get(),
            'fTk' => $fTk,
            'fRole' => $fRole,
            'fAbs' => $fAbs,
            'q' => $request->query('q', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nip' => ['required', 'string', 'max:30', 'unique:guru,nip'],
            'wali_kelas_id' => ['nullable', 'exists:kelas,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'mapel_ids' => ['nullable', 'array'],
            'mapel_ids.*' => ['integer', 'exists:kegiatan_master,id'],
            'ekskul_ids' => ['nullable', 'array'],
            'ekskul_ids.*' => ['integer', 'exists:ekstrakurikuler,id'],
        ]);

        $username = DB::transaction(function () use ($data) {
            $base = 'guru_' . mb_strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['nip']));
            $uname = $base;
            $i = 1;
            while (User::withTrashed()->where('username', $uname)->exists()) {
                $uname = $base . '_' . $i++;
            }

            if (! empty($data['wali_kelas_id'])) {
                Guru::where('wali_kelas_id', $data['wali_kelas_id'])->update(['wali_kelas_id' => null]);
            }

            $user = User::create([
                'username' => $uname,
                'password' => Hash::make('guru1234'),
                'nama' => trim($data['nama']),
                'role' => 'guru',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $guru = Guru::create([
                'user_id' => $user->id,
                'nip' => trim($data['nip']),
                'nama' => trim($data['nama']),
                'wali_kelas_id' => $data['wali_kelas_id'] ?: null,
                'no_hp' => $data['no_hp'] ?? null,
            ]);

            $guru->mapel()->sync($data['mapel_ids'] ?? []);
            $guru->ekskulDibina()->sync($data['ekskul_ids'] ?? []);

            return $uname;
        });

        return back()->with('toast', "Guru {$data['nama']} ditambahkan (akun: {$username}, sandi awal: guru1234).");
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nip' => ['required', 'string', 'max:30', 'unique:guru,nip,' . $guru->id],
            'wali_kelas_id' => ['nullable', 'exists:kelas,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'mapel_ids' => ['nullable', 'array'],
            'mapel_ids.*' => ['integer', 'exists:kegiatan_master,id'],
            'ekskul_ids' => ['nullable', 'array'],
            'ekskul_ids.*' => ['integer', 'exists:ekstrakurikuler,id'],
        ]);

        DB::transaction(function () use ($guru, $data) {
            if (! empty($data['wali_kelas_id'])) {
                Guru::where('wali_kelas_id', $data['wali_kelas_id'])
                    ->where('id', '!=', $guru->id)
                    ->update(['wali_kelas_id' => null]);
            }

            $guru->update([
                'nama' => trim($data['nama']),
                'nip' => trim($data['nip']),
                'wali_kelas_id' => $data['wali_kelas_id'] ?: null,
                'no_hp' => $data['no_hp'] ?? null,
            ]);

            $guru->mapel()->sync($data['mapel_ids'] ?? []);
            $guru->ekskulDibina()->sync($data['ekskul_ids'] ?? []);

            if ($guru->user) {
                $guru->user->update(['nama' => trim($data['nama'])]);
            }
        });

        return back()->with('toast', "Data guru {$data['nama']} diperbarui.");
    }

    public function koreksiAbsen(Request $request, Guru $guru, AutoPublishService $pub): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', 'in:Hadir,Izin,Sakit,Alpa'],
            'jam_masuk' => ['nullable', 'string', 'max:8'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $tgl = $data['tanggal'] ?: $pub->activeDate();
        $old = AbsensiGuru::where('guru_id', $guru->id)->where('tanggal', $tgl)->first()?->toArray();

        $jam = null;
        if ($data['status'] === 'Hadir' && ! empty($data['jam_masuk'])) {
            $clean = str_replace('.', ':', trim($data['jam_masuk']));
            if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $clean)) {
                $jam = strlen($clean) === 5 ? $clean . ':00' : $clean;
            }
        }

        $record = AbsensiGuru::updateOrCreate(
            ['guru_id' => $guru->id, 'tanggal' => $tgl],
            [
                'status' => $data['status'],
                'jam_masuk' => $jam,
                'keterangan' => $data['keterangan'] ?: 'Dikoreksi oleh admin',
                'is_corrected_by_admin' => true,
                'updated_by' => $request->user()->id,
            ]
        );

        AuditLog::record('KOREKSI_ABSEN_GURU', 'absensi_guru', $record->id, $old, $record->toArray(), $request);

        return back()->with('toast', "Absensi {$guru->nama} ({$tgl}) berhasil dikoreksi.");
    }
}
