<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\KegiatanMaster;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\AutoPublishService;
use App\Services\ScheduleConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    private const HARI_ORDER = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];

    public function index(Request $request, AutoPublishService $pub): View
    {
        $today = $pub->activeDate();
        $allKelas = Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get();
        $kelasId = (int) $request->query('kelas_id', $allKelas->first()?->id ?? 1);
        $hari = $request->query('hari', '');
        $kategori = $request->query('kategori', 'Semua');
        $pubFilter = $request->query('status', 'Aktif');
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $rows = Jadwal::with(['guru', 'kelas'])
            ->where('kelas_id', $kelasId)
            ->when($hari !== '', fn ($query) => $query->where('hari', $hari))
            ->when($kategori !== 'Semua', fn ($query) => $query->where('kategori', $kategori))
            ->get()
            ->map(function ($j) use ($pub, $today) {
                $j->pub_eval = $pub->evaluate($j, $today);
                return $j;
            })
            ->filter(function ($j) use ($pubFilter, $q) {
                $ev = $j->pub_eval;
                if ($pubFilter === 'Aktif' && ! $ev['visible']) {
                    return false;
                }
                if ($pubFilter === 'Terjadwal' && $ev['code'] !== 'scheduled') {
                    return false;
                }
                if ($pubFilter === 'Kadaluarsa' && $ev['code'] !== 'expired') {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                $hay = mb_strtolower($j->hari . ' ' . $j->nama_kegiatan . ' ' . $j->kategori . ' ' . ($j->guru?->nama ?? '') . ' ' . $ev['label']);
                return str_contains($hay, $q);
            })
            ->sortBy(fn ($j) => (self::HARI_ORDER[$j->hari] ?? 9) . '_' . $j->jam_mulai)
            ->values();

        return view('admin.jadwal', [
            'today' => $today,
            'rows' => $rows,
            'selectedKelas' => $allKelas->firstWhere('id', $kelasId) ?? $allKelas->first(),
            'allKelas' => $allKelas,
            'allGuru' => Guru::orderBy('nama')->get(),
            'allKegiatan' => KegiatanMaster::where('is_active', true)->orderBy('nama')->get(),
            'allEkskul' => Ekstrakurikuler::where('is_active', true)->orderBy('nama')->get(),
            'kelasId' => $kelasId,
            'hari' => $hari,
            'kategori' => $kategori,
            'pubFilter' => $pubFilter,
            'q' => $request->query('q', ''),
        ]);
    }

    public function store(Request $request, ScheduleConflictService $conflict): RedirectResponse
    {
        $data = $this->validateJadwal($request);

        if ($err = $conflict->checkConflict($data)) {
            return back()->withInput()->withErrors(['jadwal' => $err]);
        }

        $ta = TahunAjaran::aktif();
        [$namaKeg, $kegId, $eksId] = $this->resolveKegiatan($data);

        Jadwal::create([
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $data['kelas_id'],
            'hari' => $data['hari'],
            'jam_mulai' => $data['jam_mulai'] . ':00',
            'jam_selesai' => $data['jam_selesai'] . ':00',
            'kategori' => $data['kategori'],
            'kegiatan_id' => $kegId,
            'ekskul_id' => $eksId,
            'nama_kegiatan' => $namaKeg,
            'guru_id' => $data['guru_id'] ?: null,
            'auto_publish' => $data['auto_publish'],
            'publish_at' => $data['publish_at'] ?: null,
            'expire_at' => $data['expire_at'] ?: null,
            'manual_active' => true,
        ]);

        return back()->with('toast', 'Jadwal baru berhasil ditambahkan.');
    }

    public function update(Request $request, Jadwal $jadwal, ScheduleConflictService $conflict): RedirectResponse
    {
        $data = $this->validateJadwal($request);

        if ($err = $conflict->checkConflict($data, $jadwal->id)) {
            return back()->withInput()->withErrors(['jadwal' => $err]);
        }

        [$namaKeg, $kegId, $eksId] = $this->resolveKegiatan($data);

        $jadwal->update([
            'kelas_id' => $data['kelas_id'],
            'hari' => $data['hari'],
            'jam_mulai' => $data['jam_mulai'] . ':00',
            'jam_selesai' => $data['jam_selesai'] . ':00',
            'kategori' => $data['kategori'],
            'kegiatan_id' => $kegId,
            'ekskul_id' => $eksId,
            'nama_kegiatan' => $namaKeg,
            'guru_id' => $data['guru_id'] ?: null,
            'auto_publish' => $data['auto_publish'],
            'publish_at' => $data['publish_at'] ?: null,
            'expire_at' => $data['expire_at'] ?: null,
        ]);

        return back()->with('toast', 'Jadwal berhasil diperbarui.');
    }

    public function toggleAuto(Request $request, Jadwal $jadwal): RedirectResponse
    {
        if ($request->input('mode') === 'manual') {
            $jadwal->update(['manual_active' => ! $jadwal->manual_active]);
            return back()->with('toast', 'Status manual jadwal diperbarui.');
        }

        $jadwal->update(['auto_publish' => ! $jadwal->auto_publish]);
        return back()->with('toast', 'Auto-Publish ' . ($jadwal->auto_publish ? 'ON' : 'OFF') . " untuk {$jadwal->nama_kegiatan}.");
    }

    public function destroy(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $snapshot = $jadwal->toArray();
        $jadwal->delete();
        AuditLog::record('DELETE_JADWAL', 'jadwal', $snapshot['id'], $snapshot, null, $request);
        return back()->with('toast', 'Jadwal berhasil dihapus.');
    }

    private function validateJadwal(Request $request): array
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'kategori' => ['required', 'in:Pembelajaran,Pembiasaan,Ekskul'],
            'kegiatan_id' => ['nullable', 'exists:kegiatan_master,id'],
            'ekskul_id' => ['nullable', 'exists:ekstrakurikuler,id'],
            'nama_kegiatan' => ['nullable', 'string', 'max:120'],
            'guru_id' => ['nullable', 'exists:guru,id'],
            'auto_publish' => ['nullable', 'boolean'],
            'publish_at' => ['nullable', 'date_format:Y-m-d'],
            'expire_at' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $data['auto_publish'] = $request->boolean('auto_publish');
        return $data;
    }

    private function resolveKegiatan(array $data): array
    {
        if ($data['kategori'] === 'Ekskul' && ! empty($data['ekskul_id'])) {
            $eks = Ekstrakurikuler::find($data['ekskul_id']);
            return [$eks?->nama ?? ($data['nama_kegiatan'] ?: 'Ekstrakurikuler'), null, $eks?->id];
        }

        if (! empty($data['kegiatan_id'])) {
            $km = KegiatanMaster::find($data['kegiatan_id']);
            return [$km?->nama ?? ($data['nama_kegiatan'] ?: 'Kegiatan'), $km?->id, null];
        }

        return [trim((string) ($data['nama_kegiatan'] ?: 'Kegiatan Khusus')), null, null];
    }
}
