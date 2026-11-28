<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Http\Requests\FixedSchedule\StoreMatrixTaskRequest;
use App\Http\Requests\FixedSchedule\UpdateMatrixTaskRequest;
use App\Models\Asset;
use App\Models\FixedSchedule;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\ManpowerLeave;
use App\Models\Task;
use App\Services\AppNotificationService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class FixedScheduleMatrixController extends Controller
{
    use AuthorizesRequests;

    /**
     * @var array<int, int>
     */
    private const ALLOWED_DAYS = [7, 14, 30, 90, 180, 365];

    /**
     * @var array<int, string>
     */
    private const DAY_SHORTS = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    /**
     * @var array<int, string>
     */
    private const MONTH_SHORTS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', FixedSchedule::class);

        $divisions = Manpower::query()
            ->active()
            ->whereNotNull('division')
            ->where('division', '!=', '')
            ->distinct()
            ->orderBy('division')
            ->pluck('division')
            ->values();

        return view('fixed-schedules.matrix', [
            'initialMatrix' => $this->buildMatrixPayload($request),
            'divisions' => $divisions,
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'assets' => Asset::query()->active()->orderBy('name')->get(['id', 'code', 'name', 'location_id']),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', FixedSchedule::class);

        return response()->json($this->buildMatrixPayload($request));
    }

    public function storeTask(StoreMatrixTaskRequest $request, AppNotificationService $notificationService): JsonResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validated();
        $rawChecklists = is_array($data['checklists'] ?? null) ? $data['checklists'] : [];

        $task = DB::transaction(function () use ($data, $request, $rawChecklists): Task {
            $createdTask = Task::query()->create([
                'manpower_id' => (int) $data['manpower_id'],
                'location_id' => $data['location_id'] ?? null,
                'asset_id' => $data['asset_id'] ?? null,
                'fixed_schedule_id' => null,
                'created_by' => $request->user()?->id,
                'title' => (string) $data['title'],
                'description' => $data['description'] ?? null,
                'schedule_type' => TaskScheduleType::Fixed,
                'status' => TaskStatus::Pending,
                'scheduled_date' => CarbonImmutable::parse((string) $data['scheduled_date'])->toDateString(),
                'scheduled_start_time' => $this->normalizeTime($data['scheduled_start_time'] ?? null),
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

        $notificationService->notifyTaskAssigned($task);

        return response()->json([
            'message' => 'Tugas jadwal tetap berhasil ditambahkan ke matriks.',
            'task' => $this->formatTask($task),
        ], 201);
    }

    public function updateTask(UpdateMatrixTaskRequest $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        if ($task->status->isFinal()) {
            return response()->json([
                'message' => 'Tugas yang sudah selesai atau dibatalkan tidak dapat diubah.',
            ], 409);
        }

        $data = $request->validated();

        if ($task->status === TaskStatus::InProgress) {
            return $this->updateInProgressTask($task, $data);
        }

        $updates = [];

        if (array_key_exists('manpower_id', $data)) {
            $updates['manpower_id'] = (int) $data['manpower_id'];
        }

        if (array_key_exists('location_id', $data)) {
            $updates['location_id'] = $data['location_id'] !== null ? (int) $data['location_id'] : null;
        }

        if (array_key_exists('asset_id', $data)) {
            $updates['asset_id'] = $data['asset_id'] !== null ? (int) $data['asset_id'] : null;
        }

        if (array_key_exists('scheduled_date', $data)) {
            $updates['scheduled_date'] = CarbonImmutable::parse((string) $data['scheduled_date'])->toDateString();
        }

        if (array_key_exists('title', $data)) {
            $updates['title'] = (string) $data['title'];
        }

        if (array_key_exists('description', $data)) {
            $updates['description'] = $data['description'];
        }

        if (array_key_exists('location_id', $data)) {
            $updates['location_id'] = $data['location_id'] !== null ? (int) $data['location_id'] : null;
        }

        if (array_key_exists('scheduled_start_time', $data)) {
            $updates['scheduled_start_time'] = $this->normalizeTime($data['scheduled_start_time']);
        }

        if (array_key_exists('estimated_minutes', $data)) {
            $updates['estimated_minutes'] = (int) $data['estimated_minutes'];
        }

        if ($updates !== []) {
            $task->update($updates);
        }

        return response()->json([
            'message' => 'Tugas jadwal tetap berhasil diperbarui.',
            'task' => $this->formatTask($task->fresh() ?? $task),
        ]);
    }

    public function destroyTask(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        if (! in_array($task->status, [TaskStatus::Pending, TaskStatus::Cancelled], true)) {
            return response()->json([
                'message' => 'Hanya tugas berstatus menunggu atau dibatalkan yang dapat dihapus.',
            ], 409);
        }

        $task->delete();

        return response()->json([
            'message' => 'Tugas jadwal tetap berhasil dihapus.',
        ]);
    }

    public function syncRange(Request $request, GenerateDailyFixedTasksAction $action): JsonResponse
    {
        $this->authorize('create', FixedSchedule::class);

        [$startDate, $days] = $this->resolveRange($request);
        $endDate = $startDate->addDays($days - 1);

        $result = $action->executeRange($startDate, $days);
        $createdCount = $result['created_count'];
        $skippedCount = $result['skipped_count'];

        return response()->json([
            'message' => "Sinkronisasi {$days} hari selesai ({$createdCount} tugas dibuat, {$skippedCount} dilewati).",
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'days' => $days,
            'created_count' => $createdCount,
            'skipped_count' => $skippedCount,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateInProgressTask(Task $task, array $data): JsonResponse
    {
        $changingManpower = array_key_exists('manpower_id', $data)
            && (int) $data['manpower_id'] !== $task->manpower_id;

        $changingDate = array_key_exists('scheduled_date', $data)
            && CarbonImmutable::parse((string) $data['scheduled_date'])->toDateString() !== $task->scheduled_date?->toDateString();

        if ($changingManpower || $changingDate) {
            return response()->json([
                'message' => 'Tugas yang sedang dikerjakan tidak dapat dipindahkan ke tanggal atau manpower lain.',
            ], 409);
        }

        $updates = [];

        if (array_key_exists('title', $data)) {
            $updates['title'] = (string) $data['title'];
        }

        if (array_key_exists('description', $data)) {
            $updates['description'] = $data['description'];
        }

        if (array_key_exists('location_id', $data)) {
            $updates['location_id'] = $data['location_id'] !== null ? (int) $data['location_id'] : null;
        }

        if (array_key_exists('asset_id', $data)) {
            $updates['asset_id'] = $data['asset_id'] !== null ? (int) $data['asset_id'] : null;
        }

        if (array_key_exists('estimated_minutes', $data)) {
            $newEstimatedMinutes = (int) $data['estimated_minutes'];
            $updates['estimated_minutes'] = $newEstimatedMinutes;

            if ($newEstimatedMinutes !== $task->estimated_minutes && $task->started_at !== null) {
                $updates['target_finish_at'] = $task->started_at->copy()->addMinutes($newEstimatedMinutes);
            }
        }

        if ($updates !== []) {
            $task->update($updates);
        }

        return response()->json([
            'message' => 'Tugas sedang dikerjakan berhasil diperbarui.',
            'task' => $this->formatTask($task->fresh() ?? $task),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMatrixPayload(Request $request): array
    {
        [$startDate, $days] = $this->resolveRange($request);
        $endDate = $startDate->addDays($days - 1);

        $dates = [];
        $emptyDateMap = [];

        for ($i = 0; $i < $days; $i++) {
            $current = $startDate->addDays($i);
            $dateString = $current->toDateString();

            $dates[] = [
                'date' => $dateString,
                'day_short' => self::DAY_SHORTS[$current->dayOfWeekIso],
                'day_num' => $current->format('d'),
                'month_short' => self::MONTH_SHORTS[$current->month],
                'year' => $current->format('Y'),
                'is_today' => $current->isToday(),
                'is_weekend' => $current->isWeekend(),
            ];

            $emptyDateMap[$dateString] = [];
        }

        $division = trim($request->string('division')->toString());
        $locationId = $request->integer('location_id');
        $search = trim($request->string('search')->toString());

        $manpowers = Manpower::query()
            ->active()
            ->when(
                $division !== '',
                fn ($query) => $query->where('division', $division)
            )
            ->when(
                $search !== '',
                fn ($query) => $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                })
            )
            ->orderBy('division')
            ->orderBy('name')
            ->get();

        $tasksGrouped = [];
        $leavesGrouped = [];

        if ($manpowers->isNotEmpty()) {
            $manpowerIds = $manpowers->pluck('id');

            $tasks = Task::query()
                ->with(['location', 'asset'])
                ->where('schedule_type', TaskScheduleType::Fixed->value)
                ->whereIn('manpower_id', $manpowerIds)
                ->whereBetween('scheduled_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->when(
                    $locationId > 0,
                    fn ($query) => $query->where('location_id', $locationId)
                )
                ->orderByRaw('scheduled_start_time IS NULL')
                ->orderBy('scheduled_start_time')
                ->orderBy('id')
                ->get();

            foreach ($tasks as $task) {
                $dateKey = $task->scheduled_date?->toDateString();

                if ($dateKey === null) {
                    continue;
                }

                $tasksGrouped[$task->manpower_id][$dateKey][] = $this->formatTask($task);
            }

            $leaves = ManpowerLeave::query()
                ->whereIn('manpower_id', $manpowerIds)
                ->whereBetween('leave_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get();

            foreach ($leaves as $leave) {
                $dateKey = $leave->leave_date?->toDateString();

                if ($dateKey === null) {
                    continue;
                }

                $leavesGrouped[$leave->manpower_id][$dateKey] = [
                    'id' => $leave->id,
                    'type' => $leave->type->value,
                    'type_label' => $leave->type->label(),
                    'notes' => $leave->notes,
                ];
            }
        }

        $manpowerRows = $manpowers->map(function (Manpower $manpower) use ($emptyDateMap, $tasksGrouped, $leavesGrouped): array {
            $tasksByDate = $emptyDateMap;

            foreach ($tasksGrouped[$manpower->id] ?? [] as $dateKey => $items) {
                $tasksByDate[$dateKey] = $items;
            }

            return [
                'id' => $manpower->id,
                'name' => $manpower->name,
                'code' => $manpower->code,
                'division' => $manpower->division,
                'avatar_color' => $manpower->avatar_color,
                'tasks_by_date' => $tasksByDate,
                'leaves_by_date' => $leavesGrouped[$manpower->id] ?? [],
            ];
        })->values()->all();

        return [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'days' => $days,
            'dates' => $dates,
            'manpowers' => $manpowerRows,
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: int}
     */
    private function resolveRange(Request $request): array
    {
        $rawStart = trim($request->string('start_date')->toString());

        if ($rawStart !== '') {
            try {
                $startDate = CarbonImmutable::parse($rawStart)->startOfDay();
            } catch (Throwable) {
                $startDate = CarbonImmutable::now()->startOfWeek(CarbonInterface::MONDAY);
            }
        } else {
            $startDate = CarbonImmutable::now()->startOfWeek(CarbonInterface::MONDAY);
        }

        $requestedDays = $request->integer('days', 7);
        $days = in_array($requestedDays, self::ALLOWED_DAYS, true) ? $requestedDays : 7;

        return [$startDate, $days];
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? $trimmed.':00' : $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTask(Task $task): array
    {
        $task->loadMissing(['location', 'asset']);

        return [
            'id' => $task->id,
            'manpower_id' => $task->manpower_id,
            'location_id' => $task->location_id,
            'location_name' => $task->location?->name,
            'asset_id' => $task->asset_id,
            'asset_name' => $task->asset?->name,
            'asset_code' => $task->asset?->code,
            'scheduled_date' => $task->scheduled_date?->toDateString(),
            'title' => $task->title,
            'description' => $task->description,
            'scheduled_start_time' => $task->scheduled_start_time,
            'estimated_minutes' => $task->estimated_minutes,
            'status' => $task->status->value,
            'status_label' => $task->status->label(),
            'fixed_schedule_id' => $task->fixed_schedule_id,
        ];
    }
}
