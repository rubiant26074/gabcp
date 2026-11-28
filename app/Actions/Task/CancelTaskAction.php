<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Models\Task;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;

class CancelTaskAction
{
    public function __construct(
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    /**
     * Membatalkan tugas (pending, in_progress, atau revision -> cancelled).
     *
     * @throws TaskConflictException
     */
    public function execute(Task $task, ?string $notes = null): Task
    {
        $cancelledTask = DB::transaction(function () use ($task, $notes): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedTask->status, [TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::Revision], true)) {
                throw new TaskConflictException('Tugas dengan status saat ini tidak dapat dibatalkan.');
            }

            $lockedTask->update([
                'status' => TaskStatus::Cancelled,
                'notes' => $notes !== null && $notes !== '' ? $notes : $lockedTask->notes,
            ]);

            return $lockedTask->fresh(['manpower', 'location']);
        });

        $this->activityLogService->record(
            'task.cancelled',
            "Membatalkan tugas \"{$cancelledTask->title}\".",
            $cancelledTask,
            [
                'manpower_id' => $cancelledTask->manpower_id,
                'manpower_name' => $cancelledTask->manpower?->name,
                'notes' => $notes,
            ],
        );

        return $cancelledTask;
    }
}
