<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Models\Task;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;

class StartTaskAction
{
    public function __construct(
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    /**
     * Memulai tugas (pending atau revision -> in_progress) dengan concurrency guard per manpower.
     *
     * @throws TaskConflictException
     */
    public function execute(Task $task, ?float $latitude = null, ?float $longitude = null, bool $qrVerified = false): Task
    {
        $startedTask = DB::transaction(function () use ($task, $latitude, $longitude, $qrVerified): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedTask->status, [TaskStatus::Pending, TaskStatus::Revision], true)) {
                throw new TaskConflictException('Tugas hanya dapat dimulai jika berstatus Menunggu atau Perlu Perbaikan.');
            }

            $hasOtherActiveTask = Task::query()
                ->where('manpower_id', $lockedTask->manpower_id)
                ->where('status', TaskStatus::InProgress->value)
                ->where('id', '!=', $lockedTask->id)
                ->lockForUpdate()
                ->exists();

            if ($hasOtherActiveTask) {
                throw new TaskConflictException('Manpower sedang mengerjakan tugas lain. Selesaikan atau batalkan tugas aktif terlebih dahulu.');
            }

            $startedAt = now();
            $targetFinishAt = $startedAt->copy()->addMinutes($lockedTask->estimated_minutes);

            $updateData = [
                'status' => TaskStatus::InProgress,
                'started_at' => $startedAt,
                'target_finish_at' => $targetFinishAt,
                'warning_notified_at' => null,
                'overdue_notified_at' => null,
                'submitted_at' => null,
            ];

            if ($latitude !== null && $longitude !== null) {
                $updateData['start_latitude'] = $latitude;
                $updateData['start_longitude'] = $longitude;
            }

            if ($qrVerified) {
                $updateData['start_qr_verified'] = true;
                $updateData['start_qr_scanned_at'] = now('Asia/Jakarta');
            }

            $lockedTask->update($updateData);

            return $lockedTask->fresh(['manpower', 'location', 'beforeEvidences', 'afterEvidences']);
        });

        $this->activityLogService->record(
            'task.started',
            "Memulai pengerjaan tugas \"{$startedTask->title}\".",
            $startedTask,
            [
                'manpower_id' => $startedTask->manpower_id,
                'manpower_name' => $startedTask->manpower?->name,
            ],
        );

        return $startedTask;
    }
}
