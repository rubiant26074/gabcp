<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\ServiceTicket;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class AppNotificationService
{
    public function __construct(
        private readonly ExternalNotificationService $externalNotificationService = new ExternalNotificationService,
    ) {}

    public function notifyTaskAssigned(Task $task): void
    {
        $task->loadMissing('manpower');

        try {
            $this->externalNotificationService->sendTaskAssigned($task);
        } catch (Throwable $e) {
            Log::warning('Gagal memicu notifikasi eksternal task assigned.', [
                'task_id' => $task->id,
                'error' => $e->getMessage(),
            ]);
        }

        $userId = $task->manpower?->user_id;

        if ($userId === null) {
            return;
        }

        AppNotification::query()->create([
            'user_id' => $userId,
            'title' => 'Tugas Baru Diberikan',
            'message' => "Anda mendapat tugas baru: {$task->title}.",
            'type' => 'task_assigned',
            'url' => route('my-tasks.index', [], false),
        ]);
    }

    public function notifyWaitingApproval(Task $task): void
    {
        $task->loadMissing('manpower');

        try {
            $this->externalNotificationService->sendWaitingApproval($task);
        } catch (Throwable $e) {
            Log::warning('Gagal memicu notifikasi eksternal waiting approval.', [
                'task_id' => $task->id,
                'error' => $e->getMessage(),
            ]);
        }

        $recipientIds = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Supervisor->value])
            ->pluck('id');

        if ($recipientIds->isEmpty()) {
            return;
        }

        $manpowerName = $task->manpower?->name ?? 'Manpower';
        $url = route('approvals.index', [], false);
        $now = now();

        $rows = $recipientIds->map(fn (int $userId): array => [
            'user_id' => $userId,
            'title' => 'Tugas Menunggu Approval',
            'message' => "{$manpowerName} mengajukan approval untuk tugas: {$task->title}.",
            'type' => 'waiting_approval',
            'url' => $url,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        AppNotification::query()->insert($rows);
    }

    public function notifyApprovalDecision(Task $task, bool $approved): void
    {
        $task->loadMissing('manpower');

        try {
            $this->externalNotificationService->sendApprovalDecision($task, $approved);
        } catch (Throwable $e) {
            Log::warning('Gagal memicu notifikasi eksternal approval decision.', [
                'task_id' => $task->id,
                'error' => $e->getMessage(),
            ]);
        }

        $userId = $task->manpower?->user_id;

        if ($userId === null) {
            return;
        }

        if ($approved) {
            $title = 'Tugas Disetujui';
            $message = "Tugas \"{$task->title}\" telah disetujui dan ditandai selesai.";
            $type = 'task_approved';
        } else {
            $reason = $task->rejection_reason ? " Alasan: {$task->rejection_reason}" : '';
            $title = 'Tugas Perlu Perbaikan';
            $message = "Tugas \"{$task->title}\" dikembalikan untuk perbaikan.{$reason}";
            $type = 'task_revision';
        }

        AppNotification::query()->create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'url' => route('my-tasks.index', [], false),
        ]);
    }

    public function notifyTicketCreated(ServiceTicket $ticket): void
    {
        $recipientIds = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Supervisor->value])
            ->pluck('id');

        if ($recipientIds->isEmpty()) {
            return;
        }

        $url = route('tickets.show', $ticket, false);
        $now = now();

        $rows = $recipientIds->map(fn (int $userId): array => [
            'user_id' => $userId,
            'title' => 'Tiket Layanan Baru',
            'message' => "{$ticket->requester_name} mengajukan tiket {$ticket->ticket_code}: {$ticket->title}.",
            'type' => 'ticket_created',
            'url' => $url,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        AppNotification::query()->insert($rows);
    }

    public function notifyTaskWarning(Task $task, int $remainingMinutes): void
    {
        $task->loadMissing(['manpower', 'location']);

        try {
            $this->externalNotificationService->sendTaskWarning($task, $remainingMinutes);
        } catch (Throwable $e) {
            Log::warning('Gagal memicu notifikasi eksternal task warning.', [
                'task_id' => $task->id,
                'error' => $e->getMessage(),
            ]);
        }

        $userId = $task->manpower?->user_id;

        if ($userId === null) {
            return;
        }

        $locationInfo = $task->location ? " di {$task->location->name}" : '';

        AppNotification::query()->create([
            'user_id' => $userId,
            'title' => 'Peringatan Batas Waktu Tugas',
            'message' => "Tugas \"{$task->title}\"{$locationInfo} tersisa {$remainingMinutes} menit lagi sebelum overdue.",
            'type' => 'task_warning',
            'url' => route('my-tasks.index', [], false),
        ]);
    }

    public function notifyTaskOverdue(Task $task, int $overdueMinutes): void
    {
        $task->loadMissing(['manpower', 'location']);

        try {
            $this->externalNotificationService->sendTaskOverdue($task, $overdueMinutes);
        } catch (Throwable $e) {
            Log::warning('Gagal memicu notifikasi eksternal task overdue.', [
                'task_id' => $task->id,
                'error' => $e->getMessage(),
            ]);
        }

        $locationInfo = $task->location ? " di {$task->location->name}" : '';
        $manpowerName = $task->manpower?->name ?? 'Manpower';
        $staffUserId = $task->manpower?->user_id;

        if ($staffUserId !== null) {
            AppNotification::query()->create([
                'user_id' => $staffUserId,
                'title' => 'Tugas Melewati Batas Waktu (Overdue)',
                'message' => "Tugas \"{$task->title}\"{$locationInfo} telah melewati target selesai selama {$overdueMinutes} menit.",
                'type' => 'task_overdue',
                'url' => route('my-tasks.index', [], false),
            ]);
        }

        $supervisorIds = User::query()
            ->with('rbacRole.permissions')
            ->get()
            ->filter(fn (User $user): bool => $user->hasPermission('approvals.view') || $user->hasPermission('dashboard.view'))
            ->pluck('id')
            ->unique()
            ->values();

        if ($supervisorIds->isEmpty()) {
            return;
        }

        $url = route('dashboard', [], false);
        $now = now();

        $rows = $supervisorIds->map(fn (int $userId): array => [
            'user_id' => $userId,
            'title' => 'Tugas Overdue',
            'message' => "{$manpowerName} belum menyelesaikan tugas \"{$task->title}\"{$locationInfo} (terlambat {$overdueMinutes} menit).",
            'type' => 'task_overdue',
            'url' => $url,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        AppNotification::query()->insert($rows);
    }
}
