<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\System\ResetDatabaseAction;
use App\Http\Requests\System\ResetDatabaseRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;

class SystemResetController extends Controller
{
    public function __invoke(
        ResetDatabaseRequest $request,
        ResetDatabaseAction $action,
        ActivityLogService $activityLogService,
    ): RedirectResponse {
        $counts = $action->execute();

        $activityLogService->record(
            'system.reset',
            'Mereset database operasional kembali ke 0.',
            null,
            $counts,
            $request->user(),
        );

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                "Database berhasil direset kembali ke 0 ({$counts['manpowers_deleted']} manpower, {$counts['fixed_schedules_deleted']} jadwal tetap, dan {$counts['tasks_deleted']} tugas dihapus)."
            );
    }
}
