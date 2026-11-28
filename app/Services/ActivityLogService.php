<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLogService
{
    /**
     * Mencatat aktivitas pengguna ke dalam tabel activity_logs.
     * Pemanggilan dibungkus try-catch agar tidak menggagalkan transaksi utama.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null,
    ): ActivityLog {
        $resolvedActor = $actor ?? auth()->user();
        $userId = $resolvedActor instanceof User ? $resolvedActor->id : null;
        $userName = $resolvedActor instanceof User ? $resolvedActor->name : null;

        $payload = [
            'user_id' => $userId,
            'user_name' => $userName,
            'action' => $action,
            'subject_type' => $subject !== null ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => mb_substr($description, 0, 255),
            'properties' => $properties !== [] ? $properties : null,
            'ip_address' => request()?->ip(),
            'created_at' => now('Asia/Jakarta'),
        ];

        try {
            return ActivityLog::query()->create($payload);
        } catch (Throwable $e) {
            Log::warning('Gagal mencatat activity log.', [
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return new ActivityLog($payload);
        }
    }
}
