<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('settings.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'telegram_enabled' => ['sometimes', 'boolean'],
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
            'clear_telegram_token' => ['sometimes', 'boolean'],
            'whatsapp_enabled' => ['sometimes', 'boolean'],
            'whatsapp_webhook_url' => ['nullable', 'url', 'max:500'],
            'whatsapp_api_token' => ['nullable', 'string', 'max:255'],
            'whatsapp_default_target' => ['nullable', 'string', 'max:100'],
            'clear_whatsapp_token' => ['sometimes', 'boolean'],
            'notify_on_task_assigned' => ['sometimes', 'boolean'],
            'notify_on_waiting_approval' => ['sometimes', 'boolean'],
            'notify_on_approval_decision' => ['sometimes', 'boolean'],
            'notify_on_task_overdue' => ['sometimes', 'boolean'],
        ];
    }
}
