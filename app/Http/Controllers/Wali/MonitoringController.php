<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Models\AbsensiSiswa;
use App\Models\CatatanKegiatan;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Services\AutoPublishService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $user = $request->user();
        $anakList = Siswa::with(['kelas.waliKelas', 'ekskul.pembina'])
            ->where('wali_user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        abort_if($anakList->isEmpty(), 404, 'Data siswa untuk akun wali ini belum ditemukan.');

        $selectedSiswaId = (int) $request->query('siswa_id', $anakList->first()->id);
        $siswa = Siswa::with(['kelas.waliKelas', 'ekskul.pembina'])->findOrFail($selectedSiswaId);

        // Anti-IDOR Policy enforcement
        Gate::authorize('view', $siswa);

        $today = $pub->activeDate();
        $ref = Carbon::parse($today);
        $weekStart = $ref->copy()->startOfWeek(Carbon::MONDAY);
        $weekDays = [];
        for ($i = 0; $i < 5; $i++) {
            $weekDays[] = $weekStart->copy()->addDays($i)->toDateString();
        }

        $absensiMinggu = AbsensiSiswa::where('siswa_id', $siswa->id)
            ->whereBetween('tanggal', [$weekDays[0], $weekDays[4]])
            ->get()
            ->keyBy(fn ($r) => $r->tanggal->toDateString());

        $counts = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
        $notes = [];
        foreach ($absensiMinggu as $tgl => $rec) {
            if (isset($counts[$rec->status])) {
                $counts[$rec->status]++;
            }
            if ($rec->catatan) {
                $notes[] = Carbon::parse($tgl)->format('d M') . ': ' . $rec->catatan;
            }
        }
        $total = array_sum($counts);
        $pct = $total > 0 ? (int) round(($counts['Hadir'] * 100) / $total) : 0;

        $q = trim((string) $request->query('q', ''));
        $riwayatKegiatan = CatatanKegiatan::where('siswa_id', $siswa->id)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama_kegiatan', 'like', "%{$q}%")
                        ->orWhere('kategori', 'like', "%{$q}%")
                        ->orWhere('status', 'like', "%{$q}%")
                        ->orWhere('catatan', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $riwayatIzin = PengajuanIzin::where('siswa_id', $siswa->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('wali.monitoring', [
            'today' => $today,
            'anakList' => $anakList,
            'siswa' => $siswa,
            'weekDays' => $weekDays,
            'absensiMinggu' => $absensiMinggu,
            'counts' => $counts,
            'pct' => $pct,
            'notes' => $notes,
            'riwayatKegiatan' => $riwayatKegiatan,
            'riwayatIzin' => $riwayatIzin,
            'q' => $q,
        ]);
    }

    public function showAnak(Request $request, Siswa $siswa, AutoPublishService $pub): View
    {
        Gate::authorize('view', $siswa);
        $request->merge(['siswa_id' => $siswa->id]);
        return $this->index($request, $pub);
    }

    public function storeIzin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', 'in:Sakit,Izin'],
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Alasan sakit atau izin wajib diisi.',
        ]);

        $siswa = Siswa::findOrFail($data['siswa_id']);
        Gate::authorize('view', $siswa);

        $duplicate = PengajuanIzin::where('siswa_id', $siswa->id)
            ->where('tanggal', $data['tanggal'])
            ->whereIn('status', ['Menunggu', 'Diterapkan'])
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['tanggal' => 'Sudah ada pemberitahuan sakit atau izin aktif untuk tanggal tersebut.']);
        }

        PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'wali_user_id' => $request->user()->id,
            'tanggal' => $data['tanggal'],
            'jenis' => $data['jenis'],
            'alasan' => trim($data['alasan']),
            'status' => 'Menunggu',
        ]);

        return back()->with('toast', "Pemberitahuan {$data['jenis']} untuk {$siswa->nama} terkirim ke guru.");
    }
}
