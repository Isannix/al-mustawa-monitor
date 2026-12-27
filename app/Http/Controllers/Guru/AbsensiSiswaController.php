<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiSiswa;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Services\AttendanceService;
use App\Services\AutoPublishService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AbsensiSiswaController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $guru = $request->user()->guru()->firstOrFail();
        $accessibleKelas = $guru->accessibleKelas();

        $kelasId = (int) $request->query('kelas_id', $guru->wali_kelas_id ?? $accessibleKelas->first()?->id ?? 1);
        if (! $accessibleKelas->contains('id', $kelasId)) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }

        $tanggal = $request->query('tanggal', $pub->activeDate());
        $fStatus = $request->query('status', 'Semua');
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $allSiswa = Siswa::where('kelas_id', $kelasId)->where('is_active', true)->orderBy('nama')->get();
        $existing = AbsensiSiswa::where('kelas_id', $kelasId)->where('tanggal', $tanggal)->get()->keyBy('siswa_id');

        $counts = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
        foreach ($allSiswa as $s) {
            $rec = $existing->get($s->id);
            if ($rec && isset($counts[$rec->status])) {
                $counts[$rec->status]++;
            }
        }

        $siswaList = $allSiswa->filter(function ($s) use ($existing, $fStatus, $q) {
            $rec = $existing->get($s->id);
            if ($fStatus === 'Belum' && $rec) {
                return false;
            }
            if ($fStatus !== 'Semua' && $fStatus !== 'Belum' && (! $rec || $rec->status !== $fStatus)) {
                return false;
            }
            if ($q === '') {
                return true;
            }
            return str_contains(mb_strtolower($s->nama . ' ' . $s->nis . ' ' . ($rec?->catatan ?? '')), $q);
        })->values();

        $pendingIzin = PengajuanIzin::with('siswa')
            ->where('status', 'Menunggu')
            ->where('tanggal', $tanggal)
            ->whereHas('siswa', fn ($sq) => $sq->where('kelas_id', $kelasId))
            ->orderByDesc('created_at')
            ->get();

        return view('guru.absensi-siswa', [
            'guru' => $guru,
            'accessibleKelas' => $accessibleKelas,
            'selectedKelas' => $accessibleKelas->firstWhere('id', $kelasId),
            'kelasId' => $kelasId,
            'tanggal' => $tanggal,
            'fStatus' => $fStatus,
            'q' => $request->query('q', ''),
            'allSiswa' => $allSiswa,
            'siswaList' => $siswaList,
            'existing' => $existing,
            'counts' => $counts,
            'pendingIzin' => $pendingIzin,
        ]);
    }

    public function store(Request $request, AttendanceService $attendance): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'entries' => ['required', 'array'],
            'entries.*.status' => ['required', 'in:Hadir,Izin,Sakit,Alpa'],
            'entries.*.catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $guru = $request->user()->guru()->firstOrFail();
        if (! $guru->canAccessKelas((int) $data['kelas_id'])) {
            abort(403, 'Anda tidak berhak mengisi absensi kelas ini.');
        }

        try {
            $saved = $attendance->saveClassAttendance(
                (int) $data['kelas_id'],
                $data['tanggal'],
                $data['entries'],
                $request->user()->id
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['absensi' => $e->getMessage()]);
        }

        return back()->with('toast', "Absensi {$saved} siswa ({$data['tanggal']}) berhasil disimpan.");
    }

    public function applyIzin(Request $request, PengajuanIzin $izin, AttendanceService $attendance): RedirectResponse
    {
        $guru = $request->user()->guru()->firstOrFail();
        $siswa = $izin->siswa()->firstOrFail();

        if (! $guru->canAccessKelas((int) $siswa->kelas_id)) {
            abort(403, 'Anda tidak memiliki akses terhadap pengajuan siswa ini.');
        }

        try {
            $attendance->applyPengajuanIzin($izin, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['izin' => $e->getMessage()]);
        }

        return back()->with('toast', "Status {$izin->jenis} dan catatan wali diterapkan ke absensi {$siswa->nama}.");
    }

    public function rejectIzin(Request $request, PengajuanIzin $izin, AttendanceService $attendance): RedirectResponse
    {
        $guru = $request->user()->guru()->firstOrFail();
        $siswa = $izin->siswa()->firstOrFail();

        if (! $guru->canAccessKelas((int) $siswa->kelas_id)) {
            abort(403, 'Anda tidak memiliki akses terhadap pengajuan siswa ini.');
        }

        try {
            $attendance->rejectPengajuanIzin($izin, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['izin' => $e->getMessage()]);
        }

        return back()->with('toast', "Pengajuan {$izin->jenis} untuk {$siswa->nama} ditolak.");
    }
}
