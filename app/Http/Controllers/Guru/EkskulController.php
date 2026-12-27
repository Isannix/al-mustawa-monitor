<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiSiswa;
use App\Models\CatatanKegiatan;
use App\Models\Ekstrakurikuler;
use App\Services\AutoPublishService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EkskulController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $guru = $request->user()->guru()->with('ekskulDibina')->firstOrFail();
        $today = $pub->activeDate();
        $hari = $request->query('hari', 'Semua');
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $managedIds = $guru->ekskulDibina->pluck('id')
            ->merge(Ekstrakurikuler::where('pembina_id', $guru->id)->pluck('id'))
            ->unique();

        $ekskulList = Ekstrakurikuler::with(['pembina.mapel', 'anggota.kelas'])
            ->whereIn('id', $managedIds)
            ->orderBy('nama')
            ->get()
            ->filter(function ($e) use ($hari, $q) {
                if ($hari !== 'Semua' && $e->hari !== $hari) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                return str_contains(mb_strtolower($e->nama . ' ' . $e->hari . ' ' . $e->lokasi . ' ' . ($e->deskripsi ?? '')), $q);
            });

        $absensiToday = AbsensiSiswa::where('tanggal', $today)->get()->keyBy('siswa_id');

        return view('guru.ekskul', [
            'today' => $today,
            'guru' => $guru,
            'ekskulList' => $ekskulList,
            'absensiToday' => $absensiToday,
            'hari' => $hari,
            'q' => $request->query('q', ''),
        ]);
    }

    public function catat(Request $request, Ekstrakurikuler $ekskul, AutoPublishService $pub): RedirectResponse
    {
        $user = $request->user();
        if ($user->role === 'guru') {
            $guru = $user->guru()->firstOrFail();
            if (! $guru->canManageEkskul($ekskul->id)) {
                abort(403, 'Anda bukan pembina ekstrakurikuler ini.');
            }
        }

        $data = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'siswa_ids' => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['integer', 'exists:siswa,id'],
            'statuses' => ['required', 'array'],
            'catatan' => ['nullable', 'array'],
        ]);

        $tanggal = $data['tanggal'] ?: $pub->activeDate();
        $members = $ekskul->anggota()->whereIn('siswa.id', $data['siswa_ids'])->get();

        $saved = DB::transaction(function () use ($members, $ekskul, $tanggal, $data, $user) {
            $count = 0;
            foreach ($members as $siswa) {
                $status = $data['statuses'][$siswa->id] ?? 'Terlaksana';
                if (! in_array($status, ['Terlaksana', 'Belum terlaksana', 'Sakit', 'Izin', 'Alpa'], true)) {
                    $status = 'Terlaksana';
                }
                $note = trim((string) ($data['catatan'][$siswa->id] ?? '')) ?: null;

                CatatanKegiatan::updateOrCreate(
                    [
                        'siswa_id' => $siswa->id,
                        'tanggal' => $tanggal,
                        'nama_kegiatan' => $ekskul->nama,
                    ],
                    [
                        'kelas_id' => $siswa->kelas_id,
                        'ekskul_id' => $ekskul->id,
                        'kategori' => 'Ekskul',
                        'rentang_jam' => $ekskul->rentang_jam,
                        'status' => $status,
                        'catatan' => $note,
                        'recorded_by' => $user->id,
                    ]
                );
                $count++;
            }
            return $count;
        });

        return back()->with('toast', "Catatan ekskul {$ekskul->nama} tersimpan untuk {$saved} anggota lintas kelas.");
    }
}
