<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Enums\TicketStatus;
use App\Exceptions\TaskConflictException;
use App\Models\ServiceTicket;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

class CompleteTaskAction
{
    /**
     * Menyelesaikan tugas (in_progress -> completed).
     *
     * @throws TaskConflictException
     */
    public function execute(Task $task, ?string $notes = null): Task
    {
        return DB::transaction(function () use ($task, $notes): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->status !== TaskStatus::InProgress) {
                throw new TaskConflictException('Tugas hanya dapat diselesaikan jika sedang dikerjakan (in_progress).');
            }

            $lockedTask->update([
                'status' => TaskStatus::Completed,
                'completed_at' => now(),
                'notes' => $notes !== null && $notes !== '' ? $notes : $lockedTask->notes,
            ]);

            ServiceTicket::query()
                ->where('task_id', $lockedTask->id)
                ->where('status', TicketStatus::InProgress->value)
                ->update([
                    'status' => TicketStatus::Resolved->value,
                    'resolved_at' => now('Asia/Jakarta'),
                ]);

            return $lockedTask->fresh(['manpower', 'location']);
        });
    }
}
