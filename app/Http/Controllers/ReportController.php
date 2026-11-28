<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Manpower;
use App\Services\PerformanceReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, PerformanceReportService $reportService): View
    {
        abort_unless($request->user()?->hasPermission('reports.view') ?? false, 403);

        $filters = $reportService->normalizeFilters(
            $request->only(['start_date', 'end_date', 'manpower_id', 'location_id'])
        );

        $report = $reportService->buildReport($filters);

        $manpowers = Manpower::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'division', 'is_active']);

        $locations = Location::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return view('reports.index', [
            'report' => $report,
            'filters' => $filters,
            'manpowers' => $manpowers,
            'locations' => $locations,
        ]);
    }

    public function exportCsv(Request $request, PerformanceReportService $reportService): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('reports.view') ?? false, 403);

        $filters = $reportService->normalizeFilters(
            $request->only(['start_date', 'end_date', 'manpower_id', 'location_id'])
        );

        $tasks = $reportService->getFilteredTasks($filters);
        $filename = sprintf('laporan-kpi-%s-sd-%s.csv', $filters['start_date'], $filters['end_date']);

        return response()->streamDownload(function () use ($tasks, $reportService): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel langsung membaca karakter UTF-8 dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Tanggal',
                'Manpower',
                'Divisi',
                'Lokasi',
                'Tipe',
                'Judul',
                'Status',
                'Estimasi Menit',
                'Durasi Aktual Menit',
                'Ketepatan Waktu',
                'Biaya Material (Rp)',
            ]);

            foreach ($tasks as $task) {
                $onTime = $reportService->isTaskOnTime($task);
                $timeliness = match ($onTime) {
                    true => 'Tepat Waktu',
                    false => 'Terlambat',
                    null => '-',
                };

                fputcsv($handle, [
                    $task->scheduled_date?->format('Y-m-d') ?? '-',
                    $task->manpower?->name ?? '-',
                    $task->manpower?->division ?? '-',
                    $task->location?->name ?? 'Tanpa Lokasi',
                    $task->schedule_type->label(),
                    $task->title,
                    $task->status->label(),
                    $task->estimated_minutes,
                    $task->actualDurationMinutes() ?? '-',
                    $timeliness,
                    $task->totalMaterialCost(),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request, PerformanceReportService $reportService): Response
    {
        abort_unless($request->user()?->hasPermission('reports.view') ?? false, 403);

        $filters = $reportService->normalizeFilters(
            $request->only(['start_date', 'end_date', 'manpower_id', 'location_id'])
        );

        $report = $reportService->buildReport($filters);

        $selectedManpower = $filters['manpower_id'] !== null
            ? Manpower::query()->find($filters['manpower_id'], ['id', 'name', 'code'])
            : null;

        $selectedLocation = $filters['location_id'] !== null
            ? Location::query()->find($filters['location_id'], ['id', 'name'])
            : null;

        $filename = sprintf('laporan-kpi-%s-sd-%s.pdf', $filters['start_date'], $filters['end_date']);

        $pdf = Pdf::loadView('pdf.performance-report', [
            'report' => $report,
            'filters' => $filters,
            'selectedManpower' => $selectedManpower,
            'selectedLocation' => $selectedLocation,
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }
}
