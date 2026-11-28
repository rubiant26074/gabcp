<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Task\CheckOverdueTasksAction;
use App\Actions\Task\StartTaskAction;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Jobs\SendExternalNotificationJob;
use App\Models\AppNotification;
use App\Models\Manpower;
use App\Models\NotificationSetting;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OverdueAlertSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manpowerUser;

    private Manpower $manpower;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $this->manpower = Manpower::factory()->create([
            'user_id' => $this->manpowerUser->id,
            'is_active' => true,
        ]);
    }

    public function test_warning_notification_sent_when_task_within_15_minutes_of_target(): void
    {
        $now = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($now);

        // Task in progress, target_finish_at = 10:10 → 10 menit tersisa (≤15)
        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(20),
            'target_finish_at' => $now->copy()->addMinutes(10),
            'estimated_minutes' => 30,
            'warning_notified_at' => null,
            'overdue_notified_at' => null,
        ]);

        $action = app(CheckOverdueTasksAction::class);
        $result = $action->execute($now);

        $this->assertSame(1, $result['warning_sent']);
        $this->assertSame(0, $result['overdue_sent']);

        // Notifikasi task_warning tercipta untuk staff
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->manpowerUser->id,
            'type' => 'task_warning',
        ]);

        // warning_notified_at terisi
        $task->refresh();
        $this->assertNotNull($task->warning_notified_at);

        // Run kedua kali: tidak duplikat
        $result2 = $action->execute($now);
        $this->assertSame(0, $result2['warning_sent']);
        $this->assertSame(0, $result2['overdue_sent']);

        $warningCount = AppNotification::query()
            ->where('user_id', $this->manpowerUser->id)
            ->where('type', 'task_warning')
            ->count();
        $this->assertSame(1, $warningCount);

        Carbon::setTestNow();
    }

    public function test_overdue_notification_sent_when_task_past_target_finish(): void
    {
        $now = Carbon::parse('2026-12-01 11:00:00');
        Carbon::setTestNow($now);

        // Task in progress, target_finish_at = 10:30 → sudah 30 menit lewat
        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(60),
            'target_finish_at' => $now->copy()->subMinutes(30),
            'estimated_minutes' => 30,
            'warning_notified_at' => null,
            'overdue_notified_at' => null,
        ]);

        $action = app(CheckOverdueTasksAction::class);
        $result = $action->execute($now);

        $this->assertSame(0, $result['warning_sent']);
        $this->assertSame(1, $result['overdue_sent']);

        // Notifikasi task_overdue tercipta untuk staff
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->manpowerUser->id,
            'type' => 'task_overdue',
        ]);

        // Notifikasi task_overdue juga terkirim ke admin/supervisor (yang punya permission approvals.view atau dashboard.view)
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->admin->id,
            'type' => 'task_overdue',
        ]);

        // overdue_notified_at terisi
        $task->refresh();
        $this->assertNotNull($task->overdue_notified_at);

        // Run kedua kali: tidak duplikat
        $result2 = $action->execute($now);
        $this->assertSame(0, $result2['overdue_sent']);

        $overdueStaffCount = AppNotification::query()
            ->where('user_id', $this->manpowerUser->id)
            ->where('type', 'task_overdue')
            ->count();
        $this->assertSame(1, $overdueStaffCount);

        Carbon::setTestNow();
    }

    public function test_non_in_progress_tasks_are_ignored(): void
    {
        $now = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($now);

        $pastTarget = $now->copy()->subMinutes(30);

        // Pending task
        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::Pending,
            'target_finish_at' => $pastTarget,
        ]);

        // WaitingApproval task
        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::WaitingApproval,
            'started_at' => $now->copy()->subMinutes(60),
            'target_finish_at' => $pastTarget,
        ]);

        // Completed task
        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::Completed,
            'started_at' => $now->copy()->subMinutes(60),
            'target_finish_at' => $pastTarget,
            'completed_at' => $now->copy()->subMinutes(5),
        ]);

        $action = app(CheckOverdueTasksAction::class);
        $result = $action->execute($now);

        $this->assertSame(0, $result['warning_sent']);
        $this->assertSame(0, $result['overdue_sent']);
        $this->assertSame(0, AppNotification::query()->count());

        Carbon::setTestNow();
    }

    public function test_external_notification_not_dispatched_when_overdue_toggle_off(): void
    {
        Queue::fake();

        $now = Carbon::parse('2026-12-01 11:00:00');
        Carbon::setTestNow($now);

        // Matikan notify_on_task_overdue
        NotificationSetting::query()->delete();
        NotificationSetting::query()->create([
            'telegram_enabled' => true,
            'telegram_bot_token' => 'fake-bot-token',
            'telegram_chat_id' => '12345',
            'whatsapp_enabled' => false,
            'notify_on_task_assigned' => true,
            'notify_on_waiting_approval' => true,
            'notify_on_approval_decision' => true,
            'notify_on_task_overdue' => false,
        ]);

        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(60),
            'target_finish_at' => $now->copy()->subMinutes(30),
            'estimated_minutes' => 30,
            'warning_notified_at' => null,
            'overdue_notified_at' => null,
        ]);

        $action = app(CheckOverdueTasksAction::class);
        $result = $action->execute($now);

        // AppNotification tetap terkirim (in-app selalu)
        $this->assertSame(1, $result['overdue_sent']);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->manpowerUser->id,
            'type' => 'task_overdue',
        ]);

        // Tapi SendExternalNotificationJob TIDAK ter-dispatch
        Queue::assertNotPushed(SendExternalNotificationJob::class);

        Carbon::setTestNow();
    }

    public function test_external_notification_dispatched_when_overdue_toggle_on(): void
    {
        Queue::fake();

        $now = Carbon::parse('2026-12-01 11:00:00');
        Carbon::setTestNow($now);

        // Aktifkan notify_on_task_overdue + telegram
        NotificationSetting::query()->delete();
        NotificationSetting::query()->create([
            'telegram_enabled' => true,
            'telegram_bot_token' => 'fake-bot-token',
            'telegram_chat_id' => '12345',
            'whatsapp_enabled' => false,
            'notify_on_task_assigned' => true,
            'notify_on_waiting_approval' => true,
            'notify_on_approval_decision' => true,
            'notify_on_task_overdue' => true,
        ]);

        $this->manpower->update(['telegram_chat_id' => '67890']);

        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(60),
            'target_finish_at' => $now->copy()->subMinutes(30),
            'estimated_minutes' => 30,
            'warning_notified_at' => null,
            'overdue_notified_at' => null,
        ]);

        $action = app(CheckOverdueTasksAction::class);
        $action->execute($now);

        // SendExternalNotificationJob ter-dispatch (telegram)
        Queue::assertPushed(SendExternalNotificationJob::class);

        Carbon::setTestNow();
    }

    public function test_notification_settings_page_can_toggle_overdue_setting(): void
    {
        NotificationSetting::query()->delete();
        NotificationSetting::query()->create([
            'telegram_enabled' => false,
            'whatsapp_enabled' => false,
            'notify_on_task_assigned' => true,
            'notify_on_waiting_approval' => true,
            'notify_on_approval_decision' => true,
            'notify_on_task_overdue' => true,
        ]);

        // Admin bisa mengakses halaman settings
        $this->actingAs($this->admin)
            ->get(route('settings.notifications.edit'))
            ->assertOk()
            ->assertSee('notify_on_task_overdue', false);

        // Matikan notify_on_task_overdue
        $this->actingAs($this->admin)
            ->put(route('settings.notifications.update'), [
                'notify_on_task_assigned' => true,
                'notify_on_waiting_approval' => true,
                'notify_on_approval_decision' => true,
                'notify_on_task_overdue' => false,
            ])
            ->assertRedirect();

        $setting = NotificationSetting::current();
        $this->assertFalse($setting->notify_on_task_overdue);

        // Hidupkan lagi
        $this->actingAs($this->admin)
            ->put(route('settings.notifications.update'), [
                'notify_on_task_assigned' => true,
                'notify_on_waiting_approval' => true,
                'notify_on_approval_decision' => true,
                'notify_on_task_overdue' => true,
            ])
            ->assertRedirect();

        $setting->refresh();
        $this->assertTrue($setting->notify_on_task_overdue);
    }

    public function test_start_task_action_resets_warning_and_overdue_notified_at(): void
    {
        $now = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($now);

        // Buat task pending
        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 30,
            'warning_notified_at' => $now->copy()->subMinutes(5),
            'overdue_notified_at' => $now->copy()->subMinutes(2),
        ]);

        $this->assertNotNull($task->warning_notified_at);
        $this->assertNotNull($task->overdue_notified_at);

        $action = app(StartTaskAction::class);
        $startedTask = $action->execute($task);

        $this->assertSame(TaskStatus::InProgress, $startedTask->status);
        $this->assertNull($startedTask->warning_notified_at);
        $this->assertNull($startedTask->overdue_notified_at);
        $this->assertNotNull($startedTask->target_finish_at);

        Carbon::setTestNow();
    }

    public function test_artisan_command_runs_check_overdue_action(): void
    {
        $now = Carbon::parse('2026-12-01 11:00:00');
        Carbon::setTestNow($now);

        // Buat task overdue
        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(60),
            'target_finish_at' => $now->copy()->subMinutes(10),
            'estimated_minutes' => 50,
            'warning_notified_at' => null,
            'overdue_notified_at' => null,
        ]);

        $this->artisan('tasks:check-overdue')
            ->assertSuccessful()
            ->expectsOutputToContain('Overdue terkirim: 1');

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->manpowerUser->id,
            'type' => 'task_overdue',
        ]);

        Carbon::setTestNow();
    }

    public function test_task_far_from_target_does_not_trigger_warning(): void
    {
        $now = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($now);

        // Task in progress, target_finish_at = 10:30 → 30 menit tersisa (> 15, bukan warning)
        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::InProgress,
            'started_at' => $now->copy()->subMinutes(10),
            'target_finish_at' => $now->copy()->addMinutes(30),
            'estimated_minutes' => 40,
            'warning_notified_at' => null,
            'overdue_notified_at' => null,
        ]);

        $action = app(CheckOverdueTasksAction::class);
        $result = $action->execute($now);

        $this->assertSame(0, $result['warning_sent']);
        $this->assertSame(0, $result['overdue_sent']);
        $this->assertSame(0, AppNotification::query()->count());

        Carbon::setTestNow();
    }
}
