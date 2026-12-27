<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiGuru;
use App\Models\AbsensiSiswa;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\InformasiSekolah;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\AutoPublishService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $today = $pub->activeDate();
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $allJadwal = Jadwal::all();
        $liveJad = $allJadwal->filter(fn ($j) => $pub->evaluate($j, $today)['visible'])->count();
        $expJad = $allJadwal->filter(fn ($j) => $pub->evaluate($j, $today)['code'] === 'expired')->count();

        // Tren kehadiran siswa 5 hari terakhir yang memiliki data absensi
        $trendDates = AbsensiSiswa::select('tanggal')
            ->distinct()
            ->orderByDesc('tanggal')
            ->limit(5)
            ->pluck('tanggal')
            ->map(fn ($d) => $d instanceof Carbon ? $d->toDateString() : substr((string) $d, 0, 10))
            ->reverse()
            ->values();

        $trend = $trendDates->map(function (string $tgl) {
            $total = AbsensiSiswa::where('tanggal', $tgl)->count();
            $hadir = AbsensiSiswa::where('tanggal', $tgl)->where('status', 'Hadir')->count();
            $pct = $total > 0 ? (int) round(($hadir * 100) / $total) : 0;
            $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            $c = Carbon::parse($tgl);

            return [
                'tanggal' => $tgl,
                'label' => $dayNames[$c->dayOfWeek] . ' ' . $c->format('d/m'),
                'pct' => $pct,
                'hadir' => $hadir,
                'total' => $total,
            ];
        });

        $infoLive = InformasiSekolah::orderBy('tanggal_mulai')
            ->get()
            ->filter(function ($inf) use ($pub, $today, $q) {
                if (! $pub->evaluate($inf, $today)['visible']) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                return str_contains(mb_strtolower($inf->judul . ' ' . $inf->isi . ' ' . $inf->jenis), $q);
            })
            ->take(5);

        $ekskulList = Ekstrakurikuler::with(['pembina'])
            ->withCount('anggota')
            ->where('is_active', true)
            ->get()
            ->filter(function ($e) use ($q) {
                if ($q === '') {
                    return true;
                }
                return str_contains(mb_strtolower($e->nama . ' ' . $e->hari . ' ' . $e->lokasi . ' ' . ($e->pembina?->nama ?? '')), $q);
            });

        return view('admin.dashboard', [
            'today' => $today,
            'q' => $request->query('q', ''),
            'stats' => [
                'kelas' => Kelas::count(),
                'siswa' => Siswa::where('is_active', true)->count(),
                'absen_siswa_today' => AbsensiSiswa::where('tanggal', $today)->count(),
                'guru' => Guru::count(),
                'guru_hadir_today' => AbsensiGuru::where('tanggal', $today)->where('status', 'Hadir')->count(),
                'guru_rangkap' => Guru::has('ekskulDibina')->count(),
                'ekskul' => Ekstrakurikuler::where('is_active', true)->count(),
                'jadwal_live' => $liveJad,
                'jadwal_exp' => $expJad,
            ],
            'trend' => $trend,
            'infoLive' => $infoLive,
            'ekskulList' => $ekskulList,
        ]);
    }
}
