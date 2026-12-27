<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiGuru;
use App\Models\AbsensiSiswa;
use App\Models\Jadwal;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Services\AutoPublishService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $guru = $request->user()->guru()->with(['waliKelas', 'mapel', 'ekskulDibina'])->firstOrFail();
        $today = $pub->activeDate();
        $accessibleKelas = $guru->accessibleKelas();

        $activeKelasId = (int) $request->query('kelas_id', $guru->wali_kelas_id ?? $accessibleKelas->first()?->id ?? 1);
        if (! $accessibleKelas->contains('id', $activeKelasId)) {
            $activeKelasId = $accessibleKelas->first()->id;
        }
        $activeKelas = $accessibleKelas->firstWhere('id', $activeKelasId);

        $hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $hariIni = $hariList[Carbon::parse($today)->dayOfWeek];
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $jadwalQuery = Jadwal::with(['kelas', 'guru'])->where('hari', $hariIni);
        if ($guru->wali_kelas_id) {
            $jadwalQuery->where('kelas_id', $activeKelasId);
        } else {
            $jadwalQuery->where('guru_id', $guru->id);
        }

        $jadwalHariIni = $jadwalQuery->orderBy('jam_mulai')
            ->get()
            ->filter(function ($j) use ($pub, $today, $q) {
                if (! $pub->evaluate($j, $today)['visible']) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                return str_contains(mb_strtolower($j->nama_kegiatan . ' ' . $j->kategori . ' ' . ($j->kelas?->nama_kelas ?? '')), $q);
            })
            ->values();

        $siswaKelas = Siswa::where('kelas_id', $activeKelasId)->where('is_active', true)->orderBy('nama')->get();
        $absensiSiswaToday = AbsensiSiswa::where('kelas_id', $activeKelasId)->where('tanggal', $today)->get()->keyBy('siswa_id');
        $absenSaya = AbsensiGuru::where('guru_id', $guru->id)->where('tanggal', $today)->first();

        $pendingIzin = PengajuanIzin::with('siswa')
            ->where('status', 'Menunggu')
            ->whereHas('siswa', fn ($sq) => $sq->where('kelas_id', $activeKelasId))
            ->orderByDesc('created_at')
            ->get();

        return view('guru.dashboard', [
            'today' => $today,
            'hariIni' => $hariIni,
            'guru' => $guru,
            'accessibleKelas' => $accessibleKelas,
            'activeKelas' => $activeKelas,
            'siswaKelas' => $siswaKelas,
            'absensiSiswaToday' => $absensiSiswaToday,
            'absenSaya' => $absenSaya,
            'pendingIzin' => $pendingIzin,
            'jadwalHariIni' => $jadwalHariIni,
            'q' => $request->query('q', ''),
        ]);
    }
}
