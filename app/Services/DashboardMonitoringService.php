<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use App\Enums\TaskStatus;
use App\Models\Manpower;
use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class DashboardMonitoringService
{
    public function __construct(
        private readonly GenerateDailyFixedTasksAction $generateDailyFixedTasksAction,
    ) {}

    /**
     * Mengambil payload lengkap dashboard monitoring (KPI + kartu manpower + server_now).
     *
     * @param  array{division?: string|null, status?: string|null, location_id?: int|string|null, search?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function getDashboardPayload(array $filters = []): array
    {
        $now = now();
        $today = $now->toDateString();

        $this->ensureTodayFixedTasksGenerated($today);

        $allManpowers = Manpower::query()
            ->active()
            ->with([
                'activeTask.location',
                'activeTask.asset',
                'pendingTasks' => fn ($query) => $query
                    ->with(['location', 'asset'])
                    ->whereDate('scheduled_date', '<=', $today),
                'leaves' => fn ($query) => $query->whereDate('leave_date', $today),
            ])
            ->withCount([
                'tasks as completed_today_count' => fn ($query) => $query
                    ->where('status', TaskStatus::Completed->value)
                    ->whereDate('completed_at', $today),
            ])
            ->orderBy('name')
            ->get();

        $totalActiveManpower = $allManpowers->count();
        $busyManpowerCount = $allManpowers->filter(fn (Manpower $m): bool => $m->activeTask !== null)->count();
        $offManpowerCount = $allManpowers->filter(
            fn (Manpower $m): bool => $m->activeTask === null && $m->leaves->isNotEmpty()
        )->count();
        $idleManpowerCount = $totalActiveManpower - $busyManpowerCount - $offManpowerCount;

        $tasksPendingCount = $allManpowers->sum(fn (Manpower $m): int => $m->pendingTasks->count());
        $tasksInProgressCount = $busyManpowerCount;
        $tasksWaitingApprovalCount = Task::query()->waitingApproval()->count();
        $tasksCompletedTodayCount = (int) $allManpowers->sum('completed_today_count');
        $tasksOverdueCount = $allManpowers->filter(
            fn (Manpower $m): bool => $m->activeTask !== null && $m->activeTask->isOverdue($now)
        )->count();

        $mappedManpowers = $allManpowers->map(function (Manpower $manpower) use ($now, $today): array {
            $activeTask = $manpower->activeTask;
            $todayLeave = $manpower->leaves->first();
            $isOverdue = $activeTask !== null && $activeTask->isOverdue($now);
            $availability = $activeTask !== null
                ? 'busy'
                : ($todayLeave !== null ? 'off' : 'idle');

            $activeMinutes = $activeTask !== null ? (int) $activeTask->estimated_minutes : 0;
            $pendingMinutes = (int) $manpower->pendingTasks->sum('estimated_minutes');
            $completedMinutesToday = (int) Task::query()
                ->where('manpower_id', $manpower->id)
                ->where('status', TaskStatus::Completed->value)
                ->whereDate('completed_at', $today)
                ->sum('estimated_minutes');
            $totalWorkloadMinutes = $activeMinutes + $pendingMinutes + $completedMinutesToday;
            $dailyCapacityMinutes = 480; // 8 jam kerja standar
            $workloadPercent = (int) min(100, round(($totalWorkloadMinutes / $dailyCapacityMinutes) * 100));

            return [
                'id' => $manpower->id,
                'name' => $manpower->name,
                'code' => $manpower->code,
                'division' => $manpower->division,
                'phone' => $manpower->phone,
                'avatar_color' => $manpower->avatar_color,
                'availability' => $availability,
                'today_leave' => $todayLeave !== null ? [
                    'id' => $todayLeave->id,
                    'type' => $todayLeave->type->value,
                    'type_label' => $todayLeave->type->label(),
                    'notes' => $todayLeave->notes,
                ] : null,
                'is_overdue' => $isOverdue,
                'workload' => [
                    'active_count' => $activeTask !== null ? 1 : 0,
                    'pending_count' => $manpower->pendingTasks->count(),
                    'completed_count' => (int) $manpower->completed_today_count,
                    'active_minutes' => $activeMinutes,
                    'pending_minutes' => $pendingMinutes,
                    'completed_minutes' => $completedMinutesToday,
                    'total_minutes' => $totalWorkloadMinutes,
                    'capacity_minutes' => $dailyCapacityMinutes,
                    'load_percent' => $workloadPercent,
                    'raw_percent' => (int) round(($totalWorkloadMinutes / $dailyCapacityMinutes) * 100),
                ],
                'active_task' => $activeTask !== null ? [
                    'id' => $activeTask->id,
                    'title' => $activeTask->title,
                    'description' => $activeTask->description,
                    'location_id' => $activeTask->location_id,
                    'location_name' => $activeTask->location?->name,
                    'asset_id' => $activeTask->asset_id,
                    'asset_name' => $activeTask->asset?->name,
                    'asset_code' => $activeTask->asset?->code,
                    'schedule_type' => $activeTask->schedule_type->value,
                    'status' => $activeTask->status->value,
                    'scheduled_date' => $activeTask->scheduled_date?->toDateString(),
                    'scheduled_date_label' => $activeTask->scheduled_date?->copy()->locale('id')->translatedFormat('l, d M Y'),
                    'scheduled_start_time' => $activeTask->scheduled_start_time,
                    'estimated_minutes' => $activeTask->estimated_minutes,
                    'started_at' => $activeTask->started_at?->toIso8601String(),
                    'target_finish_at' => $activeTask->target_finish_at?->toIso8601String(),
                ] : null,
                'pending_tasks' => $manpower->pendingTasks->map(fn (Task $task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'description' => $task->description,
                    'location_id' => $task->location_id,
                    'location_name' => $task->location?->name,
                    'asset_id' => $task->asset_id,
                    'asset_name' => $task->asset?->name,
                    'asset_code' => $task->asset?->code,
                    'schedule_type' => $task->schedule_type->value,
                    'scheduled_date' => $task->scheduled_date?->toDateString(),
                    'scheduled_date_label' => $task->scheduled_date?->copy()->locale('id')->translatedFormat('l, d M Y'),
                    'scheduled_start_time' => $task->scheduled_start_time,
                    'estimated_minutes' => $task->estimated_minutes,
                ])->values()->all(),
                'completed_today_count' => (int) $manpower->completed_today_count,
            ];
        });

        $filteredManpowers = $this->applyFilters($mappedManpowers, $filters)->values()->all();

        return [
            'server_now' => $now->toIso8601String(),
            'date' => $today,
            'kpi' => [
                'total_active_manpower' => $totalActiveManpower,
                'busy_manpower' => $busyManpowerCount,
                'idle_manpower' => $idleManpowerCount,
                'off_manpower' => $offManpowerCount,
                'tasks_pending' => $tasksPendingCount,
                'tasks_in_progress' => $tasksInProgressCount,
                'tasks_waiting_approval' => $tasksWaitingApprovalCount,
                'tasks_completed_today' => $tasksCompletedTodayCount,
                'tasks_overdue' => $tasksOverdueCount,
            ],
            'manpowers' => $filteredManpowers,
        ];
    }

    /**
     * @return list<string>
     */
    public function getAvailableDivisions(): array
    {
        return Manpower::query()
            ->active()
            ->distinct()
            ->orderBy('division')
            ->pluck('division')
            ->all();
    }

    private function ensureTodayFixedTasksGenerated(string $today): void
    {
        $cacheKey = "daily_tasks_generated:{$today}";

        if (! Cache::has($cacheKey)) {
            $this->generateDailyFixedTasksAction->execute(now());
            Cache::put($cacheKey, true, now()->endOfDay());
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $manpowers
     * @param  array{division?: string|null, status?: string|null, location_id?: int|string|null, search?: string|null}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function applyFilters($manpowers, array $filters)
    {
        $division = trim((string) ($filters['division'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $locationId = (int) ($filters['location_id'] ?? 0);
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));

        return $manpowers->filter(function (array $card) use ($division, $status, $locationId, $search): bool {
            if ($division !== '' && mb_strtolower($card['division']) !== mb_strtolower($division)) {
                return false;
            }

            if ($status !== '') {
                $matchesStatus = match ($status) {
                    'busy' => $card['availability'] === 'busy',
                    'idle' => $card['availability'] === 'idle',
                    'off' => $card['availability'] === 'off',
                    'overdue' => $card['is_overdue'] === true,
                    default => true,
                };

                if (! $matchesStatus) {
                    return false;
                }
            }

            if ($locationId > 0) {
                $activeMatches = ($card['active_task']['location_id'] ?? null) === $locationId;
                $pendingMatches = collect($card['pending_tasks'] ?? [])->contains(
                    fn (array $task): bool => ($task['location_id'] ?? null) === $locationId
                );

                if (! $activeMatches && ! $pendingMatches) {
                    return false;
                }
            }

            if ($search !== '') {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $card['name'],
                    $card['code'],
                    $card['division'],
                    $card['active_task']['title'] ?? null,
                    $card['active_task']['location_name'] ?? null,
                    $card['active_task']['asset_name'] ?? null,
                    $card['active_task']['asset_code'] ?? null,
                ])));

                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }

            return true;
        });
    }
}
