<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskEvidence;
use App\Models\TaskMaterial;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View|JsonResponse
    {
        abort_unless($request->user()?->hasPermission('approvals.view') ?? false, 403);

        $tasks = Task::query()
            ->waitingApproval()
            ->with([
                'manpower',
                'location',
                'asset',
                'beforeEvidences.uploader',
                'beforeEvidences.checklist',
                'afterEvidences.uploader',
                'afterEvidences.checklist',
                'checklists',
                'materials',
            ])
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();

        if ($request->wantsJson()) {
            return response()->json([
                'tasks' => $tasks->map(fn (Task $task): array => $this->formatApprovalTask($task))->values()->all(),
            ]);
        }

        return view('approvals.index', [
            'tasks' => $tasks,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatApprovalTask(Task $task): array
    {
        $mapEvidence = fn (TaskEvidence $evidence): array => [
            'id' => $evidence->id,
            'task_checklist_id' => $evidence->task_checklist_id,
            'checklist_label' => $evidence->checklist?->label,
            'type' => $evidence->type->value,
            'image_url' => route('task-evidences.image', $evidence, false),
            'description' => $evidence->description,
            'latitude' => $evidence->latitude,
            'longitude' => $evidence->longitude,
            'captured_at_formatted' => $evidence->captured_at !== null
                ? $evidence->captured_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s').' WIB'
                : null,
            'created_at' => $evidence->created_at?->toIso8601String(),
        ];

        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'location_name' => $task->location?->name,
            'asset_id' => $task->asset_id,
            'asset_name' => $task->asset?->name,
            'asset_code' => $task->asset?->code,
            'estimated_minutes' => (int) $task->estimated_minutes,
            'actual_duration_minutes' => $task->actualDurationMinutes(),
            'started_at' => $task->started_at?->toIso8601String(),
            'start_latitude' => $task->start_latitude,
            'start_longitude' => $task->start_longitude,
            'start_qr_verified' => (bool) $task->start_qr_verified,
            'start_qr_scanned_at' => $task->start_qr_scanned_at?->toIso8601String(),
            'submitted_at' => $task->submitted_at?->toIso8601String(),
            'submit_latitude' => $task->submit_latitude,
            'submit_longitude' => $task->submit_longitude,
            'is_qr_verified' => $task->qr_verified_at !== null,
            'qr_verified_at_formatted' => $task->qr_verified_at !== null
                ? $task->qr_verified_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB'
                : null,
            'notes' => $task->notes,
            'manpower' => $task->manpower ? [
                'id' => $task->manpower->id,
                'name' => $task->manpower->name,
                'code' => $task->manpower->code,
                'division' => $task->manpower->division,
                'avatar_color' => $task->manpower->avatar_color,
            ] : null,
            'before_evidences' => $task->beforeEvidences->values()->map($mapEvidence)->all(),
            'after_evidences' => $task->afterEvidences->values()->map($mapEvidence)->all(),
            'checklists' => $task->checklists
                ->map(fn (TaskChecklist $item): array => [
                    'id' => $item->id,
                    'label' => $item->label,
                    'is_checked' => $item->is_checked,
                    'checked_at' => $item->checked_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
            'checklist_summary' => [
                'total' => $task->checklists->count(),
                'checked' => $task->checklists->where('is_checked', true)->count(),
            ],
            'materials' => $task->materials
                ->map(fn (TaskMaterial $material): array => [
                    'id' => $material->id,
                    'name' => $material->name,
                    'quantity' => (float) $material->quantity,
                    'unit' => $material->unit,
                    'unit_cost' => (int) $material->unit_cost,
                    'total_cost' => (int) $material->total_cost,
                    'notes' => $material->notes,
                ])
                ->values()
                ->all(),
            'total_material_cost' => $task->totalMaterialCost(),
        ];
    }
}
