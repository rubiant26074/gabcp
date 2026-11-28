<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class PerformanceReportService
{
    /**
     * Normalisasi filter laporan dengan nilai default periode bulan berjalan.
     *
     * @param  array<string, mixed>  $filters
     * @return array{start_date: string, end_date: string, manpower_id: ?int, location_id: ?int}
     */
    public function normalizeFilters(array $filters): array
    {
        $startDate = $this->parseDate($filters['start_date'] ?? null, now()->startOfMonth()->toDateString());
        $endDate = $this->parseDate($filters['end_date'] ?? null, now()->toDateString());

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $manpowerId = isset($filters['manpower_id']) && $filters['manpower_id'] !== ''
            ? (int) $filters['manpower_id']
            : null;

        $locationId = isset($filters['location_id']) && $filters['location_id'] !== ''
            ? (int) $filters['location_id']
            : null;

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'manpower_id' => $manpowerId > 0 ? $manpowerId : null,
            'location_id' => $locationId > 0 ? $locationId : null,
        ];
    }

    /**
     * Ambil daftar tugas yang sudah difilter beserta relasi manpower dan lokasi.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Task>
     */
    public function getFilteredTasks(array $filters): Collection
    {
        $normalized = $this->normalizeFilters($filters);

        return Task::query()
            ->with([
                'manpower:id,name,code,division',
                'location:id,name',
                'materials:id,task_id,total_cost',
            ])
            ->whereDate('scheduled_date', '>=', $normalized['start_date'])
            ->whereDate('scheduled_date', '<=', $normalized['end_date'])
            ->when(
                $normalized['manpower_id'] !== null,
                fn ($query) => $query->where('manpower_id', $normalized['manpower_id'])
            )
            ->when(
                $normalized['location_id'] !== null,
                fn ($query) => $query->where('location_id', $normalized['location_id'])
            )
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_start_time')
            ->orderBy('id')
            ->get();
    }

    /**
     * Bangun rekap laporan KPI keseluruhan, per manpower, dan per lokasi.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     summary: array{
     *         total_tasks: int,
     *         completed_tasks: int,
     *         on_time_tasks: int,
     *         late_tasks: int,
     *         on_time_rate: float,
     *         avg_actual_minutes: float,
     *         avg_estimated_minutes: float,
     *         total_material_cost: int,
     *     },
     *     by_manpower: array<int, array{
     *         manpower_id: int,
     *         name: string,
     *         code: string,
     *         division: string,
     *         total_tasks: int,
     *         completed_tasks: int,
     *         on_time_tasks: int,
     *         late_tasks: int,
     *         on_time_rate: float,
     *         avg_actual_minutes: float,
     *         avg_estimated_minutes: float,
     *         total_material_cost: int,
     *     }>,
     *     by_location: array<int, array{
     *         location_id: ?int,
     *         location_name: string,
     *         total_tasks: int,
     *         completed_tasks: int,
     *         on_time_tasks: int,
     *         late_tasks: int,
     *         total_material_cost: int,
     *     }>,
     * }
     */
    public function buildReport(array $filters): array
    {
        $tasks = $this->getFilteredTasks($filters);

        return [
            'summary' => $this->aggregateMetrics($tasks),
            'by_manpower' => $this->buildManpowerBreakdown($tasks),
            'by_location' => $this->buildLocationBreakdown($tasks),
        ];
    }

    /**
     * Tentukan apakah tugas selesai tepat waktu (true), terlambat (false), atau belum/tidak dapat dinilai (null).
     */
    public function isTaskOnTime(Task $task): ?bool
    {
        if ($task->status !== TaskStatus::Completed) {
            return null;
        }

        if ($task->target_finish_at === null) {
            return true;
        }

        $finishTime = $task->submitted_at ?? $task->completed_at;
        if ($finishTime === null) {
            return null;
        }

        return $finishTime->lessThanOrEqualTo($task->target_finish_at);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Task>  $tasks
     * @return array{
     *     total_tasks: int,
     *     completed_tasks: int,
     *     on_time_tasks: int,
     *     late_tasks: int,
     *     on_time_rate: float,
     *     avg_actual_minutes: float,
     *     avg_estimated_minutes: float,
     *     total_material_cost: int,
     * }
     */
    private function aggregateMetrics(\Illuminate\Support\Collection $tasks): array
    {
        $totalTasks = $tasks->count();
        $completedTasks = 0;
        $onTimeTasks = 0;
        $lateTasks = 0;
        $actualDurations = [];
        $estimatedMinutes = [];
        $totalMaterialCost = 0;

        foreach ($tasks as $task) {
            $totalMaterialCost += $task->totalMaterialCost();

            if ($task->status !== TaskStatus::Completed) {
                continue;
            }

            $completedTasks++;

            $onTime = $this->isTaskOnTime($task);
            if ($onTime === true) {
                $onTimeTasks++;
            } elseif ($onTime === false) {
                $lateTasks++;
            }

            $actual = $task->actualDurationMinutes();
            if ($actual !== null) {
                $actualDurations[] = $actual;
            }

            if ($task->estimated_minutes !== null) {
                $estimatedMinutes[] = $task->estimated_minutes;
            }
        }

        return [
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'on_time_tasks' => $onTimeTasks,
            'late_tasks' => $lateTasks,
            'on_time_rate' => $completedTasks === 0
                ? 0.0
                : round(($onTimeTasks / $completedTasks) * 100, 1),
            'avg_actual_minutes' => count($actualDurations) === 0
                ? 0.0
                : round(array_sum($actualDurations) / count($actualDurations), 1),
            'avg_estimated_minutes' => count($estimatedMinutes) === 0
                ? 0.0
                : round(array_sum($estimatedMinutes) / count($estimatedMinutes), 1),
            'total_material_cost' => $totalMaterialCost,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Task>  $tasks
     * @return array<int, array{
     *     manpower_id: int,
     *     name: string,
     *     code: string,
     *     division: string,
     *     total_tasks: int,
     *     completed_tasks: int,
     *     on_time_tasks: int,
     *     late_tasks: int,
     *     on_time_rate: float,
     *     avg_actual_minutes: float,
     *     avg_estimated_minutes: float,
     *     total_material_cost: int,
     * }>
     */
    private function buildManpowerBreakdown(\Illuminate\Support\Collection $tasks): array
    {
        return $tasks
            ->groupBy('manpower_id')
            ->map(function (\Illuminate\Support\Collection $group, int|string $manpowerId): array {
                /** @var Task $first */
                $first = $group->first();
                $metrics = $this->aggregateMetrics($group);

                return [
                    'manpower_id' => (int) $manpowerId,
                    'name' => $first->manpower?->name ?? 'Manpower Dihapus',
                    'code' => $first->manpower?->code ?? '-',
                    'division' => $first->manpower?->division ?? '-',
                    ...$metrics,
                ];
            })
            ->sortBy([
                ['on_time_rate', 'desc'],
                ['completed_tasks', 'desc'],
                ['name', 'asc'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Task>  $tasks
     * @return array<int, array{
     *     location_id: ?int,
     *     location_name: string,
     *     total_tasks: int,
     *     completed_tasks: int,
     *     on_time_tasks: int,
     *     late_tasks: int,
     *     total_material_cost: int,
     * }>
     */
    private function buildLocationBreakdown(\Illuminate\Support\Collection $tasks): array
    {
        return $tasks
            ->groupBy(fn (Task $task): string => $task->location_id !== null ? (string) $task->location_id : 'none')
            ->map(function (\Illuminate\Support\Collection $group, string $key): array {
                /** @var Task $first */
                $first = $group->first();
                $metrics = $this->aggregateMetrics($group);
                $locationId = $key === 'none' ? null : (int) $key;

                return [
                    'location_id' => $locationId,
                    'location_name' => $locationId === null
                        ? 'Tanpa Lokasi'
                        : ($first->location?->name ?? 'Tanpa Lokasi'),
                    'total_tasks' => $metrics['total_tasks'],
                    'completed_tasks' => $metrics['completed_tasks'],
                    'on_time_tasks' => $metrics['on_time_tasks'],
                    'late_tasks' => $metrics['late_tasks'],
                    'total_material_cost' => $metrics['total_material_cost'],
                ];
            })
            ->sortBy([
                ['total_tasks', 'desc'],
                ['location_name', 'asc'],
            ])
            ->values()
            ->all();
    }

    private function parseDate(mixed $value, string $fallback): string
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
