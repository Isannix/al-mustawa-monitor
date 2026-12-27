<?php

namespace App\Services;

use App\Models\AbsensiGuru;
use App\Models\AbsensiSiswa;
use App\Models\CatatanKegiatan;
use App\Models\Guru;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RecapService
{
    public function resolveDates(string $periode, ?string $start = null, ?string $end = null, ?string $refDate = null): array
    {
        $ref = Carbon::parse($refDate ?: now()->toDateString());

        if ($periode === 'hari') {
            $d = $ref->toDateString();
            return [$d, $d, [$d]];
        }

        if ($periode === 'bulan') {
            $s = $ref->copy()->startOfMonth();
            $e = $ref->copy()->endOfMonth();
        } elseif ($periode === 'kustom' && $start && $end) {
            $s = Carbon::parse($start);
            $e = Carbon::parse($end);
            if ($s->gt($e)) {
                [$s, $e] = [$e, $s];
            }
        } else {
            // Mingguan: Senin s.d. Jumat pada minggu referensi (atau minggu data terbaru)
            $s = $ref->copy()->startOfWeek(Carbon::MONDAY);
            $e = $s->copy()->addDays(4);
        }

        $dates = [];
        $cursor = $s->copy();
        while ($cursor->lte($e) && count($dates) < 31) {
            if (! $cursor->isSunday()) {
                $dates[] = $cursor->toDateString();
            }
            $cursor->addDay();
        }
        if (empty($dates)) {
            $dates[] = $s->toDateString();
        }

        return [$s->toDateString(), $e->toDateString(), $dates];
    }

    public function buildRecap(
        string $tab,
        ?int $kelasId,
        ?int $onlyGuruId,
        string $startDate,
        string $endDate,
        array $dates,
        string $filterStatus = 'Semua',
        string $search = ''
    ): array {
        $items = collect();

        if ($tab === 'siswa') {
            $siswaList = Siswa::with('kelas')
                ->where('is_active', true)
                ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
                ->orderBy('nama')
                ->get();

            $siswaIds = $siswaList->pluck('id');
            $absMap = AbsensiSiswa::whereIn('siswa_id', $siswaIds)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->get()
                ->groupBy('siswa_id');

            $actMap = CatatanKegiatan::whereIn('siswa_id', $siswaIds)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->get()
                ->groupBy('siswa_id');

            foreach ($siswaList as $s) {
                $records = $absMap->get($s->id, collect())->keyBy(fn ($r) => $r->tanggal->toDateString());
                $acts = $actMap->get($s->id, collect());

                $counts = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
                $notes = [];
                foreach ($records as $tgl => $rec) {
                    if (isset($counts[$rec->status])) {
                        $counts[$rec->status]++;
                    }
                    if ($rec->catatan) {
                        $notes[] = Carbon::parse($tgl)->format('d M') . ': ' . $rec->catatan;
                    }
                }

                $total = array_sum($counts);
                $pct = $total > 0 ? (int) round(($counts['Hadir'] * 100) / $total) : 0;
                $issue = ($counts['Izin'] + $counts['Sakit'] + $counts['Alpa']) > 0;

                $items->push([
                    'id' => $s->id,
                    'type' => 'siswa',
                    'nama' => $s->nama,
                    'kode' => 'NIS ' . $s->nis,
                    'sub' => 'Kelas ' . ($s->kelas?->nama_kelas ?? '-'),
                    'counts' => $counts,
                    'total' => $total,
                    'pct' => $pct,
                    'issue' => $issue,
                    'notes' => $notes,
                    'records' => $records,
                    'act_total' => $acts->count(),
                    'act_ok' => $acts->where('status', 'Terlaksana')->count(),
                    'acts' => $acts->take(10),
                ]);
            }
        } else {
            $guruList = Guru::with('waliKelas')
                ->when($onlyGuruId, fn ($q) => $q->where('id', $onlyGuruId))
                ->orderBy('nama')
                ->get();

            $guruIds = $guruList->pluck('id');
            $absMap = AbsensiGuru::whereIn('guru_id', $guruIds)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->get()
                ->groupBy('guru_id');

            foreach ($guruList as $g) {
                $records = $absMap->get($g->id, collect())->keyBy(fn ($r) => $r->tanggal->toDateString());
                $counts = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
                $notes = [];
                foreach ($records as $tgl => $rec) {
                    if (isset($counts[$rec->status])) {
                        $counts[$rec->status]++;
                    }
                    if ($rec->keterangan) {
                        $notes[] = Carbon::parse($tgl)->format('d M') . ': ' . $rec->keterangan;
                    }
                }

                $total = array_sum($counts);
                $pct = $total > 0 ? (int) round(($counts['Hadir'] * 100) / $total) : 0;
                $issue = ($counts['Izin'] + $counts['Sakit'] + $counts['Alpa']) > 0;

                $items->push([
                    'id' => $g->id,
                    'type' => 'guru',
                    'nama' => $g->nama,
                    'kode' => 'NIP ' . $g->nip,
                    'sub' => $g->waliKelas ? 'Wali ' . $g->waliKelas->nama_kelas : 'Guru Mapel',
                    'counts' => $counts,
                    'total' => $total,
                    'pct' => $pct,
                    'issue' => $issue,
                    'notes' => $notes,
                    'records' => $records,
                    'act_total' => 0,
                    'act_ok' => 0,
                    'acts' => collect(),
                ]);
            }
        }

        $q = mb_strtolower(trim($search));
        $filtered = $items->filter(function ($it) use ($filterStatus, $q) {
            if ($q !== '') {
                $hay = mb_strtolower($it['nama'] . ' ' . $it['kode'] . ' ' . $it['sub'] . ' ' . implode(' ', $it['notes']));
                if (! str_contains($hay, $q)) {
                    return false;
                }
            }
            return match ($filterStatus) {
                'Sempurna' => $it['pct'] >= 100 && $it['total'] > 0,
                'Bermasalah' => $it['issue'],
                'AdaCatatan' => count($it['notes']) > 0,
                default => true,
            };
        })->values();

        $sum = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0, 'att' => 0];
        foreach ($filtered as $it) {
            $sum['H'] += $it['counts']['Hadir'];
            $sum['I'] += $it['counts']['Izin'];
            $sum['S'] += $it['counts']['Sakit'];
            $sum['A'] += $it['counts']['Alpa'];
            if ($it['issue']) {
                $sum['att']++;
            }
        }
        $grand = $sum['H'] + $sum['I'] + $sum['S'] + $sum['A'];
        $avgPct = $grand > 0 ? (int) round(($sum['H'] * 100) / $grand) : 0;

        return [
            'items' => $filtered,
            'dates' => array_slice($dates, 0, 7),
            'kpi' => [
                'avg_pct' => $avgPct,
                'hadir' => $sum['H'],
                'izin' => $sum['I'],
                'sakit' => $sum['S'],
                'alpa' => $sum['A'],
                'perhatian' => $sum['att'],
                'count' => $filtered->count(),
            ],
        ];
    }
}
