<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiSiswa;
use App\Models\CatatanKegiatan;
use App\Models\Jadwal;
use App\Models\Siswa;
use App\Services\AutoPublishService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CatatanKegiatanController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $guru = $request->user()->guru()->firstOrFail();
        $accessibleKelas = $guru->accessibleKelas();

        $kelasId = (int) $request->query('kelas_id', $guru->wali_kelas_id ?? $accessibleKelas->first()?->id ?? 1);
        if (! $accessibleKelas->contains('id', $kelasId)) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }

        $today = $pub->activeDate();
        $modalDate = $request->query('modal_tanggal', $today);
        $fTgl = $request->query('tanggal', '');
        $fKat = $request->query('kategori', 'Semua');
        $fSt = $request->query('status', 'Semua');
        $q = trim((string) $request->query('q', ''));

        $catatanList = CatatanKegiatan::with('siswa')
            ->where('kelas_id', $kelasId)
            ->when($fTgl !== '', fn ($query) => $query->where('tanggal', $fTgl))
            ->when($fKat !== 'Semua', fn ($query) => $query->where('kategori', $fKat))
            ->when($fSt !== 'Semua', fn ($query) => $query->where('status', $fSt))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama_kegiatan', 'like', "%{$q}%")
                        ->orWhere('catatan', 'like', "%{$q}%")
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('nama', 'like', "%{$q}%"));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $hariModal = $hariList[Carbon::parse($modalDate)->dayOfWeek];

        $jadwalModal = Jadwal::where('kelas_id', $kelasId)
            ->where('hari', $hariModal)
            ->orderBy('jam_mulai')
            ->get()
            ->filter(fn ($j) => $pub->evaluate($j, $modalDate)['visible'])
            ->values();

        $siswaKelas = Siswa::where('kelas_id', $kelasId)->where('is_active', true)->orderBy('nama')->get();
        $absensiModal = AbsensiSiswa::where('kelas_id', $kelasId)->where('tanggal', $modalDate)->get()->keyBy('siswa_id');

        return view('guru.kegiatan', [
            'guru' => $guru,
            'accessibleKelas' => $accessibleKelas,
            'selectedKelas' => $accessibleKelas->firstWhere('id', $kelasId),
            'kelasId' => $kelasId,
            'today' => $today,
            'modalDate' => $modalDate,
            'fTgl' => $fTgl,
            'fKat' => $fKat,
            'fSt' => $fSt,
            'q' => $q,
            'catatanList' => $catatanList,
            'jadwalModal' => $jadwalModal,
            'siswaKelas' => $siswaKelas,
            'absensiModal' => $absensiModal,
        ]);
    }

    public function storeBatch(Request $request, AutoPublishService $pub): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'target_jadwal' => ['required', 'string'],
            'siswa_ids' => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['integer', 'exists:siswa,id'],
            'statuses' => ['required', 'array'],
            'catatan' => ['nullable', 'array'],
        ]);

        $guru = $request->user()->guru()->firstOrFail();
        $kelasId = (int) $data['kelas_id'];
        if (! $guru->canAccessKelas($kelasId)) {
            abort(403, 'Anda tidak berhak mencatat kegiatan kelas ini.');
        }

        $hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $hari = $hariList[Carbon::parse($data['tanggal'])->dayOfWeek];

        if ($data['target_jadwal'] === 'ALL') {
            $targets = Jadwal::where('kelas_id', $kelasId)
                ->where('hari', $hari)
                ->orderBy('jam_mulai')
                ->get()
                ->filter(fn ($j) => $pub->evaluate($j, $data['tanggal'])['visible'])
                ->values();
        } else {
            $single = Jadwal::where('kelas_id', $kelasId)->find((int) $data['target_jadwal']);
            $targets = ($single && $pub->evaluate($single, $data['tanggal'])['visible'])
                ? collect([$single])
                : collect();
        }

        if ($targets->isEmpty()) {
            return back()->withErrors(['kegiatan' => 'Tidak ada jadwal aktif pada hari tersebut untuk dicatat.']);
        }

        $validSiswaIds = Siswa::where('kelas_id', $kelasId)
            ->whereIn('id', $data['siswa_ids'])
            ->pluck('id');

        $count = DB::transaction(function () use ($validSiswaIds, $targets, $kelasId, $data, $request) {
            $n = 0;
            foreach ($validSiswaIds as $sid) {
                $status = $data['statuses'][$sid] ?? 'Terlaksana';
                if (! in_array($status, ['Terlaksana', 'Belum terlaksana', 'Sakit', 'Izin', 'Alpa'], true)) {
                    $status = 'Terlaksana';
                }
                $note = trim((string) ($data['catatan'][$sid] ?? '')) ?: null;

                foreach ($targets as $j) {
                    CatatanKegiatan::updateOrCreate(
                        [
                            'siswa_id' => $sid,
                            'tanggal' => $data['tanggal'],
                            'nama_kegiatan' => $j->nama_kegiatan,
                        ],
                        [
                            'kelas_id' => $kelasId,
                            'jadwal_id' => $j->id,
                            'ekskul_id' => $j->ekskul_id,
                            'kategori' => $j->kategori,
                            'rentang_jam' => $j->rentang_jam,
                            'status' => $status,
                            'catatan' => $note,
                            'recorded_by' => $request->user()->id,
                        ]
                    );
                    $n++;
                }
            }
            return $n;
        });

        return back()->with('toast', "Tersimpan {$count} catatan kegiatan ({$validSiswaIds->count()} siswa x {$targets->count()} kegiatan).");
    }
}
