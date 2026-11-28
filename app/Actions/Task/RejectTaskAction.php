<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Models\Task;
use App\Services\ActivityLogService;
use App\Services\AppNotificationService;
use Illuminate\Support\Facades\DB;

class RejectTaskAction
{
    public function __construct(
        private readonly AppNotificationService $notificationService,
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    /**
     * Mengembalikan tugas untuk revisi (waiting_approval -> revision).
     *
     * @throws TaskConflictException
     */
    public function execute(Task $task, string $rejectionReason): Task
    {
        $trimmedReason = trim($rejectionReason);

        if ($trimmedReason === '') {
            throw new TaskConflictException('Alasan perbaikan wajib diisi.');
        }

        $rejectedTask = DB::transaction(function () use ($task, $trimmedReason): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->status !== TaskStatus::WaitingApproval) {
                throw new TaskConflictException('Tugas hanya dapat diminta perbaikan jika berstatus Menunggu Approval.');
            }

            $lockedTask->update([
                'status' => TaskStatus::Revision,
                'rejection_reason' => $trimmedReason,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            return $lockedTask->fresh(['manpower', 'location']);
        });

        $this->notificationService->notifyApprovalDecision($rejectedTask, false);

        $this->activityLogService->record(
            'task.rejected',
            "Mengembalikan tugas \"{$rejectedTask->title}\" untuk perbaikan.",
            $rejectedTask,
            [
                'manpower_id' => $rejectedTask->manpower_id,
                'manpower_name' => $rejectedTask->manpower?->name,
                'rejection_reason' => $trimmedReason,
            ],
        );

        return $rejectedTask;
    }
}
