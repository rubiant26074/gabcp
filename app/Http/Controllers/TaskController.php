<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Models\Asset;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskEvidence;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Task::class);

        $tasks = Task::query()
            ->with(['manpower', 'fixedSchedule', 'creator', 'location', 'asset'])
            ->when(
                $request->filled('date'),
                fn ($query) => $query->whereDate('scheduled_date', $request->string('date')->toString())
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')->toString())
            )
            ->when(
                $request->filled('schedule_type'),
                fn ($query) => $query->where('schedule_type', $request->string('schedule_type')->toString())
            )
            ->when(
                $request->filled('manpower_id'),
                fn ($query) => $query->where('manpower_id', $request->integer('manpower_id'))
            )
            ->when(
                $request->filled('location_id'),
                fn ($query) => $query->where('location_id', $request->integer('location_id'))
            )
            ->when(
                $request->filled('asset_id'),
                fn ($query) => $query->where('asset_id', $request->integer('asset_id'))
            )
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where('title', 'like', '%'.$request->string('search')->toString().'%')
            )
            ->latest('scheduled_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('tasks.index', [
            'tasks' => $tasks,
            'manpowers' => Manpower::query()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'assets' => Asset::query()->active()->orderBy('name')->get(['id', 'code', 'name']),
            'statuses' => TaskStatus::cases(),
            'scheduleTypes' => TaskScheduleType::cases(),
        ]);
    }

    public function show(Task $task): View
    {
        $this->authorize('view', $task);

        $task->load([
            'manpower',
            'fixedSchedule',
            'creator',
            'location',
            'asset',
            'approver',
            'beforeEvidences.uploader',
            'beforeEvidences.checklist',
            'afterEvidences.uploader',
            'afterEvidences.checklist',
            'evidences.uploader',
            'evidences.checklist',
            'checklists.checker',
            'materials',
        ]);

        return view('tasks.show', [
            'task' => $task,
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function exportPdf(Task $task): Response
    {
        $this->authorize('view', $task);

        $task->load([
            'manpower',
            'location',
            'asset',
            'approver',
            'checklists.checker',
            'beforeEvidences.uploader',
            'beforeEvidences.checklist',
            'afterEvidences.uploader',
            'afterEvidences.checklist',
            'materials',
        ]);

        $beforeEvidences = $task->beforeEvidences->values();
        $afterEvidences = $task->afterEvidences->values();
        $pairCount = max($beforeEvidences->count(), $afterEvidences->count());

        $evidencePairs = [];
        for ($index = 0; $index < $pairCount; $index++) {
            $evidencePairs[] = [
                'number' => $index + 1,
                'before' => $this->formatEvidenceForPdf($beforeEvidences->get($index)),
                'after' => $this->formatEvidenceForPdf($afterEvidences->get($index)),
            ];
        }

        $pdf = Pdf::loadView('pdf.task-detail', [
            'task' => $task,
            'evidencePairs' => $evidencePairs,
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("laporan-tugas-{$task->id}.pdf");
    }

    /**
     * @return array{
     *     id: int,
     *     description: ?string,
     *     captured_at: ?CarbonInterface,
     *     uploader_name: ?string,
     *     latitude: ?float,
     *     longitude: ?float,
     *     data_uri: ?string,
     * }|null
     */
    private function formatEvidenceForPdf(?TaskEvidence $evidence): ?array
    {
        if ($evidence === null) {
            return null;
        }

        $dataUri = null;
        $disk = Storage::disk('local');

        if ($evidence->file_path !== '' && $disk->exists($evidence->file_path)) {
            $content = $disk->get($evidence->file_path);

            if ($content !== null && $content !== '') {
                $mimeType = $this->detectImageMimeType($content, $evidence->file_path);
                $dataUri = 'data:'.$mimeType.';base64,'.base64_encode($content);
            }
        }

        return [
            'id' => $evidence->id,
            'description' => $evidence->description,
            'captured_at' => $evidence->captured_at,
            'uploader_name' => $evidence->uploader?->name,
            'latitude' => $evidence->latitude,
            'longitude' => $evidence->longitude,
            'data_uri' => $dataUri,
        ];
    }

    private function detectImageMimeType(string $content, string $filePath): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($content);

            if (is_string($detected) && str_starts_with($detected, 'image/')) {
                return $detected;
            }
        }

        return match (strtolower(pathinfo($filePath, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
