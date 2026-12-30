<?php

namespace App\Services;

use App\Models\Jadwal;

class ScheduleConflictService
{
    /**
     * Cek bentrok jadwal 3 lapis:
     * 1. Validasi waktu (jam_mulai < jam_selesai).
     * 2. Bentrok kelas yang sama pada hari & jam overlap (hanya jadwal aktif).
     * 3. Bentrok guru yang sama di kelas lain pada hari & jam overlap (hanya jadwal aktif).
     *
     * @return string|null Pesan error jika bentrok, null jika aman.
     */
    public function checkConflict(array $data, ?int $ignoreId = null): ?string
    {
        $mulai = $this->normalizeTime($data['jam_mulai']);
        $selesai = $this->normalizeTime($data['jam_selesai']);

        if ($mulai >= $selesai) {
            return 'Jam mulai harus lebih awal dari jam selesai.';
        }

        $kelasId = (int) $data['kelas_id'];
        $guruId = isset($data['guru_id']) && $data['guru_id'] !== '' ? (int) $data['guru_id'] : null;
        $hari = $data['hari'];

        $candidates = Jadwal::with(['kelas', 'guru'])
            ->where('hari', $hari)
            ->where('manual_active', true)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($kelasId, $guruId) {
                $q->where('kelas_id', $kelasId);
                if ($guruId) {
                    $q->orWhere('guru_id', $guruId);
                }
            })
            ->get();

        foreach ($candidates as $existing) {
            $exMulai = $this->normalizeTime($existing->jam_mulai);
            $exSelesai = $this->normalizeTime($existing->jam_selesai);

            if (! ($mulai < $exSelesai && $selesai > $exMulai)) {
                continue;
            }

            if ((int) $existing->kelas_id === $kelasId) {
                return sprintf(
                    'Bentrok jam di kelas ini dengan %s (%s-%s).',
                    $existing->nama_kegiatan,
                    substr($exMulai, 0, 5),
                    substr($exSelesai, 0, 5)
                );
            }

            if ($guruId && (int) $existing->guru_id === $guruId && (int) $existing->kelas_id !== $kelasId) {
                return sprintf(
                    'Bentrok jadwal guru: %s sudah mengajar di Kelas %s (%s-%s).',
                    $existing->guru?->nama ?? 'Guru',
                    $existing->kelas?->nama_kelas ?? '-',
                    substr($exMulai, 0, 5),
                    substr($exSelesai, 0, 5)
                );
            }
        }

        return null;
    }

    private function normalizeTime(string $time): string
    {
        $clean = str_replace('.', ':', trim($time));
        return strlen($clean) === 5 ? $clean . ':00' : $clean;
    }
}
