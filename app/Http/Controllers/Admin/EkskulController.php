<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Services\AutoPublishService;
use App\Services\EkskulService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EkskulController extends Controller
{
    public function index(Request $request, AutoPublishService $pub): View
    {
        $hari = $request->query('hari', 'Semua');
        $status = $request->query('status', 'Semua');
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $ekskulList = Ekstrakurikuler::with(['pembina.mapel', 'anggota.kelas'])
            ->orderBy('nama')
            ->get()
            ->filter(function ($e) use ($hari, $status, $q) {
                if ($hari !== 'Semua' && $e->hari !== $hari) {
                    return false;
                }
                if ($status === 'Aktif' && ! $e->is_active) {
                    return false;
                }
                if ($status === 'Nonaktif' && $e->is_active) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                $hay = mb_strtolower($e->nama . ' ' . $e->hari . ' ' . $e->lokasi . ' ' . ($e->deskripsi ?? '') . ' ' . ($e->pembina?->nama ?? ''));
                return str_contains($hay, $q);
            });

        return view('admin.ekskul', [
            'today' => $pub->activeDate(),
            'ekskulList' => $ekskulList,
            'allGuru' => Guru::with('waliKelas')->orderBy('nama')->get(),
            'totalPeserta' => Ekstrakurikuler::withCount('anggota')->get()->sum('anggota_count'),
            'totalPembina' => Guru::has('ekskulDibina')->count(),
            'hari' => $hari,
            'status' => $status,
            'q' => $request->query('q', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:ekstrakurikuler,nama'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['required', 'string', 'max:100'],
            'pembina_id' => ['required', 'exists:guru,id'],
            'kuota' => ['required', 'integer', 'between:1,200'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $ekskul = Ekstrakurikuler::create([
                'nama' => trim($data['nama']),
                'hari' => $data['hari'],
                'jam_mulai' => $data['jam_mulai'] . ':00',
                'jam_selesai' => $data['jam_selesai'] . ':00',
                'lokasi' => trim($data['lokasi']),
                'pembina_id' => $data['pembina_id'],
                'kuota' => $data['kuota'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $ekskul->pembinaList()->syncWithoutDetaching([$data['pembina_id']]);
        });

        return back()->with('toast', "Ekstrakurikuler {$data['nama']} ditambahkan.");
    }

    public function update(Request $request, Ekstrakurikuler $ekskul): RedirectResponse
    {
        $currentMembers = $ekskul->anggota()->count();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:ekstrakurikuler,nama,' . $ekskul->id],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['required', 'string', 'max:100'],
            'pembina_id' => ['required', 'exists:guru,id'],
            'kuota' => ['required', 'integer', 'between:' . max(1, $currentMembers) . ',200'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'kuota.between' => "Kuota tidak boleh lebih kecil dari jumlah anggota terdaftar saat ini ({$currentMembers} siswa).",
        ]);

        DB::transaction(function () use ($ekskul, $data, $request) {
            $oldPembina = $ekskul->pembina_id;

            $ekskul->update([
                'nama' => trim($data['nama']),
                'hari' => $data['hari'],
                'jam_mulai' => $data['jam_mulai'] . ':00',
                'jam_selesai' => $data['jam_selesai'] . ':00',
                'lokasi' => trim($data['lokasi']),
                'pembina_id' => $data['pembina_id'],
                'kuota' => $data['kuota'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($oldPembina && (int) $oldPembina !== (int) $data['pembina_id']) {
                $ekskul->pembinaList()->detach($oldPembina);
            }
            $ekskul->pembinaList()->syncWithoutDetaching([$data['pembina_id']]);
        });

        return back()->with('toast', "Ekstrakurikuler {$data['nama']} diperbarui.");
    }

    public function destroy(Ekstrakurikuler $ekskul, EkskulService $service): RedirectResponse
    {
        $nama = $ekskul->nama;
        $service->deleteWithCleanup($ekskul);

        return back()->with('toast', "Ekstrakurikuler {$nama} beserta relasinya berhasil dihapus.");
    }
}
