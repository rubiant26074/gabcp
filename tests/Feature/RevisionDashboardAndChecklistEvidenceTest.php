<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisionDashboardAndChecklistEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_summary_includes_scheduled_date_labels_and_workload_chart_metrics(): void
    {
        $admin = User::factory()->admin()->create();
        $location = Location::query()->create(['name' => 'Lobby Utama', 'is_active' => true]);

        $manpower = Manpower::factory()->create(['is_active' => true]);

        // 1 tugas aktif (60 mnt), 1 tugas pending (90 mnt), 1 tugas selesai hari ini (30 mnt) = 180 mnt
        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::InProgress,
            'scheduled_date' => now()->toDateString(),
            'scheduled_start_time' => '08:00:00',
            'estimated_minutes' => 60,
            'started_at' => now()->subMinutes(10),
            'target_finish_at' => now()->addMinutes(50),
        ]);

        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Pending,
            'scheduled_date' => now()->toDateString(),
            'scheduled_start_time' => '10:00:00',
            'estimated_minutes' => 90,
        ]);

        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Completed,
            'scheduled_date' => now()->toDateString(),
            'estimated_minutes' => 30,
            'started_at' => now()->subMinutes(50),
            'completed_at' => now()->subMinutes(20),
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('ajax.dashboard.summary'))
            ->assertOk();

        $mpData = collect($response->json('manpowers'))->firstWhere('id', $manpower->id);
        $this->assertNotNull($mpData);

        // Hari & tanggal pada active_task (jadwal tetap) dan pending_tasks
        $this->assertNotEmpty($mpData['active_task']['scheduled_date']);
        $this->assertNotEmpty($mpData['active_task']['scheduled_date_label']);
        $this->assertNotEmpty($mpData['pending_tasks'][0]['scheduled_date']);
        $this->assertNotEmpty($mpData['pending_tasks'][0]['scheduled_date_label']);

        // Workload metrics untuk grafik loading beban pekerjaan
        $this->assertSame(60, $mpData['workload']['active_minutes']);
        $this->assertSame(90, $mpData['workload']['pending_minutes']);
        $this->assertSame(30, $mpData['workload']['completed_minutes']);
        $this->assertSame(180, $mpData['workload']['total_minutes']);
        $this->assertSame(480, $mpData['workload']['capacity_minutes']);
        $this->assertSame(38, $mpData['workload']['raw_percent']);

        // Halaman dashboard merender grafik beban kerja di dalam kartu manpower
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Beban Kerja')
            ->assertSee('getWorkloadBarSegments(mp)', false);
    }

    public function test_my_tasks_includes_scheduled_date_labels_and_supports_multiple_evidence_pairs_per_checklist(): void
    {
        Storage::fake('local');

        $staffUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $staffUser->id,
            'is_active' => true,
        ]);

        $activeTask = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
            'scheduled_date' => now()->toDateString(),
            'scheduled_start_time' => '08:30:00',
        ]);

        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'status' => TaskStatus::Pending,
            'scheduled_date' => now()->toDateString(),
            'scheduled_start_time' => '13:00:00',
        ]);

        $checklistA = TaskChecklist::query()->create([
            'task_id' => $activeTask->id,
            'label' => 'Bersihkan Filter AC',
            'is_checked' => false,
            'sort_order' => 1,
        ]);

        $checklistB = TaskChecklist::query()->create([
            'task_id' => $activeTask->id,
            'label' => 'Cek Tekanan Freon',
            'is_checked' => false,
            'sort_order' => 2,
        ]);

        // Unggah 2 pasangan foto (2 before + 2 after) untuk checklist A
        $this->actingAs($staffUser)
            ->post(route('ajax.my-tasks.evidences.store', $activeTask), [
                'type' => EvidenceType::Before->value,
                'task_checklist_id' => $checklistA->id,
                'photos' => [
                    UploadedFile::fake()->image('before-1.jpg', 600, 400),
                    UploadedFile::fake()->image('before-2.jpg', 600, 400),
                ],
                'descriptions' => ['Filter kotor sisi kiri', 'Filter kotor sisi kanan'],
            ])
            ->assertCreated()
            ->assertJsonPath('evidences.0.task_checklist_id', $checklistA->id)
            ->assertJsonPath('evidences.0.checklist_label', 'Bersihkan Filter AC');

        $this->actingAs($staffUser)
            ->post(route('ajax.my-tasks.evidences.store', $activeTask), [
                'type' => EvidenceType::After->value,
                'task_checklist_id' => $checklistA->id,
                'photos' => [
                    UploadedFile::fake()->image('after-1.jpg', 600, 400),
                    UploadedFile::fake()->image('after-2.jpg', 600, 400),
                ],
                'descriptions' => ['Filter bersih sisi kiri', 'Filter bersih sisi kanan'],
            ])
            ->assertCreated();

        // Unggah 1 pasangan foto untuk checklist B
        $this->actingAs($staffUser)
            ->post(route('ajax.my-tasks.evidences.store', $activeTask), [
                'type' => EvidenceType::Before->value,
                'task_checklist_id' => $checklistB->id,
                'photos' => [UploadedFile::fake()->image('freon-before.jpg', 600, 400)],
            ])
            ->assertCreated();

        $payloadResponse = $this->actingAs($staffUser)
            ->getJson(route('ajax.my-tasks.index'))
            ->assertOk();

        $this->assertNotEmpty($payloadResponse->json('active_task.scheduled_date_label'));
        $this->assertNotEmpty($payloadResponse->json('tasks.0.scheduled_date_label'));

        $beforeEvidences = $payloadResponse->json('active_task.before_evidences');
        $this->assertCount(3, $beforeEvidences);
        $this->assertSame($checklistA->id, $beforeEvidences[0]['task_checklist_id']);
        $this->assertSame('Bersihkan Filter AC', $beforeEvidences[0]['checklist_label']);
        $this->assertSame($checklistB->id, $beforeEvidences[2]['task_checklist_id']);

        // Menolak task_checklist_id milik task lain
        $otherTask = Task::factory()->inProgress()->create(['manpower_id' => Manpower::factory()->create()->id]);
        $otherChecklist = TaskChecklist::query()->create([
            'task_id' => $otherTask->id,
            'label' => 'Checklist Task Lain',
            'is_checked' => false,
            'sort_order' => 1,
        ]);

        $this->actingAs($staffUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $activeTask), [
                'type' => EvidenceType::Before->value,
                'task_checklist_id' => $otherChecklist->id,
                'photos' => [UploadedFile::fake()->image('invalid.jpg', 600, 400)],
            ])
            ->assertStatus(409);

        // Halaman Detail Tugas menampilkan nama checklist sebagai judul perbandingan foto
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('tasks.show', $activeTask))
            ->assertOk()
            ->assertSee('Bersihkan Filter AC (#1)')
            ->assertSee('Bersihkan Filter AC (#2)')
            ->assertSee('Cek Tekanan Freon');
    }
}
