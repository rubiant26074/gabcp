<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationAndGpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_adhoc_and_matrix_task_notifies_linked_manpower_user(): void
    {
        $admin = User::factory()->admin()->create();
        $location = Location::query()->create([
            'name' => 'Ruang Server',
            'is_active' => true,
        ]);

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $unlinkedManpower = Manpower::factory()->create([
            'user_id' => null,
            'is_active' => true,
        ]);

        // 1. Tugas ad-hoc untuk manpower yang memiliki user_id
        $this->actingAs($admin)
            ->postJson(route('ajax.tasks.adhoc'), [
                'manpower_id' => $manpower->id,
                'location_id' => $location->id,
                'title' => 'Perbaikan AC Ruang Server',
                'estimated_minutes' => 45,
                'scheduled_date' => '2026-11-26',
                'scheduled_start_time' => '09:00',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $manpowerUser->id,
            'type' => 'task_assigned',
            'title' => 'Tugas Baru Diberikan',
        ]);

        // 2. Tugas matriks untuk manpower yang memiliki user_id
        $this->actingAs($admin)
            ->postJson(route('ajax.fixed-schedules.matrix.tasks.store'), [
                'manpower_id' => $manpower->id,
                'location_id' => $location->id,
                'scheduled_date' => '2026-11-27',
                'title' => 'Inspeksi Panel Harian',
                'estimated_minutes' => 30,
                'scheduled_start_time' => '08:00',
            ])
            ->assertCreated();

        $this->assertSame(
            2,
            AppNotification::query()
                ->where('user_id', $manpowerUser->id)
                ->where('type', 'task_assigned')
                ->count()
        );

        // 3. Manpower tanpa user_id tidak menimbulkan error dan tidak menambah notifikasi
        $this->actingAs($admin)
            ->postJson(route('ajax.tasks.adhoc'), [
                'manpower_id' => $unlinkedManpower->id,
                'title' => 'Tugas Tanpa Akun',
                'estimated_minutes' => 20,
            ])
            ->assertCreated();

        $this->assertSame(2, AppNotification::query()->count());
    }

    public function test_submit_notifies_all_admins_and_supervisors_and_decisions_notify_manpower(): void
    {
        $adminA = User::factory()->admin()->create();
        $adminB = User::factory()->admin()->create();
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $otherManpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        Manpower::factory()->create([
            'user_id' => $otherManpowerUser->id,
            'is_active' => true,
        ]);

        // Task 1: Submit -> Approve
        $taskToApprove = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Pembersihan Chiller',
        ]);
        $this->createBeforeAfterEvidences($taskToApprove, $manpowerUser);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $taskToApprove), [
                'notes' => 'Selesai dikerjakan.',
            ])
            ->assertOk();

        foreach ([$adminA, $adminB, $supervisor] as $recipient) {
            $this->assertDatabaseHas('app_notifications', [
                'user_id' => $recipient->id,
                'type' => 'waiting_approval',
            ]);
        }

        $this->assertDatabaseMissing('app_notifications', [
            'user_id' => $otherManpowerUser->id,
            'type' => 'waiting_approval',
        ]);

        $this->actingAs($supervisor)
            ->postJson(route('ajax.approvals.approve', $taskToApprove))
            ->assertOk();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $manpowerUser->id,
            'type' => 'task_approved',
        ]);

        // Task 2: Submit -> Reject
        $taskToReject = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Pengecekan Genset',
        ]);
        $this->createBeforeAfterEvidences($taskToReject, $manpowerUser);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $taskToReject))
            ->assertOk();

        $this->actingAs($adminA)
            ->postJson(route('ajax.approvals.reject', $taskToReject), [
                'rejection_reason' => 'Foto after kurang jelas.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $manpowerUser->id,
            'type' => 'task_revision',
        ]);
    }

    public function test_notification_endpoints_limit_to_15_enforce_ownership_and_mark_read(): void
    {
        $user = User::factory()->create(['role' => UserRole::Manpower]);
        $otherUser = User::factory()->create(['role' => UserRole::Manpower]);

        for ($i = 1; $i <= 18; $i++) {
            AppNotification::query()->create([
                'user_id' => $user->id,
                'title' => "Notif {$i}",
                'message' => "Pesan ke-{$i}",
                'type' => 'task_assigned',
                'url' => '/my-tasks',
            ]);
        }

        $otherNotifications = [];
        for ($i = 1; $i <= 3; $i++) {
            $otherNotifications[] = AppNotification::query()->create([
                'user_id' => $otherUser->id,
                'title' => "Other {$i}",
                'message' => "Milik user lain {$i}",
                'type' => 'task_assigned',
                'url' => '/my-tasks',
            ]);
        }

        // GET /ajax/notifications mengembalikan unread_count dan maksimal 15 notifikasi milik user login saja
        $indexResponse = $this->actingAs($user)
            ->getJson(route('ajax.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 18)
            ->assertJsonCount(15, 'notifications');

        $returnedIds = collect($indexResponse->json('notifications'))->pluck('id')->all();
        foreach ($otherNotifications as $otherNotification) {
            $this->assertNotContains($otherNotification->id, $returnedIds);
        }

        $firstNotificationId = $returnedIds[0];

        // User lain tidak boleh menandai notifikasi user ini (403)
        $this->actingAs($otherUser)
            ->postJson(route('ajax.notifications.read', $firstNotificationId))
            ->assertForbidden();

        // User pemilik menandai satu notifikasi sebagai dibaca
        $this->actingAs($user)
            ->postJson(route('ajax.notifications.read', $firstNotificationId))
            ->assertOk()
            ->assertJsonPath('unread_count', 17);

        $this->assertNotNull(AppNotification::query()->findOrFail($firstNotificationId)->read_at);

        // Tandai semua notifikasi user login sebagai dibaca
        $this->actingAs($user)
            ->postJson(route('ajax.notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(0, AppNotification::query()->where('user_id', $user->id)->unread()->count());
        $this->assertSame(3, AppNotification::query()->where('user_id', $otherUser->id)->unread()->count());
    }

    public function test_gps_coordinates_are_optional_validated_saved_and_rendered_with_google_maps_links(): void
    {
        $admin = User::factory()->admin()->create();
        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        // 1. Start tanpa koordinat tetap berhasil
        $taskWithoutGps = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $taskWithoutGps))
            ->assertOk();

        $taskWithoutGps->refresh();
        $this->assertSame(TaskStatus::InProgress, $taskWithoutGps->status);
        $this->assertNull($taskWithoutGps->start_latitude);
        $this->assertNull($taskWithoutGps->start_longitude);

        // Selesaikan taskWithoutGps agar manpower bisa memulai task berikutnya (single active task rule)
        $taskWithoutGps->update([
            'status' => TaskStatus::Completed,
            'completed_at' => now(),
        ]);

        // 2. Validasi menolak koordinat di luar rentang (latitude > 90 atau longitude < -180)
        $taskWithGps = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $taskWithGps), [
                'latitude' => 91.5,
                'longitude' => 106.8,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $taskWithGps), [
                'latitude' => -6.2,
                'longitude' => -181.25,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['longitude']);

        // 3. Start dengan koordinat valid menyimpan start_latitude & start_longitude
        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $taskWithGps), [
                'latitude' => -6.2087634,
                'longitude' => 106.845599,
            ])
            ->assertOk();

        $taskWithGps->refresh();
        $this->assertEqualsWithDelta(-6.2087634, (float) $taskWithGps->start_latitude, 0.000001);
        $this->assertEqualsWithDelta(106.845599, (float) $taskWithGps->start_longitude, 0.000001);

        // Siapkan evidence before & after
        $this->createBeforeAfterEvidences($taskWithGps, $manpowerUser);

        // Validasi koordinat submit di luar rentang ditolak 422
        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $taskWithGps), [
                'latitude' => 95,
                'longitude' => -190,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        // 4. Submit dengan koordinat valid menyimpan submit_latitude & submit_longitude
        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $taskWithGps), [
                'notes' => 'Submit dengan GPS.',
                'latitude' => -6.21462,
                'longitude' => 106.84513,
            ])
            ->assertOk();

        $taskWithGps->refresh();
        $this->assertEqualsWithDelta(-6.21462, (float) $taskWithGps->submit_latitude, 0.000001);
        $this->assertEqualsWithDelta(106.84513, (float) $taskWithGps->submit_longitude, 0.000001);

        // 5. GET /approvals dan GET /tasks/{task} merender link Google Maps
        $this->actingAs($admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('maps.google.com/?q=', false);

        $this->actingAs($admin)
            ->get(route('tasks.show', $taskWithGps))
            ->assertOk()
            ->assertSee('maps.google.com/?q='.$taskWithGps->start_latitude.','.$taskWithGps->start_longitude, false)
            ->assertSee('maps.google.com/?q='.$taskWithGps->submit_latitude.','.$taskWithGps->submit_longitude, false);
    }

    public function test_reset_database_clears_app_notifications_to_zero(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);

        AppNotification::query()->create([
            'user_id' => $admin->id,
            'title' => 'Test Notif Admin',
            'message' => 'Pesan notifikasi admin',
            'type' => 'waiting_approval',
            'url' => '/approvals',
        ]);

        AppNotification::query()->create([
            'user_id' => $manpowerUser->id,
            'title' => 'Test Notif Manpower',
            'message' => 'Pesan notifikasi manpower',
            'type' => 'task_assigned',
            'url' => '/my-tasks',
        ]);

        $this->assertSame(2, AppNotification::query()->count());

        $this->actingAs($admin)
            ->post(route('system.reset-database'), [
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(0, AppNotification::query()->count());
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
