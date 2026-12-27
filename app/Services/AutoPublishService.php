<?php

namespace App\Services;

use Carbon\Carbon;

class AutoPublishService
{
    /**
     * Evaluasi status visibilitas jadwal atau informasi sekolah berdasarkan tanggal aktif.
     *
     * @param  object{auto_publish: bool, manual_active: bool, publish_at: mixed, expire_at: mixed}  $item
     * @return array{code: string, label: string, badgeClass: string, visible: bool}
     */
    public function evaluate(object $item, ?string $refDate = null): array
    {
        $today = $refDate ?: $this->activeDate();

        if (! $item->auto_publish) {
            return $item->manual_active
                ? ['code' => 'manual_on', 'label' => 'Aktif (Manual)', 'badgeClass' => 'b-ok', 'visible' => true]
                : ['code' => 'manual_off', 'label' => 'Nonaktif', 'badgeClass' => 'b-mut', 'visible' => false];
        }

        $pub = $item->publish_at instanceof Carbon ? $item->publish_at->toDateString() : ($item->publish_at ? substr((string) $item->publish_at, 0, 10) : null);
        $exp = $item->expire_at instanceof Carbon ? $item->expire_at->toDateString() : ($item->expire_at ? substr((string) $item->expire_at, 0, 10) : null);

        if ($pub && $today < $pub) {
            return [
                'code' => 'scheduled',
                'label' => 'Terjadwal (' . $this->shortDate($pub) . ')',
                'badgeClass' => 'b-info',
                'visible' => false,
            ];
        }

        if ($exp && $today > $exp) {
            return [
                'code' => 'expired',
                'label' => 'Kadaluarsa (' . $this->shortDate($exp) . ')',
                'badgeClass' => 'b-bad',
                'visible' => false,
            ];
        }

        return [
            'code' => 'live',
            'label' => 'Tayang Auto ON',
            'badgeClass' => 'b-ok',
            'visible' => true,
        ];
    }

    public function activeDate(): string
    {
        if (config('app.allow_sim_date') && session()->has('sim_date')) {
            $sim = session('sim_date');
            if (is_string($sim) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sim)) {
                return $sim;
            }
        }
        return now()->toDateString();
    }

    private function shortDate(string $iso): string
    {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        [$y, $m, $d] = explode('-', $iso);
        return ((int) $d) . ' ' . ($months[((int) $m) - 1] ?? $m);
    }
}
