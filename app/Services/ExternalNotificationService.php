<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendExternalNotificationJob;
use App\Models\NotificationSetting;
use App\Models\Task;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalNotificationService
{
    public function sendTaskAssigned(Task $task): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_task_assigned) {
            return;
        }

        $task->loadMissing('manpower');
        $manpower = $task->manpower;

        if ($manpower === null) {
            return;
        }

        $message = "Tugas Baru Diberikan: {$task->title}.";

        $this->dispatchToManpower($setting, $manpower->telegram_chat_id, $manpower->phone, $message);
    }

    public function sendWaitingApproval(Task $task): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_waiting_approval) {
            return;
        }

        $task->loadMissing('manpower');
        $manpowerName = $task->manpower?->name ?? 'Manpower';
        $message = "Menunggu Approval: {$manpowerName} mengajukan approval untuk tugas \"{$task->title}\".";

        if ($setting->telegram_enabled && filled($setting->telegram_bot_token) && filled($setting->telegram_chat_id)) {
            SendExternalNotificationJob::dispatch('telegram', (string) $setting->telegram_chat_id, $message);
        }

        if ($setting->whatsapp_enabled && filled($setting->whatsapp_webhook_url) && filled($setting->whatsapp_default_target)) {
            SendExternalNotificationJob::dispatch('whatsapp', (string) $setting->whatsapp_default_target, $message);
        }
    }

    public function sendApprovalDecision(Task $task, bool $approved): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_approval_decision) {
            return;
        }

        $task->loadMissing('manpower');
        $manpower = $task->manpower;

        if ($manpower === null) {
            return;
        }

        if ($approved) {
            $message = "Tugas Disetujui: \"{$task->title}\" telah disetujui dan ditandai selesai.";
        } else {
            $reason = $task->rejection_reason ? " Alasan: {$task->rejection_reason}" : '';
            $message = "Tugas Perlu Perbaikan: \"{$task->title}\" dikembalikan untuk perbaikan.{$reason}";
        }

        $this->dispatchToManpower($setting, $manpower->telegram_chat_id, $manpower->phone, $message);
    }

    public function sendTaskWarning(Task $task, int $remainingMinutes): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_task_overdue) {
            return;
        }

        $task->loadMissing(['manpower', 'location']);
        $manpower = $task->manpower;

        if ($manpower === null) {
            return;
        }

        $locationInfo = $task->location ? " (Lokasi: {$task->location->name})" : '';
        $message = "Peringatan Batas Waktu: Tugas \"{$task->title}\"{$locationInfo} tersisa {$remainingMinutes} menit lagi sebelum melewati target selesai.";

        $this->dispatchToManpower($setting, $manpower->telegram_chat_id, $manpower->phone, $message);
    }

    public function sendTaskOverdue(Task $task, int $overdueMinutes): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_task_overdue) {
            return;
        }

        $task->loadMissing(['manpower', 'location']);
        $manpower = $task->manpower;
        $manpowerName = $manpower?->name ?? 'Manpower';
        $locationInfo = $task->location ? " (Lokasi: {$task->location->name})" : '';

        $staffMessage = "Tugas Terlambat (Overdue): Tugas \"{$task->title}\"{$locationInfo} telah melewati target selesai selama {$overdueMinutes} menit. Harap segera selesaikan dan laporkan.";

        if ($manpower !== null) {
            $this->dispatchToManpower($setting, $manpower->telegram_chat_id, $manpower->phone, $staffMessage);
        }

        $supervisorMessage = "Alert Overdue: Tugas \"{$task->title}\"{$locationInfo} oleh {$manpowerName} telah melewati target selesai selama {$overdueMinutes} menit.";

        if ($setting->telegram_enabled && filled($setting->telegram_bot_token) && filled($setting->telegram_chat_id)) {
            SendExternalNotificationJob::dispatch('telegram', (string) $setting->telegram_chat_id, $supervisorMessage);
        }

        if ($setting->whatsapp_enabled && filled($setting->whatsapp_webhook_url) && filled($setting->whatsapp_default_target)) {
            SendExternalNotificationJob::dispatch('whatsapp', (string) $setting->whatsapp_default_target, $supervisorMessage);
        }
    }

    public function sendTest(string $channel): bool
    {
        $setting = NotificationSetting::current();

        $target = match ($channel) {
            'telegram' => ($setting->telegram_enabled && filled($setting->telegram_bot_token) && filled($setting->telegram_chat_id))
                ? (string) $setting->telegram_chat_id
                : null,
            'whatsapp' => ($setting->whatsapp_enabled && filled($setting->whatsapp_webhook_url) && filled($setting->whatsapp_default_target))
                ? (string) $setting->whatsapp_default_target
                : null,
            default => null,
        };

        if ($target === null) {
            return false;
        }

        try {
            SendExternalNotificationJob::dispatchSync(
                $channel,
                $target,
                'Tes notifikasi eksternal dari sistem Task Management berhasil dikirim.',
                true
            );

            return true;
        } catch (Throwable $e) {
            Log::warning('Tes notifikasi eksternal gagal.', [
                'channel' => $channel,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function dispatchToManpower(
        NotificationSetting $setting,
        ?string $telegramChatId,
        ?string $phone,
        string $message,
    ): void {
        if ($setting->telegram_enabled && filled($setting->telegram_bot_token) && filled($telegramChatId)) {
            SendExternalNotificationJob::dispatch('telegram', (string) $telegramChatId, $message);
        }

        if ($setting->whatsapp_enabled && filled($setting->whatsapp_webhook_url) && filled($phone)) {
            SendExternalNotificationJob::dispatch('whatsapp', (string) $phone, $message);
        }
    }
}
