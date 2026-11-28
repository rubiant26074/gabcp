<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskEvidence;
use App\Models\TaskMaterial;

class MyTaskPortalService
{
    /**
     * Mengambil payload lengkap portal /my-tasks untuk seorang manpower.
     *
     * @return array<string, mixed>
     */
    public function getPayload(Manpower $manpower): array
    {
        $now = now();
        $today = $now->toDateString();

        $activeTask = Task::query()
            ->where('manpower_id', $manpower->id)
            ->where('status', TaskStatus::InProgress->value)
            ->with(['location', 'asset', 'beforeEvidences.checklist', 'afterEvidences.checklist', 'checklists', 'materials'])
            ->latest('started_at')
            ->first();

        $tasks = Task::query()
            ->where('manpower_id', $manpower->id)
            ->with(['location', 'asset', 'beforeEvidences.checklist', 'afterEvidences.checklist', 'checklists', 'materials'])
            ->where(function ($query) use ($today): void {
                $query->where(function ($q) use ($today): void {
                    $q->whereDate('scheduled_date', '<=', $today)
                        ->whereIn('status', [
                            TaskStatus::Revision->value,
                            TaskStatus::Pending->value,
                            TaskStatus::WaitingApproval->value,
                        ]);
                })->orWhere(function ($q) use ($today): void {
                    $q->where('status', TaskStatus::Completed->value)
                        ->whereDate('completed_at', $today);
                });
            })
            ->orderByRaw(
                'CASE status WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 ELSE 5 END',
                [
                    TaskStatus::Revision->value,
                    TaskStatus::Pending->value,
                    TaskStatus::WaitingApproval->value,
                    TaskStatus::Completed->value,
                ]
            )
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_start_time')
            ->orderBy('id')
            ->get();

        return [
            'server_now' => $now->toIso8601String(),
            'manpower' => [
                'id' => $manpower->id,
                'name' => $manpower->name,
                'code' => $manpower->code,
                'division' => $manpower->division,
            ],
            'active_task' => $activeTask !== null ? $this->formatTask($activeTask) : null,
            'tasks' => $tasks->map(fn (Task $task): array => $this->formatTask($task))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatTask(Task $task): array
    {
        $task->loadMissing(['location', 'asset', 'beforeEvidences.checklist', 'afterEvidences.checklist', 'checklists', 'materials']);

        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'location_id' => $task->location_id,
            'location_name' => $task->location?->name,
            'asset_id' => $task->asset_id,
            'asset_name' => $task->asset?->name,
            'asset_code' => $task->asset?->code,
            'schedule_type' => $task->schedule_type->value,
            'status' => $task->status->value,
            'scheduled_date' => $task->scheduled_date?->toDateString(),
            'scheduled_date_label' => $task->scheduled_date?->copy()->locale('id')->translatedFormat('l, d M Y'),
            'scheduled_start_time' => $task->scheduled_start_time,
            'estimated_minutes' => $task->estimated_minutes,
            'started_at' => $task->started_at?->toIso8601String(),
            'start_latitude' => $task->start_latitude,
            'start_longitude' => $task->start_longitude,
            'start_qr_verified' => (bool) $task->start_qr_verified,
            'start_qr_scanned_at' => $task->start_qr_scanned_at?->toIso8601String(),
            'target_finish_at' => $task->target_finish_at?->toIso8601String(),
            'submitted_at' => $task->submitted_at?->toIso8601String(),
            'submit_latitude' => $task->submit_latitude,
            'submit_longitude' => $task->submit_longitude,
            'is_qr_verified' => $task->qr_verified_at !== null,
            'qr_verified_at_formatted' => $task->qr_verified_at !== null
                ? $task->qr_verified_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB'
                : null,
            'completed_at' => $task->completed_at?->toIso8601String(),
            'rejection_reason' => $task->rejection_reason,
            'notes' => $task->notes,
            'before_evidences' => $task->beforeEvidences
                ->map(fn (TaskEvidence $evidence): array => $this->formatEvidence($evidence))
                ->values()
                ->all(),
            'after_evidences' => $task->afterEvidences
                ->map(fn (TaskEvidence $evidence): array => $this->formatEvidence($evidence))
                ->values()
                ->all(),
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

    /**
     * @return array<string, mixed>
     */
    public function formatEvidence(TaskEvidence $evidence): array
    {
        $evidence->loadMissing('checklist');

        return [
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
    }
}
