<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ekstrakurikuler;
use App\Models\Jadwal;
use Illuminate\Support\Facades\DB;

class EkskulService
{
    /**
     * Hapus ekstrakurikuler beserta seluruh relasi (guru_ekskul, siswa_ekskul, dan jadwal Ekskul terkait)
     * dalam satu transaksi atomik.
     */
    public function deleteWithCleanup(Ekstrakurikuler $ekskul): void
    {
        DB::transaction(function () use ($ekskul) {
            $snapshot = $ekskul->toArray();

            $ekskul->pembinaList()->detach();
            $ekskul->anggota()->detach();

            Jadwal::where('ekskul_id', $ekskul->id)
                ->orWhere(function ($q) use ($ekskul) {
                    $q->where('kategori', 'Ekskul')->where('nama_kegiatan', $ekskul->nama);
                })
                ->delete();

            $ekskul->delete();

            AuditLog::record('DELETE_EKSKUL', 'ekstrakurikuler', $snapshot['id'], $snapshot, null);
        });
    }
}
