<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Models\ManpowerLeave;
use App\Models\Task;
use App\Services\ActivityLogService;
use App\Services\AppNotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CreateAdhocTaskAction
{
    public function __construct(
        private readonly StartTaskAction $startTaskAction,
        private readonly AppNotificationService $notificationService,
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    /**
     * Membuat tugas ad-hoc baru, dengan opsi auto_start jika manpower sedang idle.
     *
     * @param  array{
     *     manpower_id: int,
     *     location_id?: int|null,
     *     asset_id?: int|null,
     *     created_by?: int|null,
     *     title: string,
     *     description?: string|null,
     *     estimated_minutes: int,
     *     scheduled_date?: string|null,
     *     scheduled_start_time?: string|null,
     *     auto_start?: bool,
     *     checklists?: array<int, string|null>
     * }  $data
     * @return array{task: Task, warning: string|null}
     */
    public function execute(array $data): array
    {
        $now = now();
        $autoStart = (bool) ($data['auto_start'] ?? false);
        $rawChecklists = is_array($data['checklists'] ?? null) ? $data['checklists'] : [];
        $scheduledDate = isset($data['scheduled_date'])
            ? CarbonImmutable::parse((string) $data['scheduled_date'])->toDateString()
            : $now->toDateString();

        $task = DB::transaction(function () use ($data, $now, $rawChecklists, $scheduledDate): Task {
            $createdTask = Task::query()->create([
                'manpower_id' => $data['manpower_id'],
                'location_id' => $data['location_id'] ?? null,
                'asset_id' => $data['asset_id'] ?? null,
                'fixed_schedule_id' => null,
                'created_by' => $data['created_by'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'schedule_type' => TaskScheduleType::Adhoc,
                'status' => TaskStatus::Pending,
                'scheduled_date' => $scheduledDate,
                'scheduled_start_time' => $data['scheduled_start_time'] ?? $now->format('H:i:s'),
                'estimated_minutes' => (int) $data['estimated_minutes'],
            ]);

            $items = [];
            $sortOrder = 0;

            foreach ($rawChecklists as $rawLabel) {
                if (! is_string($rawLabel)) {
                    continue;
                }

                $label = trim($rawLabel);

                if ($label === '') {
                    continue;
                }

                $items[] = [
                    'label' => $label,
                    'is_checked' => false,
                    'sort_order' => $sortOrder++,
                ];
            }

            if ($items !== []) {
                $createdTask->checklists()->createMany($items);
            }

            return $createdTask;
        });

        $warning = null;

        if ($autoStart) {
            try {
                $task = $this->startTaskAction->execute($task);
            } catch (TaskConflictException) {
                $warning = 'Manpower sedang mengerjakan tugas lain, tugas dimasukkan ke antrean pending.';
            }
        }

        $freshTask = $task->fresh(['manpower', 'location', 'asset', 'checklists']);
        $this->notificationService->notifyTaskAssigned($freshTask);

        $this->activityLogService->record(
            'task.created',
            "Membuat tugas ad-hoc \"{$freshTask->title}\" untuk ".($freshTask->manpower?->name ?? 'Manpower').'.',
            $freshTask,
            [
                'manpower_id' => $freshTask->manpower_id,
                'manpower_name' => $freshTask->manpower?->name,
                'scheduled_date' => $freshTask->scheduled_date?->toDateString(),
                'auto_start' => $autoStart,
            ],
        );

        $leave = ManpowerLeave::query()
            ->where('manpower_id', $data['manpower_id'])
            ->whereDate('leave_date', $scheduledDate)
            ->first();

        if ($leave !== null) {
            $leaveWarning = sprintf(
                'Perhatian: %s sedang berstatus %s pada tanggal tersebut.',
                $freshTask->manpower?->name ?? 'Manpower',
                $leave->type->label()
            );

            $warning = $warning !== null ? $warning.' '.$leaveWarning : $leaveWarning;
        }

        return [
            'task' => $freshTask,
            'warning' => $warning,
        ];
    }
}
