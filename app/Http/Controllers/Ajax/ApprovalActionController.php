<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ajax;

use App\Actions\Task\ApproveTaskAction;
use App\Actions\Task\RejectTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\RejectTaskRequest;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalActionController extends Controller
{
    use AuthorizesRequests;

    public function approve(Request $request, Task $task, ApproveTaskAction $action): JsonResponse
    {
        $this->authorize('approve', $task);

        $updatedTask = $action->execute($task, $request->user());

        return response()->json([
            'message' => 'Tugas disetujui dan ditandai selesai.',
            'server_now' => now()->toIso8601String(),
            'task' => [
                'id' => $updatedTask->id,
                'status' => $updatedTask->status->value,
                'approved_by' => $updatedTask->approved_by,
                'approved_at' => $updatedTask->approved_at?->toIso8601String(),
                'completed_at' => $updatedTask->completed_at?->toIso8601String(),
            ],
        ]);
    }

    public function reject(RejectTaskRequest $request, Task $task, RejectTaskAction $action): JsonResponse
    {
        $this->authorize('reject', $task);

        $updatedTask = $action->execute($task, $request->validated('rejection_reason'));

        return response()->json([
            'message' => 'Tugas dikembalikan untuk perbaikan.',
            'server_now' => now()->toIso8601String(),
            'task' => [
                'id' => $updatedTask->id,
                'status' => $updatedTask->status->value,
                'rejection_reason' => $updatedTask->rejection_reason,
            ],
        ]);
    }
}
