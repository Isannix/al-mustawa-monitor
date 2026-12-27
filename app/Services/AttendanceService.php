<?php

namespace App\Services;

use App\Models\AbsensiSiswa;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AttendanceService
{
    /**
     * Simpan absensi seluruh siswa di satu kelas secara atomik tanpa menimpa kelas lain.
     *
     * @param  array<int, array{status: string, catatan?: string|null}>  $entries  Key = siswa_id
     */
    public function saveClassAttendance(int $kelasId, string $tanggal, array $entries, int $recordedBy): int
    {
        $siswaIds = Siswa::where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        $missing = array_diff($siswaIds, array_map('intval', array_keys($entries)));
        if (count($missing) > 0) {
            throw new InvalidArgumentException('Masih ada ' . count($missing) . ' siswa belum dipilih status kehadirannya.');
        }

        return DB::transaction(function () use ($siswaIds, $kelasId, $tanggal, $entries, $recordedBy) {
            $saved = 0;
            foreach ($siswaIds as $sid) {
                $row = $entries[$sid] ?? $entries[(string) $sid];
                AbsensiSiswa::updateOrCreate(
                    ['siswa_id' => $sid, 'tanggal' => $tanggal],
                    [
                        'kelas_id' => $kelasId,
                        'status' => $row['status'],
                        'catatan' => isset($row['catatan']) && trim((string) $row['catatan']) !== '' ? trim((string) $row['catatan']) : null,
                        'recorded_by' => $recordedBy,
                    ]
                );
                $saved++;
            }
            return $saved;
        });
    }

    /**
     * Terapkan 1-klik pengajuan izin/sakit wali murid ke tabel absensi_siswa.
     */
    public function applyPengajuanIzin(PengajuanIzin $izin, int $guruUserId): void
    {
        if ($izin->status !== 'Menunggu') {
            throw new InvalidArgumentException('Pengajuan izin ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($izin, $guruUserId) {
            $siswa = $izin->siswa()->firstOrFail();

            AbsensiSiswa::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'tanggal' => $izin->tanggal->toDateString(),
                ],
                [
                    'kelas_id' => $siswa->kelas_id,
                    'status' => $izin->jenis,
                    'catatan' => $izin->alasan . ' (Info Wali)',
                    'recorded_by' => $guruUserId,
                ]
            );

            $izin->update([
                'status' => 'Diterapkan',
                'applied_by' => $guruUserId,
                'applied_at' => now(),
            ]);
        });
    }

    public function rejectPengajuanIzin(PengajuanIzin $izin, int $guruUserId): void
    {
        if ($izin->status !== 'Menunggu') {
            throw new InvalidArgumentException('Pengajuan izin ini sudah diproses sebelumnya.');
        }

        $izin->update([
            'status' => 'Ditolak',
            'applied_by' => $guruUserId,
            'applied_at' => now(),
        ]);
    }
}
