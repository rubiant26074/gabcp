<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EvidenceType;
use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Http\Requests\Task\StoreTaskEvidenceRequest;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskEvidence;
use App\Services\ImageGeoTagService;
use App\Services\MyTaskPortalService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskEvidenceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly MyTaskPortalService $portalService,
        private readonly ImageGeoTagService $geoTagService,
    ) {}

    public function store(StoreTaskEvidenceRequest $request, Task $task): JsonResponse
    {
        if ($task->status !== TaskStatus::InProgress) {
            throw new TaskConflictException('Foto bukti hanya dapat diunggah saat tugas sedang dikerjakan.');
        }

        $task->loadMissing(['location', 'manpower']);

        $type = EvidenceType::from($request->validated('type'));
        $rawChecklistId = $request->validated('task_checklist_id');
        $taskChecklistId = $rawChecklistId !== null ? (int) $rawChecklistId : null;

        if ($taskChecklistId !== null) {
            $belongsToTask = TaskChecklist::query()
                ->where('id', $taskChecklistId)
                ->where('task_id', $task->id)
                ->exists();

            if (! $belongsToTask) {
                throw new TaskConflictException('Item checklist tidak ditemukan pada tugas ini.');
            }
        }

        /** @var array<int, UploadedFile> $photos */
        $photos = $request->file('photos', []);
        /** @var array<int, string|null> $descriptions */
        $descriptions = $request->validated('descriptions', []);

        $rawLatitude = $request->validated('latitude');
        $rawLongitude = $request->validated('longitude');
        $latitude = $rawLatitude !== null ? (float) $rawLatitude : null;
        $longitude = $rawLongitude !== null ? (float) $rawLongitude : null;

        $rawCapturedAt = $request->validated('captured_at');
        $capturedAt = $rawCapturedAt !== null
            ? Carbon::parse((string) $rawCapturedAt)->timezone('Asia/Jakarta')
            : now('Asia/Jakarta');

        $shouldStampServer = ! $request->boolean('is_geotagged');
        $typeLabel = strtoupper($type->value);
        $locationName = $task->location?->name;
        $manpowerName = $task->manpower?->name ?? ($request->user()?->name ?? 'Manpower');

        $storedPaths = [];

        try {
            $createdEvidences = DB::transaction(function () use (
                $request,
                $task,
                $taskChecklistId,
                $type,
                $photos,
                $descriptions,
                $latitude,
                $longitude,
                $capturedAt,
                $shouldStampServer,
                $typeLabel,
                $locationName,
                $manpowerName,
                &$storedPaths,
            ): array {
                $evidences = [];

                foreach ($photos as $index => $photo) {
                    $path = $this->storePhoto(
                        photo: $photo,
                        taskId: $task->id,
                        shouldStamp: $shouldStampServer,
                        typeLabel: $typeLabel,
                        locationName: $locationName,
                        manpowerName: $manpowerName,
                        capturedAt: $capturedAt,
                        latitude: $latitude,
                        longitude: $longitude,
                    );

                    $storedPaths[] = $path;
                    $description = isset($descriptions[$index]) ? trim((string) $descriptions[$index]) : null;

                    $evidences[] = TaskEvidence::query()->create([
                        'task_id' => $task->id,
                        'task_checklist_id' => $taskChecklistId,
                        'uploaded_by' => $request->user()?->id,
                        'type' => $type,
                        'file_path' => $path,
                        'description' => $description !== '' ? $description : null,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'captured_at' => $capturedAt,
                    ]);
                }

                return $evidences;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        $count = count($createdEvidences);

        return response()->json([
            'message' => "{$count} foto bukti berhasil diunggah.",
            'evidences' => array_map(
                fn (TaskEvidence $evidence): array => $this->portalService->formatEvidence($evidence),
                $createdEvidences
            ),
        ], 201);
    }

    private function storePhoto(
        UploadedFile $photo,
        int $taskId,
        bool $shouldStamp,
        string $typeLabel,
        ?string $locationName,
        string $manpowerName,
        Carbon $capturedAt,
        ?float $latitude,
        ?float $longitude,
    ): string {
        $directory = "task-evidences/{$taskId}";

        if ($shouldStamp) {
            $extension = strtolower($photo->getClientOriginalExtension() ?: $photo->extension() ?: 'jpg');
            $stampedBinary = $this->geoTagService->stampFile(
                filePath: $photo->getRealPath(),
                typeLabel: $typeLabel,
                locationName: $locationName,
                manpowerName: $manpowerName,
                capturedAt: $capturedAt,
                latitude: $latitude,
                longitude: $longitude,
                extension: $extension,
            );

            if ($stampedBinary !== null) {
                $normalizedExt = $extension === 'jpeg' ? 'jpg' : $extension;
                $targetPath = "{$directory}/".Str::uuid().".{$normalizedExt}";
                $written = Storage::disk('local')->put($targetPath, $stampedBinary);

                if (! $written) {
                    throw new TaskConflictException('Gagal menyimpan file foto bukti.');
                }

                return $targetPath;
            }
        }

        $path = Storage::disk('local')->putFile($directory, $photo);

        if ($path === false) {
            throw new TaskConflictException('Gagal menyimpan file foto bukti.');
        }

        return $path;
    }

    public function destroy(TaskEvidence $evidence): JsonResponse
    {
        $evidence->loadMissing('task.manpower');

        $this->authorize('deleteEvidence', $evidence->task);

        if ($evidence->task->status !== TaskStatus::InProgress) {
            return response()->json([
                'message' => 'Foto bukti hanya dapat dihapus saat tugas sedang dikerjakan.',
            ], 409);
        }

        $filePath = $evidence->file_path;
        $evidence->delete();

        if ($filePath !== '') {
            Storage::disk('local')->delete($filePath);
        }

        return response()->json([
            'message' => 'Foto bukti berhasil dihapus.',
        ]);
    }

    public function showImage(TaskEvidence $evidence): StreamedResponse
    {
        $evidence->loadMissing('task.manpower');

        $this->authorize('view', $evidence->task);

        if (! Storage::disk('local')->exists($evidence->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($evidence->file_path);
    }
}
