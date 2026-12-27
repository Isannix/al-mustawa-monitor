<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiGuru;
use App\Services\AutoPublishService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AbsenGuruController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $guru = $request->user()->guru()->firstOrFail();
        $today = $pub->activeDate();
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $todayRecord = AbsensiGuru::where('guru_id', $guru->id)->where('tanggal', $today)->first();

        $riwayat = AbsensiGuru::where('guru_id', $guru->id)
            ->orderByDesc('tanggal')
            ->limit(20)
            ->get()
            ->filter(function ($r) use ($q) {
                if ($q === '') {
                    return true;
                }
                return str_contains(mb_strtolower($r->tanggal->toDateString() . ' ' . $r->status . ' ' . ($r->keterangan ?? '')), $q);
            });

        return view('guru.absen-saya', [
            'today' => $today,
            'guru' => $guru,
            'todayRecord' => $todayRecord,
            'riwayat' => $riwayat,
            'q' => $request->query('q', ''),
        ]);
    }

    public function store(Request $request, AutoPublishService $pub): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Hadir,Izin,Sakit'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] !== 'Hadir' && trim((string) ($data['keterangan'] ?? '')) === '') {
            return back()->withErrors(['keterangan' => 'Keterangan wajib diisi untuk status ' . $data['status'] . '.']);
        }

        $guru = $request->user()->guru()->firstOrFail();
        $today = $pub->activeDate();

        AbsensiGuru::updateOrCreate(
            ['guru_id' => $guru->id, 'tanggal' => $today],
            [
                'status' => $data['status'],
                'jam_masuk' => $data['status'] === 'Hadir' ? now()->format('H:i:s') : null,
                'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
                'is_corrected_by_admin' => false,
                'updated_by' => $request->user()->id,
            ]
        );

        return back()->with('toast', 'Absensi Anda hari ini tercatat: ' . $data['status']);
    }
}
