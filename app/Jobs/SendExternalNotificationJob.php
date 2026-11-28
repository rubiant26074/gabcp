<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\NotificationSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SendExternalNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $channel,
        public string $target,
        public string $message,
        public bool $throwOnFailure = false,
    ) {}

    public function handle(): void
    {
        $setting = NotificationSetting::current();

        try {
            if ($this->channel === 'telegram') {
                if (! $setting->telegram_enabled || ! filled($setting->telegram_bot_token) || trim($this->target) === '') {
                    if ($this->throwOnFailure) {
                        throw new RuntimeException('Konfigurasi Telegram belum aktif atau tidak lengkap.');
                    }

                    return;
                }

                $response = Http::timeout(5)->post(
                    "https://api.telegram.org/bot{$setting->telegram_bot_token}/sendMessage",
                    [
                        'chat_id' => $this->target,
                        'text' => $this->message,
                    ]
                );

                if ($response->failed()) {
                    throw new RuntimeException("Telegram API mengembalikan status {$response->status()}.");
                }

                return;
            }

            if ($this->channel === 'whatsapp') {
                if (! $setting->whatsapp_enabled || ! filled($setting->whatsapp_webhook_url) || trim($this->target) === '') {
                    if ($this->throwOnFailure) {
                        throw new RuntimeException('Konfigurasi WhatsApp belum aktif atau tidak lengkap.');
                    }

                    return;
                }

                $request = Http::timeout(5);

                if (filled($setting->whatsapp_api_token)) {
                    $request = $request->withHeaders([
                        'Authorization' => (string) $setting->whatsapp_api_token,
                    ]);
                }

                $response = $request->post((string) $setting->whatsapp_webhook_url, [
                    'target' => $this->target,
                    'phone' => $this->target,
                    'message' => $this->message,
                ]);

                if ($response->failed()) {
                    throw new RuntimeException("WhatsApp webhook mengembalikan status {$response->status()}.");
                }

                return;
            }

            if ($this->throwOnFailure) {
                throw new RuntimeException("Channel notifikasi tidak dikenal: {$this->channel}.");
            }
        } catch (Throwable $e) {
            $safeMessage = $this->sanitizeErrorMessage($e->getMessage(), $setting);

            Log::warning('Gagal mengirim notifikasi eksternal.', [
                'channel' => $this->channel,
                'target' => $this->target,
                'error' => $safeMessage,
            ]);

            if ($this->throwOnFailure) {
                throw new RuntimeException($safeMessage, 0, $e);
            }
        }
    }

    private function sanitizeErrorMessage(string $message, NotificationSetting $setting): string
    {
        $tokens = array_filter([
            $setting->telegram_bot_token ? (string) $setting->telegram_bot_token : null,
            $setting->whatsapp_api_token ? (string) $setting->whatsapp_api_token : null,
        ], static fn (?string $token): bool => $token !== null && $token !== '');

        if ($tokens === []) {
            return $message;
        }

        return str_replace($tokens, '[REDACTED]', $message);
    }
}
