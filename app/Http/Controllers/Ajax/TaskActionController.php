<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ajax;

use App\Actions\Task\CancelTaskAction;
use App\Actions\Task\CompleteTaskAction;
use App\Actions\Task\CreateAdhocTaskAction;
use App\Actions\Task\StartTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\CancelTaskRequest;
use App\Http\Requests\Task\CompleteTaskRequest;
use App\Http\Requests\Task\StoreAdhocTaskRequest;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

class TaskActionController extends Controller
{
    use AuthorizesRequests;

    public function storeAdhoc(StoreAdhocTaskRequest $request, CreateAdhocTaskAction $action): JsonResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['auto_start'] = $request->boolean('auto_start');

        $result = $action->execute($data);

        return response()->json([
            'message' => 'Tugas ad-hoc berhasil dibuat.',
            'warning' => $result['warning'],
            'server_now' => now()->toIso8601String(),
            'task' => $this->formatTask($result['task']),
        ], 201);
    }

    public function start(Task $task, StartTaskAction $action): JsonResponse
    {
        $this->authorize('update', $task);

        $updatedTask = $action->execute($task);

        return response()->json([
            'message' => 'Tugas dimulai.',
            'server_now' => now()->toIso8601String(),
            'task' => $this->formatTask($updatedTask),
        ]);
    }

    public function complete(CompleteTaskRequest $request, Task $task, CompleteTaskAction $action): JsonResponse
    {
        $this->authorize('update', $task);

        $updatedTask = $action->execute($task, $request->validated('notes'));

        return response()->json([
            'message' => 'Tugas berhasil diselesaikan.',
            'server_now' => now()->toIso8601String(),
            'task' => $this->formatTask($updatedTask),
        ]);
    }

    public function cancel(CancelTaskRequest $request, Task $task, CancelTaskAction $action): JsonResponse
    {
        $this->authorize('update', $task);

        $updatedTask = $action->execute($task, $request->validated('notes'));

        return response()->json([
            'message' => 'Tugas dibatalkan.',
            'server_now' => now()->toIso8601String(),
            'task' => $this->formatTask($updatedTask),
        ]);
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
            'title' => $task->title,
            'description' => $task->description,
            'schedule_type' => $task->schedule_type->value,
            'status' => $task->status->value,
            'scheduled_date' => $task->scheduled_date?->toDateString(),
            'scheduled_start_time' => $task->scheduled_start_time,
            'estimated_minutes' => $task->estimated_minutes,
            'started_at' => $task->started_at?->toIso8601String(),
            'target_finish_at' => $task->target_finish_at?->toIso8601String(),
            'completed_at' => $task->completed_at?->toIso8601String(),
            'notes' => $task->notes,
        ];
    }
}
