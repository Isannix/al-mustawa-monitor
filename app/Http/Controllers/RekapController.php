<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Services\AutoPublishService;
use App\Services\RecapService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    public function index(Request $request, RecapService $recap, AutoPublishService $pub): View
    {
        $ctx = $this->prepareContext($request, $recap, $pub);
        return view('shared.rekap', $ctx);
    }

    public function export(Request $request, RecapService $recap, AutoPublishService $pub): Response|StreamedResponse
    {
        $ctx = $this->prepareContext($request, $recap, $pub);
        $format = $request->query('format', 'pdf');
        $filename = 'rekap-' . $ctx['tab'] . '-' . $ctx['startDate'] . '-sd-' . $ctx['endDate'];

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($ctx) {
                $out = fopen('php://output', 'w');
                // UTF-8 BOM agar Excel membaca karakter dengan benar
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Nama', 'Kode', 'Keterangan', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Persentase (%)', 'Catatan']);
                foreach ($ctx['items'] as $it) {
                    fputcsv($out, [
                        $this->sanitizeCsvCell($it['nama']),
                        $this->sanitizeCsvCell($it['kode']),
                        $this->sanitizeCsvCell($it['sub']),
                        $it['counts']['Hadir'],
                        $it['counts']['Izin'],
                        $it['counts']['Sakit'],
                        $it['counts']['Alpa'],
                        $it['pct'] . '%',
                        $this->sanitizeCsvCell(implode(' | ', $it['notes'])),
                    ]);
                }
                fclose($out);
            }, $filename . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $pdf = Pdf::loadView('exports.rekap-pdf', $ctx)->setPaper('a4', 'landscape');
        return $pdf->download($filename . '.pdf');
    }

    /**
     * Cegah CSV Formula Injection saat dibuka di Excel/Calc.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }

    private function prepareContext(Request $request, RecapService $recap, AutoPublishService $pub): array
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $today = $pub->activeDate();

        $periode = $request->query('periode', 'minggu');
        $tab = $request->query('tab', 'siswa');
        $mode = $request->query('mode', 'card');
        $filterStatus = $request->query('status', 'Semua');
        $q = trim((string) $request->query('q', ''));

        $availableKelas = $isAdmin
            ? Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get()
            : $user->guru->accessibleKelas();

        $defaultKelasId = $availableKelas->first()?->id ?? 1;
        $kelasId = (int) $request->query('kelas_id', $defaultKelasId);
        if (! $isAdmin && ! $availableKelas->contains('id', $kelasId)) {
            $kelasId = $defaultKelasId;
        }

        [$startDate, $endDate, $dates] = $recap->resolveDates(
            $periode,
            $request->query('start'),
            $request->query('end'),
            $today
        );

        $onlyGuruId = $isAdmin ? null : $user->guru?->id;
        $data = $recap->buildRecap($tab, $kelasId, $onlyGuruId, $startDate, $endDate, $dates, $filterStatus, $q);

        return [
            'today' => $today,
            'isAdmin' => $isAdmin,
            'periode' => $periode,
            'tab' => $tab,
            'mode' => $mode,
            'filterStatus' => $filterStatus,
            'q' => $q,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kelasId' => $kelasId,
            'selectedKelas' => $availableKelas->firstWhere('id', $kelasId),
            'availableKelas' => $availableKelas,
            'items' => $data['items'],
            'dates' => $data['dates'],
            'kpi' => $data['kpi'],
        ];
    }
}
