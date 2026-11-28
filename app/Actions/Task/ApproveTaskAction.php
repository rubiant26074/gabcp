<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Enums\TicketStatus;
use App\Exceptions\TaskConflictException;
use App\Models\ServiceTicket;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\AppNotificationService;
use Illuminate\Support\Facades\DB;

class ApproveTaskAction
{
    public function __construct(
        private readonly AppNotificationService $notificationService,
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    /**
     * Menyetujui tugas yang menunggu approval (waiting_approval -> completed).
     *
     * @throws TaskConflictException
     */
    public function execute(Task $task, User $approver): Task
    {
        $approvedTask = DB::transaction(function () use ($task, $approver): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->status !== TaskStatus::WaitingApproval) {
                throw new TaskConflictException('Tugas hanya dapat disetujui jika berstatus Menunggu Approval.');
            }

            $now = now();

            $lockedTask->update([
                'status' => TaskStatus::Completed,
                'approved_by' => $approver->id,
                'approved_at' => $now,
                'completed_at' => $lockedTask->submitted_at ?? $now,
                'rejection_reason' => null,
            ]);

            ServiceTicket::query()
                ->where('task_id', $lockedTask->id)
                ->where('status', TicketStatus::InProgress->value)
                ->update([
                    'status' => TicketStatus::Resolved->value,
                    'resolved_at' => now('Asia/Jakarta'),
                ]);

            return $lockedTask->fresh(['manpower', 'location', 'approver']);
        });

        $this->notificationService->notifyApprovalDecision($approvedTask, true);

        $this->activityLogService->record(
            'task.approved',
            "Menyetujui penyelesaian tugas \"{$approvedTask->title}\".",
            $approvedTask,
            [
                'manpower_id' => $approvedTask->manpower_id,
                'manpower_name' => $approvedTask->manpower?->name,
            ],
            $approver,
        );

        return $approvedTask;
    }
}
