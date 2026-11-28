<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Models\Task;
use App\Services\AppNotificationService;
use Carbon\CarbonInterface;

class CheckOverdueTasksAction
{
    public function __construct(
        private readonly AppNotificationService $appNotificationService = new AppNotificationService,
    ) {}

    /**
     * Memeriksa tugas berstatus in_progress yang mendekati batas waktu (<= 15 menit)
     * atau sudah melewati target_finish_at (overdue), lalu mengirimkan notifikasi.
     *
     * @return array{warning_sent: int, overdue_sent: int}
     */
    public function execute(?CarbonInterface $now = null): array
    {
        $now ??= now();
        $warningSent = 0;
        $overdueSent = 0;

        Task::query()
            ->inProgress()
            ->whereNotNull('target_finish_at')
            ->with(['manpower.user', 'location'])
            ->chunkById(100, function ($tasks) use ($now, &$warningSent, &$overdueSent): void {
                /** @var Task $task */
                foreach ($tasks as $task) {
                    if ($task->target_finish_at === null) {
                        continue;
                    }

                    if ($now->gt($task->target_finish_at) && $task->overdue_notified_at === null) {
                        $overdueMinutes = max(1, (int) $task->target_finish_at->diffInMinutes($now));
                        $this->appNotificationService->notifyTaskOverdue($task, $overdueMinutes);

                        $task->overdue_notified_at = $now;
                        $task->save();
                        $overdueSent++;
                    } elseif (
                        $task->warning_notified_at === null
                        && $task->overdue_notified_at === null
                    ) {
                        $remainingMinutesFloat = $now->diffInMinutes($task->target_finish_at, false);

                        if ($remainingMinutesFloat >= 0 && $remainingMinutesFloat <= 15) {
                            $remainingMinutes = max(0, (int) ceil($remainingMinutesFloat));
                            $this->appNotificationService->notifyTaskWarning($task, $remainingMinutes);

                            $task->warning_notified_at = $now;
                            $task->save();
                            $warningSent++;
                        }
                    }
                }
            });

        return [
            'warning_sent' => $warningSent,
            'overdue_sent' => $overdueSent,
        ];
    }
}
