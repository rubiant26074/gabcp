<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ajax;

use App\Actions\Task\StartTaskAction;
use App\Actions\Task\SubmitTaskForApprovalAction;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\SubmitTaskRequest;
use App\Models\Asset;
use App\Models\Location;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Services\MyTaskPortalService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MyTaskActionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly MyTaskPortalService $portalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $manpower = $user?->manpower;

        abort_unless($user !== null && $user->hasPermission('my_tasks.access') && $manpower !== null && $manpower->is_active, 403);

        return response()->json(
            $this->portalService->getPayload($manpower)
        );
    }

    public function start(Request $request, Task $task, StartTaskAction $action): JsonResponse
    {
        $this->authorize('start', $task);

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'qr_code' => ['nullable', 'string', 'max:255'],
        ]);

        $latitude = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $longitude = isset($validated['longitude']) ? (float) $validated['longitude'] : null;

        $qrVerified = false;
        if (! empty($validated['qr_code'])) {
            $task->loadMissing('location');
            $token = $this->extractLocationToken((string) $validated['qr_code']);

            if ($task->location_id !== null) {
                $locationName = $task->location?->name ?? 'Tidak diketahui';
                $expectedToken = (string) ($task->location?->qr_token ?? '');

                if ($token === '' || $expectedToken === '' || ! hash_equals($expectedToken, $token)) {
                    return response()->json([
                        'message' => "QR Code tidak sesuai dengan lokasi tugas ({$locationName}).",
                    ], 422);
                }

                $qrVerified = true;
            } elseif ($token !== '' && Location::query()->where('qr_token', $token)->exists()) {
                $qrVerified = true;
            }
        }

        $updatedTask = $action->execute($task, $latitude, $longitude, $qrVerified);

        return response()->json([
            'message' => 'Tugas dimulai.',
            'server_now' => now()->toIso8601String(),
            'task' => $this->portalService->formatTask($updatedTask),
        ]);
    }

    public function qrLookup(Request $request): JsonResponse
    {
        $user = $request->user();
        $manpower = $user?->manpower;

        abort_unless($user !== null && $user->hasPermission('my_tasks.access') && $manpower !== null && $manpower->is_active, 403);

        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:255'],
        ]);

        $qrCode = trim((string) $validated['qr_code']);

        if (preg_match('/LOC:([^\s\/?#]+)/i', $qrCode, $matches) === 1) {
            $location = Location::query()->where('qr_token', $matches[1])->first();

            if ($location === null) {
                return response()->json([
                    'message' => 'QR Code lokasi tidak ditemukan.',
                ], 404);
            }

            $matchingTaskIds = [];
            if ($manpower !== null) {
                $matchingTaskIds = Task::query()
                    ->where('manpower_id', $manpower->id)
                    ->where('location_id', $location->id)
                    ->whereIn('status', [
                        TaskStatus::Pending->value,
                        TaskStatus::Revision->value,
                        TaskStatus::InProgress->value,
                    ])
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->values()
                    ->all();
            }

            return response()->json([
                'type' => 'location',
                'location' => [
                    'id' => $location->id,
                    'name' => $location->name,
                    'qr_code' => "LOC:{$location->qr_token}",
                ],
                'matching_task_ids' => $matchingTaskIds,
            ]);
        }

        $asset = null;

        if (preg_match('/\/assets\/(\d+)/i', $qrCode, $assetMatches) === 1) {
            $asset = Asset::query()
                ->active()
                ->whereKey((int) $assetMatches[1])
                ->first();
        }

        if ($asset === null) {
            $asset = Asset::query()
                ->active()
                ->where('code', $qrCode)
                ->first();
        }

        if ($asset === null) {
            return response()->json([
                'message' => 'QR Code aset atau lokasi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'type' => 'asset',
            'asset' => [
                'id' => $asset->id,
                'code' => $asset->code,
                'name' => $asset->name,
                'url' => route('assets.show', $asset, false),
            ],
        ]);
    }

    private function extractLocationToken(string $qrCode): string
    {
        $trimmed = trim($qrCode);

        if (preg_match('/LOC:([^\s\/?#]+)/i', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        return $trimmed;
    }

    public function submit(SubmitTaskRequest $request, Task $task, SubmitTaskForApprovalAction $action): JsonResponse
    {
        $this->authorize('submitForApproval', $task);

        $validated = $request->validated();
        $latitude = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $longitude = isset($validated['longitude']) ? (float) $validated['longitude'] : null;

        $updatedTask = $action->execute(
            $task,
            $validated['notes'] ?? null,
            $latitude,
            $longitude,
        );

        return response()->json([
            'message' => 'Tugas berhasil dikirim untuk approval.',
            'server_now' => now()->toIso8601String(),
            'task' => $this->portalService->formatTask($updatedTask),
        ]);
    }

    public function toggleChecklist(Request $request, Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('executeAsManpower', $task);

        abort_if($checklist->task_id !== $task->id, 404);

        if ($task->status !== TaskStatus::InProgress) {
            return response()->json([
                'message' => 'Checklist hanya dapat diubah saat tugas sedang dikerjakan.',
            ], 409);
        }

        $newChecked = ! $checklist->is_checked;

        $checklist->update([
            'is_checked' => $newChecked,
            'checked_at' => $newChecked ? now('Asia/Jakarta') : null,
            'checked_by' => $newChecked ? $request->user()?->id : null,
        ]);

        $total = $task->checklists()->count();
        $checked = $task->checklists()->where('is_checked', true)->count();

        return response()->json([
            'message' => $newChecked ? 'Checklist ditandai selesai.' : 'Checklist dibatalkan.',
            'checklist' => [
                'id' => $checklist->id,
                'label' => $checklist->label,
                'is_checked' => $checklist->is_checked,
                'checked_at' => $checklist->checked_at?->toIso8601String(),
            ],
            'checklist_summary' => [
                'total' => $total,
                'checked' => $checked,
            ],
        ]);
    }

    public function scanQr(Request $request): JsonResponse
    {
        $user = $request->user();
        $manpower = $user?->manpower;

        abort_unless(
            $user !== null && $user->hasPermission('my_tasks.access') && $manpower !== null && $manpower->is_active,
            403
        );

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);

        $code = trim((string) $validated['code']);
        $today = now('Asia/Jakarta')->toDateString();

        $location = $this->resolveLocationFromQrCode($code);

        if ($location !== null) {
            $inProgressTask = Task::query()
                ->where('manpower_id', $manpower->id)
                ->where('location_id', $location->id)
                ->where('status', TaskStatus::InProgress->value)
                ->latest('started_at')
                ->first();

            if ($inProgressTask !== null) {
                $inProgressTask->qr_verified_at = now('Asia/Jakarta');
                $inProgressTask->qr_verified_payload = Str::limit($code, 120, '');
                $inProgressTask->save();

                return response()->json([
                    'type' => 'location',
                    'location' => [
                        'id' => $location->id,
                        'name' => $location->name,
                    ],
                    'verified' => true,
                    'matched_task_id' => $inProgressTask->id,
                    'message' => "QR lokasi {$location->name} terverifikasi untuk tugas yang sedang dikerjakan.",
                ]);
            }

            $scheduledTask = Task::query()
                ->where('manpower_id', $manpower->id)
                ->where('location_id', $location->id)
                ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::Revision->value])
                ->whereDate('scheduled_date', $today)
                ->orderBy('scheduled_date')
                ->orderBy('scheduled_start_time')
                ->orderBy('id')
                ->first();

            return response()->json([
                'type' => 'location',
                'location' => [
                    'id' => $location->id,
                    'name' => $location->name,
                ],
                'verified' => false,
                'matched_task_id' => $scheduledTask?->id,
                'message' => $scheduledTask !== null
                    ? "Lokasi {$location->name} terdeteksi. Mulai tugas terkait terlebih dahulu untuk verifikasi QR."
                    : "Lokasi {$location->name} terdeteksi, namun tidak ada tugas Anda di lokasi ini hari ini.",
            ]);
        }

        $asset = $this->resolveAssetFromQrCode($code);

        if ($asset !== null) {
            $inProgressTask = Task::query()
                ->where('manpower_id', $manpower->id)
                ->where('asset_id', $asset->id)
                ->where('status', TaskStatus::InProgress->value)
                ->latest('started_at')
                ->first();

            if ($inProgressTask !== null) {
                $inProgressTask->qr_verified_at = now('Asia/Jakarta');
                $inProgressTask->qr_verified_payload = Str::limit($code, 120, '');
                $inProgressTask->save();
            }

            return response()->json([
                'type' => 'asset',
                'asset' => [
                    'id' => $asset->id,
                    'code' => $asset->code,
                    'name' => $asset->name,
                    'url' => route('assets.show', $asset, false),
                ],
                'verified' => $inProgressTask !== null,
                'matched_task_id' => $inProgressTask?->id,
                'message' => $inProgressTask !== null
                    ? "QR aset {$asset->name} ({$asset->code}) terverifikasi untuk tugas yang sedang dikerjakan."
                    : "Aset {$asset->name} ({$asset->code}) terdeteksi.",
            ]);
        }

        return response()->json([
            'message' => 'Kode QR tidak dikenali sebagai lokasi atau aset terdaftar.',
        ], 404);
    }

    private function resolveLocationFromQrCode(string $code): ?Location
    {
        if (preg_match('/^ga-loc:(\d+)$/i', $code, $matches) === 1) {
            return Location::query()->active()->find((int) $matches[1]);
        }

        if (preg_match('/\/locations\/(\d+)(?:[\/?#]|$)/i', $code, $matches) === 1) {
            return Location::query()->active()->find((int) $matches[1]);
        }

        return null;
    }

    private function resolveAssetFromQrCode(string $code): ?Asset
    {
        if (preg_match('/\/assets\/(\d+)(?:[\/?#]|$)/i', $code, $matches) === 1) {
            return Asset::query()->active()->find((int) $matches[1]);
        }

        return Asset::query()
            ->active()
            ->where('code', $code)
            ->first();
    }
}
