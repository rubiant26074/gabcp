<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ActivityLogService;
use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemBackupController extends Controller
{
    public function __construct(
        private readonly DatabaseBackupService $backupService,
        private readonly ActivityLogService $activityLogService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('settings.manage') ?? false, 403);

        return view('system.backup-restore', [
            'summary' => $this->backupService->getSummary(),
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('settings.manage') ?? false, 403);

        $payload = $this->backupService->createBackupPayload();
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $fileName = 'backup-ga-monitoring-'.now('Asia/Jakarta')->format('Ymd-His').'.json';

        $totalRows = array_sum(array_map(
            static fn (array $rows): int => count($rows),
            $payload['tables'] ?? []
        ));

        $this->activityLogService->record(
            'system.backup',
            "Mengunduh backup database ({$totalRows} baris data).",
            null,
            ['file_name' => $fileName, 'total_rows' => $totalRows],
            $request->user(),
        );

        return response()->streamDownload(function () use ($json): void {
            echo $json === false ? '{}' : $json;
        }, $fileName, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('settings.manage') ?? false, 403);

        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'],
            'confirmation' => ['required', 'string', 'in:RESTORE'],
        ], [
            'backup_file.required' => 'Pilih file backup (.json) terlebih dahulu.',
            'backup_file.max' => 'Ukuran file backup maksimal 50 MB.',
            'confirmation.in' => 'Ketik RESTORE dengan huruf kapital untuk konfirmasi pemulihan.',
        ]);

        $rawContent = $validated['backup_file']->get();
        $decoded = json_decode((string) $rawContent, true);

        if (! is_array($decoded)) {
            return redirect()
                ->route('system.backup.index')
                ->with('error', 'File backup bukan JSON yang valid.');
        }

        try {
            $result = $this->backupService->restoreFromPayload($decoded);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('system.backup.index')
                ->with('error', $e->getMessage());
        }

        $this->activityLogService->record(
            'system.restore',
            "Memulihkan database dari file backup ({$result['tables_restored']} tabel, {$result['rows_restored']} baris).",
            null,
            $result,
            $request->user(),
        );

        return redirect()
            ->route('system.backup.index')
            ->with(
                'success',
                "Database berhasil dipulihkan ({$result['tables_restored']} tabel, {$result['rows_restored']} baris data)."
            );
    }
}
