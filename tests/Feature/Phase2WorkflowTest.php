<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2WorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_manpower_login_redirects_to_my_tasks_and_cannot_access_admin_routes(): void
    {
        $manpowerUser = User::factory()->create([
            'email' => 'teknisi@ga.test',
            'password' => 'secret123',
            'role' => UserRole::Manpower,
        ]);

        Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $loginResponse = $this->post(route('login.store'), [
            'email' => 'teknisi@ga.test',
            'password' => 'secret123',
        ]);

        $loginResponse->assertRedirect(route('my-tasks.index'));
        $this->assertAuthenticatedAs($manpowerUser);

        $this->actingAs($manpowerUser)->get('/dashboard')->assertForbidden();
        $this->actingAs($manpowerUser)->get('/manpowers')->assertForbidden();
        $this->actingAs($manpowerUser)->get('/fixed-schedules')->assertForbidden();
        $this->actingAs($manpowerUser)->get('/approvals')->assertForbidden();
        $this->actingAs($manpowerUser)->getJson('/ajax/dashboard/summary')->assertForbidden();

        $this->actingAs($manpowerUser)->get(route('my-tasks.index'))->assertOk();
    }

    public function test_admin_creating_manpower_with_account_credentials_creates_linked_manpower_user(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('manpowers.store'), [
            'name' => 'Rudi Hartono',
            'code' => 'GA-501',
            'division' => 'Teknisi Listrik',
            'phone' => '081234567899',
            'avatar_color' => '#3B82F6',
            'is_active' => '1',
            'notes' => 'Akun portal lapangan',
            'account_email' => 'rudi.hartono@ga.test',
            'account_password' => 'password123',
        ]);

        $response->assertRedirect(route('manpowers.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'rudi.hartono@ga.test',
            'role' => UserRole::Manpower->value,
        ]);

        $createdUser = User::query()->where('email', 'rudi.hartono@ga.test')->firstOrFail();

        $this->assertDatabaseHas('manpowers', [
            'code' => 'GA-501',
            'name' => 'Rudi Hartono',
            'user_id' => $createdUser->id,
        ]);
    }

    public function test_manpower_portal_workflow_with_multiple_before_after_evidences_and_idor_protection(): void
    {
        Storage::fake('local');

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

        $task = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'status' => TaskStatus::Pending,
        ]);

        // Manpower lain tidak bisa memulai tugas yang bukan miliknya
        $this->actingAs($otherManpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task))
            ->assertForbidden();

        // Manpower pemilik memulai tugas pending -> in_progress
        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task))
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::InProgress->value);

        $task->refresh();
        $this->assertSame(TaskStatus::InProgress, $task->status);
        $this->assertNotNull($task->started_at);

        // Submit sebelum ada foto before & after ditolak (409)
        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Coba submit tanpa foto',
            ])
            ->assertStatus(409);

        // Upload 2 foto before dengan deskripsi masing-masing
        $beforeResponse = $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::Before->value,
                'photos' => [
                    UploadedFile::fake()->image('before-1.jpg', 800, 600),
                    UploadedFile::fake()->image('before-2.png', 800, 600),
                ],
                'descriptions' => [
                    'Panel sebelum dibersihkan',
                    'Kabel sebelum dirapikan',
                ],
            ]);

        $beforeResponse->assertCreated()
            ->assertJsonCount(2, 'evidences');

        // Upload 2 foto after dengan deskripsi masing-masing
        $afterResponse = $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::After->value,
                'photos' => [
                    UploadedFile::fake()->image('after-1.jpg', 800, 600),
                    UploadedFile::fake()->image('after-2.webp', 800, 600),
                ],
                'descriptions' => [
                    'Panel sudah bersih',
                    'Kabel sudah rapi',
                ],
            ]);

        $afterResponse->assertCreated()
            ->assertJsonCount(2, 'evidences');

        $this->assertDatabaseCount('task_evidences', 4);
        $this->assertDatabaseHas('task_evidences', [
            'task_id' => $task->id,
            'type' => EvidenceType::Before->value,
            'description' => 'Panel sebelum dibersihkan',
        ]);
        $this->assertDatabaseHas('task_evidences', [
            'task_id' => $task->id,
            'type' => EvidenceType::After->value,
            'description' => 'Kabel sudah rapi',
        ]);

        $evidences = TaskEvidence::query()->where('task_id', $task->id)->get();
        foreach ($evidences as $evidence) {
            Storage::disk('local')->assertExists($evidence->file_path);
        }

        $firstBeforeEvidence = $evidences->firstWhere('type', EvidenceType::Before);
        $this->assertNotNull($firstBeforeEvidence);

        // Pemilik bisa melihat gambar evidence
        $this->actingAs($manpowerUser)
            ->get(route('task-evidences.image', $firstBeforeEvidence))
            ->assertOk();

        // Manpower lain mendapat 403 untuk upload, lihat gambar, hapus evidence, dan submit
        $this->actingAs($otherManpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::Before->value,
                'photos' => [UploadedFile::fake()->image('intruder.jpg')],
            ])
            ->assertForbidden();

        $this->actingAs($otherManpowerUser)
            ->get(route('task-evidences.image', $firstBeforeEvidence))
            ->assertForbidden();

        $this->actingAs($otherManpowerUser)
            ->deleteJson(route('ajax.task-evidences.destroy', $firstBeforeEvidence))
            ->assertForbidden();

        $this->actingAs($otherManpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task))
            ->assertForbidden();

        // Pemilik dapat menghapus salah satu foto evidence (masih tersisa 1 before & 2 after)
        $deletedPath = $firstBeforeEvidence->file_path;
        $this->actingAs($manpowerUser)
            ->deleteJson(route('ajax.task-evidences.destroy', $firstBeforeEvidence))
            ->assertOk();

        $this->assertDatabaseMissing('task_evidences', ['id' => $firstBeforeEvidence->id]);
        Storage::disk('local')->assertMissing($deletedPath);

        // Submit tugas setelah ada minimal 1 before dan 1 after -> waiting_approval
        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Pekerjaan selesai dilakukan.',
            ])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::WaitingApproval->value);

        $task->refresh();
        $this->assertSame(TaskStatus::WaitingApproval, $task->status);
        $this->assertNotNull($task->submitted_at);
        $this->assertSame('Pekerjaan selesai dilakukan.', $task->notes);

        // Verifikasi render GET /my-tasks dengan multiple evidences tidak error Blade
        $this->actingAs($manpowerUser)
            ->get(route('my-tasks.index'))
            ->assertOk()
            ->assertSee('Kabel sebelum dirapikan')
            ->assertSee('Panel sudah bersih');

        // Verifikasi render GET /tasks/{task} dengan beberapa foto Before & After (apple-to-apple)
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Perbandingan #1')
            ->assertSee('Perbandingan #2')
            ->assertSee('Kabel sebelum dirapikan')
            ->assertSee('Panel sudah bersih')
            ->assertSee('Kabel sudah rapi')
            ->assertSee('Tidak ada foto sebelum');
    }

    public function test_approval_revision_resubmit_and_dashboard_kpi_workflow(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $task = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Perbaikan AC Ruang Meeting',
            'status' => TaskStatus::InProgress,
            'started_at' => now()->subMinutes(20),
            'target_finish_at' => now()->addMinutes(25),
        ]);

        // Upload minimal 1 before dan 1 after
        $this->actingAs($manpowerUser)->postJson(route('ajax.my-tasks.evidences.store', $task), [
            'type' => EvidenceType::Before->value,
            'photos' => [UploadedFile::fake()->image('before.jpg')],
            'descriptions' => ['Kondisi awal'],
        ])->assertCreated();

        $this->actingAs($manpowerUser)->postJson(route('ajax.my-tasks.evidences.store', $task), [
            'type' => EvidenceType::After->value,
            'photos' => [UploadedFile::fake()->image('after.jpg')],
            'descriptions' => ['Kondisi akhir'],
        ])->assertCreated();

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task))
            ->assertOk();

        // Dashboard KPI menyertakan tasks_waiting_approval sesuai jumlah tugas waiting_approval
        $this->actingAs($supervisor)
            ->getJson(route('ajax.dashboard.summary'))
            ->assertOk()
            ->assertJsonPath('kpi.tasks_waiting_approval', 1);

        // GET /approvals dapat diakses Admin & Supervisor dan menampilkan tugas waiting_approval
        $this->actingAs($admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Perbaikan AC Ruang Meeting');

        $this->actingAs($supervisor)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Perbaikan AC Ruang Meeting');

        // GET /tasks/{task} dapat diakses Supervisor dan merender perbandingan evidence tanpa error
        $this->actingAs($supervisor)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Perbaikan AC Ruang Meeting')
            ->assertSee('Perbandingan #1')
            ->assertSee('Kondisi awal')
            ->assertSee('Kondisi akhir');

        // Reject tanpa rejection_reason gagal (422)
        $this->actingAs($supervisor)
            ->postJson(route('ajax.approvals.reject', $task), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rejection_reason');

        // Reject dengan rejection_reason -> status menjadi revision
        $this->actingAs($supervisor)
            ->postJson(route('ajax.approvals.reject', $task), [
                'rejection_reason' => 'Foto after kurang jelas, mohon foto ulang.',
            ])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::Revision->value)
            ->assertJsonPath('task.rejection_reason', 'Foto after kurang jelas, mohon foto ulang.');

        $task->refresh();
        $this->assertSame(TaskStatus::Revision, $task->status);
        $this->assertSame('Foto after kurang jelas, mohon foto ulang.', $task->rejection_reason);

        // Manpower dapat memulai ulang tugas revision -> in_progress lalu submit ulang -> waiting_approval
        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task))
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::InProgress->value);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Sudah diperbaiki dan difoto ulang.',
            ])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::WaitingApproval->value);

        // Approve oleh Admin -> status menjadi completed, approved_by, approved_at, dan completed_at terisi
        $this->actingAs($admin)
            ->postJson(route('ajax.approvals.approve', $task))
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::Completed->value)
            ->assertJsonPath('task.approved_by', $admin->id);

        $task->refresh();
        $this->assertSame(TaskStatus::Completed, $task->status);
        $this->assertSame($admin->id, $task->approved_by);
        $this->assertNotNull($task->approved_at);
        $this->assertNotNull($task->completed_at);

        // KPI tasks_waiting_approval kembali 0 setelah disetujui
        $this->actingAs($admin)
            ->getJson(route('ajax.dashboard.summary'))
            ->assertOk()
            ->assertJsonPath('kpi.tasks_waiting_approval', 0);
    }
}
