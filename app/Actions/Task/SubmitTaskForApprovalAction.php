<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Models\Task;
use App\Services\ActivityLogService;
use App\Services\AppNotificationService;
use Illuminate\Support\Facades\DB;

class SubmitTaskForApprovalAction
{
    public function __construct(
        private readonly AppNotificationService $notificationService,
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    /**
     * Mengajukan tugas yang sedang dikerjakan untuk approval atasan (in_progress -> waiting_approval).
     *
     * @throws TaskConflictException
     */
    public function execute(Task $task, ?string $notes = null, ?float $latitude = null, ?float $longitude = null): Task
    {
        $submittedTask = DB::transaction(function () use ($task, $notes, $latitude, $longitude): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->status !== TaskStatus::InProgress) {
                throw new TaskConflictException('Tugas hanya dapat diajukan approval jika sedang dikerjakan.');
            }

            $beforeCount = $lockedTask->beforeEvidences()->count();
            $afterCount = $lockedTask->afterEvidences()->count();

            if ($beforeCount < 1 || $afterCount < 1) {
                throw new TaskConflictException('Wajib mengunggah minimal 1 foto Before dan 1 foto After sebelum submit.');
            }

            if ($lockedTask->checklists()->where('is_checked', false)->exists()) {
                throw new TaskConflictException('Semua item checklist pengerjaan wajib dicentang sebelum submit selesai.');
            }

            $updateData = [
                'status' => TaskStatus::WaitingApproval,
                'submitted_at' => now(),
                'notes' => ($notes !== null && $notes !== '') ? $notes : $lockedTask->notes,
            ];

            if ($latitude !== null && $longitude !== null) {
                $updateData['submit_latitude'] = $latitude;
                $updateData['submit_longitude'] = $longitude;
            }

            $lockedTask->update($updateData);

            return $lockedTask->fresh(['manpower', 'location', 'beforeEvidences', 'afterEvidences', 'checklists']);
        });

        $this->notificationService->notifyWaitingApproval($submittedTask);

        $this->activityLogService->record(
            'task.submitted',
            "Mengajukan approval untuk tugas \"{$submittedTask->title}\".",
            $submittedTask,
            [
                'manpower_id' => $submittedTask->manpower_id,
                'manpower_name' => $submittedTask->manpower?->name,
            ],
        );

        return $submittedTask;
    }
}
