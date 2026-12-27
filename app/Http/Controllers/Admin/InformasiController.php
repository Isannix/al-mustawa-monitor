<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\InformasiSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InformasiController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInfo($request);
        $data['created_by'] = $request->user()->id;
        $data['manual_active'] = true;

        InformasiSekolah::create($data);

        return back()->with('toast', 'Informasi sekolah dipublikasikan.');
    }

    public function update(Request $request, InformasiSekolah $informasi): RedirectResponse
    {
        $data = $this->validateInfo($request);
        $informasi->update($data);

        return back()->with('toast', 'Informasi sekolah diperbarui.');
    }

    public function toggleAuto(Request $request, InformasiSekolah $informasi): RedirectResponse
    {
        if ($request->input('mode') === 'manual') {
            $informasi->update(['manual_active' => ! $informasi->manual_active]);
            return back()->with('toast', 'Status manual informasi diperbarui.');
        }

        $informasi->update(['auto_publish' => ! $informasi->auto_publish]);
        return back()->with('toast', 'Auto-Publish informasi ' . ($informasi->auto_publish ? 'ON' : 'OFF') . '.');
    }

    public function destroy(Request $request, InformasiSekolah $informasi): RedirectResponse
    {
        $snapshot = $informasi->toArray();
        $informasi->delete();
        AuditLog::record('DELETE_INFORMASI', 'informasi_sekolah', $snapshot['id'], $snapshot, null, $request);
        return back()->with('toast', 'Informasi sekolah dihapus.');
    }

    private function validateInfo(Request $request): array
    {
        $rules = [
            'jenis' => ['required', 'in:Libur Nasional,Libur Sekolah,Kegiatan Sekolah,Pengumuman,Info Ekskul'],
            'judul' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'isi' => ['required', 'string'],
            'auto_publish' => ['nullable', 'boolean'],
            'publish_at' => ['nullable', 'date_format:Y-m-d'],
            'expire_at' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('publish_at')) {
            $rules['expire_at'][] = 'after_or_equal:publish_at';
        }

        $data = $request->validate($rules);
        $data['auto_publish'] = $request->boolean('auto_publish');
        return $data;
    }
}
