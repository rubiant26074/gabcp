<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Enums\ScheduleFrequency;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Models\FixedSchedule;
use App\Models\FixedScheduleChecklist;
use App\Models\ManpowerLeave;
use App\Models\Task;
use App\Models\TaskChecklist;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class GenerateDailyFixedTasksAction
{
    /**
     * Men-generate tugas harian dari fixed_schedules secara idempoten.
     *
     * @return array{date: string, created_count: int, skipped_count: int}
     */
    public function execute(?CarbonInterface $date = null): array
    {
        $targetDate = ($date ?? now())->copy()->startOfDay();
        $dateString = $targetDate->toDateString();

        $schedules = FixedSchedule::query()
            ->with(['manpower', 'checklists'])
            ->where('is_active', true)
            ->whereHas('manpower', fn ($query) => $query->where('is_active', true))
            ->get();

        $dueSchedules = $schedules->filter(
            fn (FixedSchedule $schedule): bool => $this->isScheduleDueOnDate($schedule, $targetDate)
        );

        if ($dueSchedules->isEmpty()) {
            return [
                'date' => $dateString,
                'created_count' => 0,
                'skipped_count' => 0,
            ];
        }

        $existingScheduleIds = Task::query()
            ->whereIn('fixed_schedule_id', $dueSchedules->pluck('id'))
            ->whereDate('scheduled_date', $dateString)
            ->pluck('fixed_schedule_id')
            ->flip();

        $leaveManpowerIds = ManpowerLeave::query()
            ->whereIn('manpower_id', $dueSchedules->pluck('manpower_id')->unique())
            ->whereDate('leave_date', $dateString)
            ->pluck('manpower_id')
            ->flip();

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($dueSchedules, $existingScheduleIds, $leaveManpowerIds, $dateString, &$createdCount, &$skippedCount): void {
            foreach ($dueSchedules as $schedule) {
                if ($existingScheduleIds->has($schedule->id) || $leaveManpowerIds->has($schedule->manpower_id)) {
                    $skippedCount++;

                    continue;
                }

                $task = Task::query()->create([
                    'manpower_id' => $schedule->manpower_id,
                    'location_id' => $schedule->location_id,
                    'asset_id' => $schedule->asset_id,
                    'fixed_schedule_id' => $schedule->id,
                    'created_by' => null,
                    'title' => $schedule->title,
                    'description' => $schedule->description,
                    'schedule_type' => TaskScheduleType::Fixed,
                    'status' => TaskStatus::Pending,
                    'scheduled_date' => $dateString,
                    'scheduled_start_time' => $schedule->start_time,
                    'estimated_minutes' => $schedule->estimated_minutes,
                ]);

                if ($schedule->checklists->isNotEmpty()) {
                    $task->checklists()->createMany(
                        $schedule->checklists->map(fn (FixedScheduleChecklist $item): array => [
                            'label' => $item->label,
                            'is_checked' => false,
                            'sort_order' => $item->sort_order,
                        ])->all()
                    );
                }

                $createdCount++;
            }
        });

        return [
            'date' => $dateString,
            'created_count' => $createdCount,
            'skipped_count' => $skippedCount,
        ];
    }

    /**
     * Men-generate tugas harian untuk rentang beberapa hari secara idempoten dan efisien.
     *
     * @return array{start_date: string, end_date: string, created_count: int, skipped_count: int}
     */
    public function executeRange(CarbonInterface $startDate, int $days): array
    {
        $normalizedDays = max(1, $days);
        $start = $startDate->copy()->startOfDay();
        $end = $start->copy()->addDays($normalizedDays - 1);

        $schedules = FixedSchedule::query()
            ->with('checklists')
            ->where('is_active', true)
            ->whereHas('manpower', fn ($query) => $query->where('is_active', true))
            ->get();

        if ($schedules->isEmpty()) {
            return [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'created_count' => 0,
                'skipped_count' => 0,
            ];
        }

        $existingPairs = Task::query()
            ->whereIn('fixed_schedule_id', $schedules->pluck('id'))
            ->whereBetween('scheduled_date', [$start->toDateString(), $end->toDateString()])
            ->get(['fixed_schedule_id', 'scheduled_date'])
            ->mapWithKeys(fn (Task $task): array => [
                $task->fixed_schedule_id.'|'.$task->scheduled_date?->toDateString() => true,
            ]);

        $leavePairs = ManpowerLeave::query()
            ->whereIn('manpower_id', $schedules->pluck('manpower_id')->unique())
            ->whereBetween('leave_date', [$start->toDateString(), $end->toDateString()])
            ->get(['manpower_id', 'leave_date'])
            ->mapWithKeys(fn (ManpowerLeave $leave): array => [
                $leave->manpower_id.'|'.$leave->leave_date?->toDateString() => true,
            ]);

        $now = now();
        $rowsToInsert = [];
        $createdChecklistMap = [];
        $createdCount = 0;
        $skippedCount = 0;

        for ($i = 0; $i < $normalizedDays; $i++) {
            $targetDate = $start->copy()->addDays($i);
            $dateString = $targetDate->toDateString();

            foreach ($schedules as $schedule) {
                if (! $this->isScheduleDueOnDate($schedule, $targetDate)) {
                    continue;
                }

                $pairKey = $schedule->id.'|'.$dateString;
                $leaveKey = $schedule->manpower_id.'|'.$dateString;

                if ($existingPairs->has($pairKey) || $leavePairs->has($leaveKey)) {
                    $skippedCount++;

                    continue;
                }

                $rowsToInsert[] = [
                    'manpower_id' => $schedule->manpower_id,
                    'location_id' => $schedule->location_id,
                    'asset_id' => $schedule->asset_id,
                    'fixed_schedule_id' => $schedule->id,
                    'created_by' => null,
                    'title' => $schedule->title,
                    'description' => $schedule->description,
                    'schedule_type' => TaskScheduleType::Fixed->value,
                    'status' => TaskStatus::Pending->value,
                    'scheduled_date' => $dateString,
                    'scheduled_start_time' => $schedule->start_time,
                    'estimated_minutes' => $schedule->estimated_minutes,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($schedule->checklists->isNotEmpty()) {
                    $createdChecklistMap[$pairKey] = $schedule->checklists;
                }

                $existingPairs->put($pairKey, true);
                $createdCount++;
            }
        }

        if ($rowsToInsert !== []) {
            DB::transaction(function () use ($rowsToInsert, $createdChecklistMap, $start, $end, $now): void {
                // Chunk 50 baris agar aman terhadap batas parameter SQLite (999) maupun MySQL.
                foreach (array_chunk($rowsToInsert, 50) as $chunk) {
                    Task::query()->insert($chunk);
                }

                if ($createdChecklistMap !== []) {
                    $scheduleIdsWithChecklists = collect($createdChecklistMap)
                        ->keys()
                        ->map(fn (string $key): int => (int) explode('|', $key)[0])
                        ->unique()
                        ->values()
                        ->all();

                    $insertedTasks = Task::query()
                        ->whereIn('fixed_schedule_id', $scheduleIdsWithChecklists)
                        ->whereBetween('scheduled_date', [$start->toDateString(), $end->toDateString()])
                        ->get(['id', 'fixed_schedule_id', 'scheduled_date']);

                    $checklistRows = [];

                    foreach ($insertedTasks as $insertedTask) {
                        $pairKey = $insertedTask->fixed_schedule_id.'|'.$insertedTask->scheduled_date?->toDateString();

                        if (! isset($createdChecklistMap[$pairKey])) {
                            continue;
                        }

                        foreach ($createdChecklistMap[$pairKey] as $templateItem) {
                            $checklistRows[] = [
                                'task_id' => $insertedTask->id,
                                'label' => $templateItem->label,
                                'is_checked' => false,
                                'checked_at' => null,
                                'checked_by' => null,
                                'sort_order' => $templateItem->sort_order,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }

                    foreach (array_chunk($checklistRows, 50) as $chunk) {
                        TaskChecklist::query()->insert($chunk);
                    }
                }
            });
        }

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'created_count' => $createdCount,
            'skipped_count' => $skippedCount,
        ];
    }

    public function isScheduleDueOnDate(FixedSchedule $schedule, CarbonInterface $date): bool
    {
        return match ($schedule->frequency) {
            ScheduleFrequency::Daily => true,
            ScheduleFrequency::Weekly => (int) $schedule->day_of_week === $date->dayOfWeekIso,
            ScheduleFrequency::Monthly => $this->isMonthlyScheduleDue($schedule, $date),
            ScheduleFrequency::Bimonthly => (($date->month - ($schedule->month_of_year ?? 1) + 12) % 2) === 0
                && $this->isMonthlyScheduleDue($schedule, $date),
            ScheduleFrequency::Quarterly => (($date->month - ($schedule->month_of_year ?? 1) + 12) % 3) === 0
                && $this->isMonthlyScheduleDue($schedule, $date),
            ScheduleFrequency::Semiannual => (($date->month - ($schedule->month_of_year ?? 1) + 12) % 6) === 0
                && $this->isMonthlyScheduleDue($schedule, $date),
            ScheduleFrequency::Yearly => $date->month === (int) ($schedule->month_of_year ?? 1)
                && $this->isMonthlyScheduleDue($schedule, $date),
        };
    }

    private function isMonthlyScheduleDue(FixedSchedule $schedule, CarbonInterface $date): bool
    {
        if ($schedule->week_of_month !== null && $schedule->day_of_week !== null) {
            if ($date->dayOfWeekIso !== (int) $schedule->day_of_week) {
                return false;
            }

            $weekOfMonth = (int) $schedule->week_of_month;

            if ($weekOfMonth === 5) {
                return $date->copy()->addDays(7)->month !== $date->month;
            }

            return (int) ceil($date->day / 7) === $weekOfMonth;
        }

        $targetDay = (int) $schedule->day_of_month;

        if ($targetDay === $date->day) {
            return true;
        }

        return $targetDay > $date->daysInMonth && $date->isLastOfMonth();
    }
}
