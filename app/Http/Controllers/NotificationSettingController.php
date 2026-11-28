<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdateNotificationSettingRequest;
use App\Models\NotificationSetting;
use App\Services\ExternalNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('settings.manage') ?? false, 403);

        $setting = NotificationSetting::current();
        $hasTelegramToken = filled($setting->telegram_bot_token);
        $hasWhatsappToken = filled($setting->whatsapp_api_token);

        $setting->setAttribute('telegram_bot_token', null);
        $setting->setAttribute('whatsapp_api_token', null);

        return view('settings.notifications', [
            'setting' => $setting,
            'hasTelegramToken' => $hasTelegramToken,
            'hasWhatsappToken' => $hasWhatsappToken,
        ]);
    }

    public function update(UpdateNotificationSettingRequest $request): RedirectResponse
    {
        $setting = NotificationSetting::current();
        $validated = $request->validated();

        $data = [
            'telegram_enabled' => $request->boolean('telegram_enabled'),
            'telegram_chat_id' => $validated['telegram_chat_id'] ?? null,
            'whatsapp_enabled' => $request->boolean('whatsapp_enabled'),
            'whatsapp_webhook_url' => $validated['whatsapp_webhook_url'] ?? null,
            'whatsapp_default_target' => $validated['whatsapp_default_target'] ?? null,
            'notify_on_task_assigned' => $request->boolean('notify_on_task_assigned'),
            'notify_on_waiting_approval' => $request->boolean('notify_on_waiting_approval'),
            'notify_on_approval_decision' => $request->boolean('notify_on_approval_decision'),
            'notify_on_task_overdue' => $request->boolean('notify_on_task_overdue'),
        ];

        if ($request->boolean('clear_telegram_token')) {
            $data['telegram_bot_token'] = null;
        } elseif (filled($validated['telegram_bot_token'] ?? null)) {
            $data['telegram_bot_token'] = $validated['telegram_bot_token'];
        }

        if ($request->boolean('clear_whatsapp_token')) {
            $data['whatsapp_api_token'] = null;
        } elseif (filled($validated['whatsapp_api_token'] ?? null)) {
            $data['whatsapp_api_token'] = $validated['whatsapp_api_token'];
        }

        $setting->update($data);

        return redirect()
            ->back()
            ->with('success', 'Pengaturan notifikasi eksternal berhasil disimpan.');
    }

    public function test(Request $request, ExternalNotificationService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('settings.manage') ?? false, 403);

        $validated = $request->validate([
            'channel' => ['required', 'string', 'in:telegram,whatsapp'],
        ]);

        $channel = (string) $validated['channel'];
        $sent = $service->sendTest($channel);

        if ($sent) {
            return redirect()
                ->back()
                ->with('success', "Tes notifikasi {$channel} berhasil dikirim.");
        }

        return redirect()
            ->back()
            ->with('error', "Tes notifikasi {$channel} gagal dikirim. Pastikan channel aktif dan konfigurasi lengkap.");
    }
}
