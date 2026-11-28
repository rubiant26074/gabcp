<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\FixedSchedule;
use App\Models\Manpower;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Audit',
            'role' => UserRole::Admin,
        ]);

        $this->supervisor = User::factory()->create([
            'name' => 'Supervisor Audit',
            'role' => UserRole::Supervisor,
        ]);

        $this->manpowerUser = User::factory()->create([
            'name' => 'Manpower Audit',
            'role' => UserRole::Manpower,
        ]);
    }

    public function test_guest_is_redirected_to_login_for_activity_logs(): void
    {
        $this->get(route('activity-logs.index'))
            ->assertRedirect(route('login'));
    }

    public function test_supervisor_without_permission_and_manpower_are_forbidden_while_custom_role_with_permission_can_access(): void
    {
        $this->actingAs($this->supervisor)
            ->get(route('activity-logs.index'))
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->get(route('activity-logs.index'))
            ->assertForbidden();

        $activityLogPermission = Permission::query()
            ->where('slug', 'activity_logs.view')
            ->firstOrFail();

        $customRole = Role::query()->create([
            'name' => 'Auditor Khusus',
            'slug' => 'auditor-khusus',
            'badge_color' => 'teal',
            'description' => 'Role kustom untuk melihat log aktivitas.',
            'is_system' => false,
        ]);
        $customRole->permissions()->sync([$activityLogPermission->id]);

        $auditorUser = User::factory()->create([
            'name' => 'Auditor Lapangan',
            'role' => UserRole::Supervisor,
            'role_id' => $customRole->id,
        ]);

        $this->actingAs($auditorUser)
            ->get(route('activity-logs.index'))
            ->assertOk();
    }

    public function test_admin_can_access_activity_logs_and_filter_by_search_action_user_id_and_date(): void
    {
        ActivityLog::query()->create([
            'user_id' => $this->admin->id,
            'user_name' => $this->admin->name,
            'action' => 'task.created',
            'subject_type' => 'Task',
            'subject_id' => 101,
            'description' => 'Membuat tugas perbaikan chiller gedung A.',
            'created_at' => '2026-05-10 09:00:00',
        ]);

        ActivityLog::query()->create([
            'user_id' => $this->supervisor->id,
            'user_name' => $this->supervisor->name,
            'action' => 'task.approved',
            'subject_type' => 'Task',
            'subject_id' => 102,
            'description' => 'Menyetujui inspeksi panel listrik utama.',
            'created_at' => '2026-05-11 14:30:00',
        ]);

        // Tanpa filter -> kedua log tampil
        $this->actingAs($this->admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('Membuat tugas perbaikan chiller gedung A.')
            ->assertSee('Menyetujui inspeksi panel listrik utama.');

        // Filter search
        $this->actingAs($this->admin)
            ->get(route('activity-logs.index', ['search' => 'chiller']))
            ->assertOk()
            ->assertSee('Membuat tugas perbaikan chiller gedung A.')
            ->assertDontSee('Menyetujui inspeksi panel listrik utama.');

        // Filter action
        $this->actingAs($this->admin)
            ->get(route('activity-logs.index', ['action' => 'task.approved']))
            ->assertOk()
            ->assertSee('Menyetujui inspeksi panel listrik utama.')
            ->assertDontSee('Membuat tugas perbaikan chiller gedung A.');

        // Filter user_id
        $this->actingAs($this->admin)
            ->get(route('activity-logs.index', ['user_id' => $this->supervisor->id]))
            ->assertOk()
            ->assertSee('Menyetujui inspeksi panel listrik utama.')
            ->assertDontSee('Membuat tugas perbaikan chiller gedung A.');

        // Filter date
        $this->actingAs($this->admin)
            ->get(route('activity-logs.index', ['date' => '2026-05-10']))
            ->assertOk()
            ->assertSee('Membuat tugas perbaikan chiller gedung A.')
            ->assertDontSee('Menyetujui inspeksi panel listrik utama.');
    }

    public function test_task_lifecycle_actions_automatically_record_activity_logs(): void
    {
        Storage::fake('local');

        $manpower = Manpower::factory()->create([
            'user_id' => $this->manpowerUser->id,
            'is_active' => true,
        ]);

        // 1. CreateAdhocTaskAction -> task.created
        $createResponse = $this->actingAs($this->admin)->postJson(route('ajax.tasks.adhoc'), [
            'manpower_id' => $manpower->id,
            'title' => 'Pengecekan Pompa Air',
            'estimated_minutes' => 30,
            'auto_start' => false,
        ]);
        $createResponse->assertCreated();
        $taskId = $createResponse->json('task.id');
        $task = Task::query()->findOrFail($taskId);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'task.created',
            'subject_type' => 'Task',
            'subject_id' => $task->id,
        ]);

        // 2. StartTaskAction -> task.started
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task))
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->manpowerUser->id,
            'action' => 'task.started',
            'subject_type' => 'Task',
            'subject_id' => $task->id,
        ]);

        // Upload before & after evidence agar bisa submit
        $this->actingAs($this->manpowerUser)->postJson(route('ajax.my-tasks.evidences.store', $task), [
            'type' => EvidenceType::Before->value,
            'photos' => [UploadedFile::fake()->image('before.jpg')],
            'descriptions' => ['Sebelum dicek'],
        ])->assertCreated();

        $this->actingAs($this->manpowerUser)->postJson(route('ajax.my-tasks.evidences.store', $task), [
            'type' => EvidenceType::After->value,
            'photos' => [UploadedFile::fake()->image('after.jpg')],
            'descriptions' => ['Sesudah dicek'],
        ])->assertCreated();

        // 3. SubmitTaskForApprovalAction -> task.submitted
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Siap diperiksa.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->manpowerUser->id,
            'action' => 'task.submitted',
            'subject_type' => 'Task',
            'subject_id' => $task->id,
        ]);

        // 4. RejectTaskAction -> task.rejected
        $this->actingAs($this->supervisor)
            ->postJson(route('ajax.approvals.reject', $task), [
                'rejection_reason' => 'Foto tekanan pompa belum terlihat.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->supervisor->id,
            'action' => 'task.rejected',
            'subject_type' => 'Task',
            'subject_id' => $task->id,
        ]);

        // Start ulang dan submit ulang untuk pengujian approve
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task))
            ->assertOk();

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Sudah diperjelas.',
            ])
            ->assertOk();

        // 5. ApproveTaskAction -> task.approved
        $this->actingAs($this->supervisor)
            ->postJson(route('ajax.approvals.approve', $task))
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->supervisor->id,
            'action' => 'task.approved',
            'subject_type' => 'Task',
            'subject_id' => $task->id,
        ]);

        // 6. CancelTaskAction -> task.cancelled
        $pendingTaskResponse = $this->actingAs($this->admin)->postJson(route('ajax.tasks.adhoc'), [
            'manpower_id' => $manpower->id,
            'title' => 'Tugas Batal',
            'estimated_minutes' => 15,
            'auto_start' => false,
        ]);
        $pendingTaskResponse->assertCreated();
        $cancelTaskId = $pendingTaskResponse->json('task.id');

        $this->actingAs($this->admin)
            ->postJson(route('ajax.tasks.cancel', $cancelTaskId), [
                'reason' => 'Jadwal dipindahkan ke minggu depan.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'task.cancelled',
            'subject_type' => 'Task',
            'subject_id' => $cancelTaskId,
        ]);
    }

    public function test_role_and_user_management_actions_automatically_record_activity_logs(): void
    {
        $dashboardPermission = Permission::query()
            ->where('slug', 'dashboard.view')
            ->firstOrFail();

        // RoleController: role.created, role.updated, role.deleted
        $this->actingAs($this->admin)->post(route('roles.store'), [
            'name' => 'Koordinator Shift',
            'slug' => 'koordinator-shift',
            'badge_color' => 'blue',
            'description' => 'Memantau operasional harian.',
            'permissions' => [$dashboardPermission->id],
        ])->assertRedirect(route('roles.index'));

        $createdRole = Role::query()->where('slug', 'koordinator-shift')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'role.created',
            'subject_type' => 'Role',
            'subject_id' => $createdRole->id,
        ]);

        $this->actingAs($this->admin)->put(route('roles.update', $createdRole), [
            'name' => 'Koordinator Shift Malam',
            'slug' => 'koordinator-shift',
            'badge_color' => 'indigo',
            'description' => 'Diperbarui untuk shift malam.',
            'permissions' => [$dashboardPermission->id],
        ])->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'role.updated',
            'subject_type' => 'Role',
            'subject_id' => $createdRole->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('roles.destroy', $createdRole))
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'role.deleted',
            'subject_type' => null,
            'subject_id' => null,
        ]);

        // UserController: user.created, user.updated, user.deleted
        $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'pengguna.baru@example.com',
            'role' => UserRole::Supervisor->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('users.index'));

        $createdUser = User::query()->where('email', 'pengguna.baru@example.com')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'user.created',
            'subject_type' => 'User',
            'subject_id' => $createdUser->id,
        ]);

        $this->actingAs($this->admin)->put(route('users.update', $createdUser), [
            'name' => 'Pengguna Baru Diubah',
            'email' => 'pengguna.baru@example.com',
            'role' => UserRole::Supervisor->value,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'user.updated',
            'subject_type' => 'User',
            'subject_id' => $createdUser->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('users.destroy', $createdUser))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'user.deleted',
            'subject_type' => null,
            'subject_id' => null,
        ]);
    }

    public function test_system_reset_records_system_reset_activity_log_after_operational_data_is_cleared(): void
    {
        $manpower = Manpower::factory()->create();
        $schedule = FixedSchedule::factory()->create(['manpower_id' => $manpower->id]);
        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'fixed_schedule_id' => $schedule->id,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->post(route('system.reset-database'), [
            'confirmation' => 'RESET',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertSame(0, Task::query()->count());
        $this->assertSame(0, FixedSchedule::withTrashed()->count());
        $this->assertSame(0, Manpower::withTrashed()->count());

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'system.reset',
            'subject_type' => null,
            'subject_id' => null,
        ]);

        $resetLog = ActivityLog::query()->where('action', 'system.reset')->latest('id')->first();
        $this->assertNotNull($resetLog);
        $this->assertSame([
            'evidences_deleted' => 0,
            'tasks_deleted' => 1,
            'fixed_schedules_deleted' => 1,
            'assets_deleted' => 0,
            'manpowers_deleted' => 1,
        ], $resetLog->properties);
    }
}
