<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'telegram_enabled',
        'telegram_bot_token',
        'telegram_chat_id',
        'whatsapp_enabled',
        'whatsapp_webhook_url',
        'whatsapp_api_token',
        'whatsapp_default_target',
        'notify_on_task_assigned',
        'notify_on_waiting_approval',
        'notify_on_approval_decision',
        'notify_on_task_overdue',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'telegram_enabled' => 'boolean',
            'telegram_bot_token' => 'encrypted',
            'whatsapp_enabled' => 'boolean',
            'whatsapp_api_token' => 'encrypted',
            'notify_on_task_assigned' => 'boolean',
            'notify_on_waiting_approval' => 'boolean',
            'notify_on_approval_decision' => 'boolean',
            'notify_on_task_overdue' => 'boolean',
        ];
    }

    public static function current(): self
    {
        $setting = self::query()->first();

        if ($setting instanceof self) {
            return $setting;
        }

        return self::query()->create([
            'telegram_enabled' => false,
            'whatsapp_enabled' => false,
            'notify_on_task_assigned' => true,
            'notify_on_waiting_approval' => true,
            'notify_on_approval_decision' => true,
            'notify_on_task_overdue' => true,
        ]);
    }
}
