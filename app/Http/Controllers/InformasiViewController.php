<?php

namespace App\Http\Controllers;

use App\Models\InformasiSekolah;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Services\AutoPublishService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InformasiViewController extends Controller
{
    private const HARI_ORDER = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];

    public function index(Request $request, AutoPublishService $pub): View
    {
        $user = $request->user();
        $today = $pub->activeDate();
        $tab = $request->query('tab', 'info');
        $jenis = $request->query('jenis', 'Semua');
        $status = $request->query('status', 'Aktif');
        $hari = $request->query('hari', '');
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $allKelas = Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get();
        $defaultKelasId = match ($user->role) {
            'wali' => $user->anakList()->first()?->kelas_id ?? 1,
            'guru' => $user->guru?->wali_kelas_id ?? $user->guru?->accessibleKelas()->first()?->id ?? 1,
            default => $allKelas->first()?->id ?? 1,
        };
        $kelasId = $user->role === 'wali'
            ? $defaultKelasId
            : (int) $request->query('kelas_id', $defaultKelasId);

        $infoList = InformasiSekolah::orderBy('tanggal_mulai')
            ->get()
            ->map(function ($inf) use ($pub, $today) {
                $inf->pub_eval = $pub->evaluate($inf, $today);
                return $inf;
            })
            ->filter(function ($inf) use ($user, $jenis, $status, $q) {
                if ($user->role !== 'admin' && ! $inf->pub_eval['visible']) {
                    return false;
                }
                if ($user->role === 'admin' && $status === 'Aktif' && ! $inf->pub_eval['visible']) {
                    return false;
                }
                if ($jenis !== 'Semua' && $inf->jenis !== $jenis) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                return str_contains(mb_strtolower($inf->judul . ' ' . $inf->isi . ' ' . $inf->jenis), $q);
            })
            ->values();

        $jadwalList = Jadwal::with(['guru', 'kelas'])
            ->where('kelas_id', $kelasId)
            ->when($hari !== '', fn ($query) => $query->where('hari', $hari))
            ->get()
            ->filter(function ($j) use ($pub, $today, $q) {
                if (! $pub->evaluate($j, $today)['visible']) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                return str_contains(mb_strtolower($j->hari . ' ' . $j->nama_kegiatan . ' ' . $j->kategori . ' ' . ($j->guru?->nama ?? '')), $q);
            })
            ->sortBy(fn ($j) => (self::HARI_ORDER[$j->hari] ?? 9) . '_' . $j->jam_mulai)
            ->values();

        return view('shared.informasi', [
            'today' => $today,
            'tab' => $tab,
            'jenis' => $jenis,
            'status' => $status,
            'hari' => $hari,
            'q' => $request->query('q', ''),
            'kelasId' => $kelasId,
            'selectedKelas' => $allKelas->firstWhere('id', $kelasId),
            'allKelas' => $allKelas,
            'infoList' => $infoList,
            'jadwalList' => $jadwalList,
        ]);
    }
}
