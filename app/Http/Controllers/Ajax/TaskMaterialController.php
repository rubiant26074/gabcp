<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskMaterialRequest;
use App\Models\Task;
use App\Models\TaskMaterial;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskMaterialController extends Controller
{
    public function store(StoreTaskMaterialRequest $request, Task $task): JsonResponse
    {
        $this->authorizeAccess($request->user(), $task);

        if ($task->status->isFinal()) {
            return response()->json([
                'message' => 'Material tidak dapat ditambahkan karena tugas sudah berstatus final.',
            ], 409);
        }

        $data = $request->validated();
        $quantity = (float) $data['quantity'];
        $unitCost = (int) $data['unit_cost'];
        $totalCost = (int) round($quantity * $unitCost);
        $notes = isset($data['notes']) ? trim((string) $data['notes']) : null;

        $material = TaskMaterial::query()->create([
            'task_id' => $task->id,
            'name' => trim((string) $data['name']),
            'quantity' => $quantity,
            'unit' => trim((string) $data['unit']),
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'notes' => $notes !== '' ? $notes : null,
            'added_by' => $request->user()?->id,
        ]);

        $totalMaterialCost = (int) $task->materials()->sum('total_cost');

        return response()->json([
            'message' => 'Material berhasil ditambahkan.',
            'material' => [
                'id' => $material->id,
                'name' => $material->name,
                'quantity' => (float) $material->quantity,
                'unit' => $material->unit,
                'unit_cost' => (int) $material->unit_cost,
                'total_cost' => (int) $material->total_cost,
                'notes' => $material->notes,
            ],
            'total_material_cost' => $totalMaterialCost,
        ], 201);
    }

    public function destroy(Request $request, Task $task, TaskMaterial $material): JsonResponse
    {
        $this->authorizeAccess($request->user(), $task);

        abort_if($material->task_id !== $task->id, 404);

        if ($task->status->isFinal()) {
            return response()->json([
                'message' => 'Material tidak dapat dihapus karena tugas sudah berstatus final.',
            ], 409);
        }

        $material->delete();

        $totalMaterialCost = (int) $task->materials()->sum('total_cost');

        return response()->json([
            'message' => 'Material berhasil dihapus.',
            'total_material_cost' => $totalMaterialCost,
        ], 200);
    }

    private function authorizeAccess(?User $user, Task $task): void
    {
        if ($user === null) {
            abort(403);
        }

        $task->loadMissing('manpower:id,user_id');

        $isOwnerStaff = $task->manpower?->user_id === $user->id && $user->hasPermission('my_tasks.access');
        $isOperational = $user->hasPermission('tasks.create') || $user->hasPermission('approvals.decide');

        abort_unless($isOwnerStaff || $isOperational, 403, 'Anda tidak memiliki izin untuk mengelola material pada tugas ini.');
    }
}
