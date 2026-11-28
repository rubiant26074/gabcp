<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Jobs\SendExternalNotificationJob;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\NotificationSetting;
use App\Models\Task;
use App\Models\TaskEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ExternalNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_notification_settings_endpoints(): void
    {
        $this->get('/settings/notifications')
            ->assertRedirect('/login');

        $this->put('/settings/notifications', [])
            ->assertRedirect('/login');

        $this->post('/settings/notifications/test', ['channel' => 'telegram'])
            ->assertRedirect('/login');
    }

    public function test_supervisor_and_manpower_receive_403_on_notification_settings_endpoints(): void
    {
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $manpower = User::factory()->create(['role' => UserRole::Manpower]);

        foreach ([$supervisor, $manpower] as $user) {
            $this->actingAs($user)
                ->get('/settings/notifications')
                ->assertForbidden();

            $this->actingAs($user)
                ->put('/settings/notifications', [
                    'telegram_enabled' => '1',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->post('/settings/notifications/test', [
                    'channel' => 'telegram',
                ])
                ->assertForbidden();
        }
    }

    public function test_admin_can_view_notification_settings_without_exposing_raw_tokens(): void
    {
        $admin = User::factory()->admin()->create();

        NotificationSetting::query()->create([
            'telegram_enabled' => true,
            'telegram_bot_token' => 'secret-tg-token-999',
            'telegram_chat_id' => '-1001234567890',
            'whatsapp_enabled' => true,
            'whatsapp_webhook_url' => 'https://wa.example.test/webhook',
            'whatsapp_api_token' => 'secret-wa-token-888',
            'whatsapp_default_target' => '6281234567890',
            'notify_on_task_assigned' => true,
            'notify_on_waiting_approval' => true,
            'notify_on_approval_decision' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/settings/notifications');

        $response->assertOk()
            ->assertSee('Token tersimpan')
            ->assertDontSee('secret-tg-token-999')
            ->assertDontSee('secret-wa-token-888');
    }

    public function test_admin_can_save_encrypted_tokens_and_preserve_or_clear_them_on_subsequent_updates(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Simpan awal dengan token Telegram & WhatsApp
        $this->actingAs($admin)
            ->from('/settings/notifications')
            ->put('/settings/notifications', [
                'telegram_enabled' => '1',
                'telegram_bot_token' => '123456:telegram-secret',
                'telegram_chat_id' => '-100777888999',
                'whatsapp_enabled' => '1',
                'whatsapp_webhook_url' => 'https://wa.example.test/send',
                'whatsapp_api_token' => 'wa-secret-token',
                'whatsapp_default_target' => '628111222333',
                'notify_on_task_assigned' => '1',
                'notify_on_waiting_approval' => '1',
                'notify_on_approval_decision' => '0',
            ])
            ->assertRedirect('/settings/notifications')
            ->assertSessionHasNoErrors();

        $rawRow = DB::table('notification_settings')->first();
        $this->assertNotNull($rawRow);
        $this->assertNotSame('123456:telegram-secret', $rawRow->telegram_bot_token);
        $this->assertNotSame('wa-secret-token', $rawRow->whatsapp_api_token);

        $setting = NotificationSetting::current();
        $this->assertTrue($setting->telegram_enabled);
        $this->assertSame('123456:telegram-secret', $setting->telegram_bot_token);
        $this->assertSame('-100777888999', $setting->telegram_chat_id);
        $this->assertTrue($setting->whatsapp_enabled);
        $this->assertSame('https://wa.example.test/send', $setting->whatsapp_webhook_url);
        $this->assertSame('wa-secret-token', $setting->whatsapp_api_token);
        $this->assertSame('628111222333', $setting->whatsapp_default_target);
        $this->assertFalse($setting->notify_on_approval_decision);

        // 2. Update kedua dengan input token kosong -> token lama tetap dipertahankan
        $this->actingAs($admin)
            ->from('/settings/notifications')
            ->put('/settings/notifications', [
                'telegram_enabled' => '1',
                'telegram_bot_token' => '',
                'telegram_chat_id' => '-100111222333',
                'whatsapp_enabled' => '1',
                'whatsapp_webhook_url' => 'https://wa.example.test/send-v2',
                'whatsapp_api_token' => '',
                'whatsapp_default_target' => '628444555666',
                'notify_on_task_assigned' => '1',
                'notify_on_waiting_approval' => '1',
                'notify_on_approval_decision' => '1',
            ])
            ->assertRedirect('/settings/notifications')
            ->assertSessionHasNoErrors();

        $setting->refresh();
        $this->assertSame('123456:telegram-secret', $setting->telegram_bot_token);
        $this->assertSame('wa-secret-token', $setting->whatsapp_api_token);
        $this->assertSame('-100111222333', $setting->telegram_chat_id);
        $this->assertSame('https://wa.example.test/send-v2', $setting->whatsapp_webhook_url);

        // 3. Update ketiga dengan clear_telegram_token = 1 dan clear_whatsapp_token = 1 -> token terhapus (null)
        $this->actingAs($admin)
            ->from('/settings/notifications')
            ->put('/settings/notifications', [
                'telegram_enabled' => '0',
                'clear_telegram_token' => '1',
                'telegram_chat_id' => '-100111222333',
                'whatsapp_enabled' => '0',
                'whatsapp_webhook_url' => 'https://wa.example.test/send-v2',
                'clear_whatsapp_token' => '1',
                'whatsapp_default_target' => '628444555666',
            ])
            ->assertRedirect('/settings/notifications')
            ->assertSessionHasNoErrors();

        $setting->refresh();
        $this->assertNull($setting->telegram_bot_token);
        $this->assertNull($setting->whatsapp_api_token);
    }

    public function test_admin_can_send_test_notification_for_telegram_and_whatsapp_using_http_fake(): void
    {
        $admin = User::factory()->admin()->create();

        NotificationSetting::query()->create([
            'telegram_enabled' => true,
            'telegram_bot_token' => 'tg-bot-token',
            'telegram_chat_id' => '-100999',
            'whatsapp_enabled' => true,
            'whatsapp_webhook_url' => 'https://wa.example.test/send',
            'whatsapp_api_token' => 'wa-bearer-123',
            'whatsapp_default_target' => '628123456789',
            'notify_on_task_assigned' => true,
            'notify_on_waiting_approval' => true,
            'notify_on_approval_decision' => true,
        ]);

        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $this->actingAs($admin)
            ->from('/settings/notifications')
            ->post('/settings/notifications/test', ['channel' => 'telegram'])
            ->assertRedirect('/settings/notifications')
            ->assertSessionHas('success');

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.telegram.org/bottg-bot-token/sendMessage'
                && $request['chat_id'] === '-100999'
                && str_contains((string) $request['text'], 'Tes notifikasi eksternal');
        });

        $this->actingAs($admin)
            ->from('/settings/notifications')
            ->post('/settings/notifications/test', ['channel' => 'whatsapp'])
            ->assertRedirect('/settings/notifications')
            ->assertSessionHas('success');

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->method() === 'POST'
                && $request->url() === 'https://wa.example.test/send'
                && $request->hasHeader('Authorization', 'wa-bearer-123')
                && $request['target'] === '628123456789'
                && $request['phone'] === '628123456789'
                && str_contains((string) $request['message'], 'Tes notifikasi eksternal');
        });
    }

    public function test_adhoc_task_creation_dispatches_external_notification_jobs_to_manpower(): void
    {
        $admin = User::factory()->admin()->create();
        $location = Location::query()->create([
            'name' => 'Ruang Panel',
            'is_active' => true,
        ]);

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'phone' => '628111222333',
            'telegram_chat_id' => '987654321',
            'is_active' => true,
        ]);

        $this->seedActiveNotificationSettings();

        Queue::fake();

        $this->actingAs($admin)
            ->postJson(route('ajax.tasks.adhoc'), [
                'manpower_id' => $manpower->id,
                'location_id' => $location->id,
                'title' => 'Cek Panel Listrik',
                'estimated_minutes' => 30,
                'scheduled_date' => '2026-11-27',
                'scheduled_start_time' => '09:00',
            ])
            ->assertCreated();

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'telegram'
                && $job->target === '987654321'
                && str_contains($job->message, 'Cek Panel Listrik');
        });

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'whatsapp'
                && $job->target === '628111222333'
                && str_contains($job->message, 'Cek Panel Listrik');
        });
    }

    public function test_task_submit_dispatches_waiting_approval_notifications_to_default_supervisor_targets(): void
    {
        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'phone' => '628111222333',
            'telegram_chat_id' => '987654321',
            'is_active' => true,
        ]);

        $this->seedActiveNotificationSettings();

        $task = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Perbaikan Pompa Air',
        ]);
        $this->createBeforeAfterEvidences($task, $manpowerUser);

        Queue::fake();

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Sudah diperiksa.',
            ])
            ->assertOk();

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'telegram'
                && $job->target === '-100555666'
                && str_contains($job->message, 'Perbaikan Pompa Air');
        });

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'whatsapp'
                && $job->target === '628999000111'
                && str_contains($job->message, 'Perbaikan Pompa Air');
        });
    }

    public function test_task_approve_and_reject_dispatch_decision_notifications_to_manpower(): void
    {
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $admin = User::factory()->admin()->create();

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'phone' => '628111222333',
            'telegram_chat_id' => '987654321',
            'is_active' => true,
        ]);

        $this->seedActiveNotificationSettings();

        $taskToApprove = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Servis AC Lobby',
            'status' => TaskStatus::WaitingApproval,
        ]);

        $taskToReject = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Pembersihan Tangga Darurat',
            'status' => TaskStatus::WaitingApproval,
        ]);

        Queue::fake();

        $this->actingAs($supervisor)
            ->postJson(route('ajax.approvals.approve', $taskToApprove))
            ->assertOk();

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'telegram'
                && $job->target === '987654321'
                && str_contains($job->message, 'Tugas Disetujui')
                && str_contains($job->message, 'Servis AC Lobby');
        });

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'whatsapp'
                && $job->target === '628111222333'
                && str_contains($job->message, 'Tugas Disetujui')
                && str_contains($job->message, 'Servis AC Lobby');
        });

        $this->actingAs($admin)
            ->postJson(route('ajax.approvals.reject', $taskToReject), [
                'rejection_reason' => 'Foto after kurang jelas.',
            ])
            ->assertOk();

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'telegram'
                && $job->target === '987654321'
                && str_contains($job->message, 'Tugas Perlu Perbaikan')
                && str_contains($job->message, 'Foto after kurang jelas.');
        });

        Queue::assertPushed(SendExternalNotificationJob::class, function (SendExternalNotificationJob $job): bool {
            return $job->channel === 'whatsapp'
                && $job->target === '628111222333'
                && str_contains($job->message, 'Tugas Perlu Perbaikan')
                && str_contains($job->message, 'Foto after kurang jelas.');
        });
    }

    public function test_external_http_failure_does_not_fail_primary_task_transactions(): void
    {
        $admin = User::factory()->admin()->create();
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $location = Location::query()->create([
            'name' => 'Gudang Utama',
            'is_active' => true,
        ]);

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'phone' => '628111222333',
            'telegram_chat_id' => '987654321',
            'is_active' => true,
        ]);

        $this->seedActiveNotificationSettings();

        Http::fake([
            '*' => Http::response(['error' => 'Gateway error'], 500),
        ]);

        // 1. Create ad-hoc task tetap sukses meski HTTP eksternal 500
        $createResponse = $this->actingAs($admin)
            ->postJson(route('ajax.tasks.adhoc'), [
                'manpower_id' => $manpower->id,
                'location_id' => $location->id,
                'title' => 'Inspeksi Gudang',
                'estimated_minutes' => 45,
                'scheduled_date' => '2026-11-27',
                'scheduled_start_time' => '10:00',
            ]);

        $createResponse->assertCreated();
        $taskId = (int) $createResponse->json('task.id');
        $task = Task::query()->findOrFail($taskId);

        // 2. Submit task tetap sukses meski HTTP eksternal 500
        $task->update([
            'status' => TaskStatus::InProgress,
            'started_at' => now(),
        ]);
        $this->createBeforeAfterEvidences($task, $manpowerUser);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Selesai inspeksi.',
            ])
            ->assertOk();

        $task->refresh();
        $this->assertSame(TaskStatus::WaitingApproval, $task->status);

        // 3. Approve task tetap sukses meski HTTP eksternal 500
        $this->actingAs($supervisor)
            ->postJson(route('ajax.approvals.approve', $task))
            ->assertOk();

        $task->refresh();
        $this->assertSame(TaskStatus::Completed, $task->status);

        // Pastikan total 6 HTTP request eksternal (2 per event x 3 event) benar-benar dicoba dan tidak melempar exception
        Http::assertSentCount(6);
    }

    private function seedActiveNotificationSettings(): NotificationSetting
    {
        return NotificationSetting::query()->create([
            'telegram_enabled' => true,
            'telegram_bot_token' => 'tg-bot-token',
            'telegram_chat_id' => '-100555666',
            'whatsapp_enabled' => true,
            'whatsapp_webhook_url' => 'https://wa.example.test/send',
            'whatsapp_api_token' => 'wa-secret-key',
            'whatsapp_default_target' => '628999000111',
            'notify_on_task_assigned' => true,
            'notify_on_waiting_approval' => true,
            'notify_on_approval_decision' => true,
        ]);
    }

    private function createBeforeAfterEvidences(Task $task, User $uploader): void
    {
        TaskEvidence::query()->create([
            'task_id' => $task->id,
            'uploaded_by' => $uploader->id,
            'type' => EvidenceType::Before,
            'file_path' => 'task-evidences/'.$task->id.'/before.jpg',
            'description' => 'Foto before',
        ]);

        TaskEvidence::query()->create([
            'task_id' => $task->id,
            'uploaded_by' => $uploader->id,
            'type' => EvidenceType::After,
            'file_path' => 'task-evidences/'.$task->id.'/after.jpg',
            'description' => 'Foto after',
        ]);
    }
}
