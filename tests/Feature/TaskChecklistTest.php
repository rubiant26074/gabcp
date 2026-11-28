<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use App\Enums\EvidenceType;
use App\Enums\ScheduleFrequency;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\FixedSchedule;
use App\Models\FixedScheduleChecklist;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskChecklistTest extends TestCase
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

    public function test_fixed_schedule_store_and_update_persist_ordered_checklists_and_ignore_empty_items(): void
    {
        $this->actingAs($this->admin)
            ->post(route('fixed-schedules.store'), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Inspeksi Panel Harian',
                'frequency' => ScheduleFrequency::Daily->value,
                'start_time' => '08:00',
                'estimated_minutes' => 30,
                'is_active' => '1',
                'checklists' => [
                    '  Cek tegangan utama  ',
                    '',
                    '   ',
                    'Bersihkan debu panel',
                    'Catat suhu MCB',
                ],
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $schedule = FixedSchedule::query()->where('title', 'Inspeksi Panel Harian')->firstOrFail();

        $stored = FixedScheduleChecklist::query()
            ->where('fixed_schedule_id', $schedule->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(3, $stored);
        $this->assertSame(['Cek tegangan utama', 'Bersihkan debu panel', 'Catat suhu MCB'], $stored->pluck('label')->all());
        $this->assertSame([0, 1, 2], $stored->pluck('sort_order')->all());

        // Update schedule with reordered/updated checklists
        $this->actingAs($this->admin)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Inspeksi Panel Harian',
                'frequency' => ScheduleFrequency::Daily->value,
                'start_time' => '08:00',
                'estimated_minutes' => 45,
                'is_active' => '1',
                'checklists' => [
                    'Matikan MCB cadangan',
                    '',
                    'Uji grounding',
                ],
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $updated = FixedScheduleChecklist::query()
            ->where('fixed_schedule_id', $schedule->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(2, $updated);
        $this->assertSame(['Matikan MCB cadangan', 'Uji grounding'], $updated->pluck('label')->all());
        $this->assertSame([0, 1], $updated->pluck('sort_order')->all());
    }

    public function test_generate_daily_fixed_tasks_execute_and_execute_range_copy_checklists(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Perawatan AC Lantai 2',
            'frequency' => ScheduleFrequency::Daily,
            'start_time' => '09:00',
            'estimated_minutes' => 45,
            'is_active' => true,
        ]);

        $schedule->checklists()->createMany([
            ['label' => 'Cuci filter indoor', 'sort_order' => 0],
            ['label' => 'Cek tekanan freon', 'sort_order' => 1],
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        // 1. execute() untuk hari pertama
        $day1 = Carbon::parse('2026-11-20');
        $result1 = $action->execute($day1);

        $this->assertSame(1, $result1['created_count']);

        $taskDay1 = Task::query()
            ->where('fixed_schedule_id', $schedule->id)
            ->whereDate('scheduled_date', $day1->toDateString())
            ->firstOrFail();

        $day1Checklists = $taskDay1->checklists()->orderBy('sort_order')->get();
        $this->assertCount(2, $day1Checklists);
        $this->assertSame(['Cuci filter indoor', 'Cek tekanan freon'], $day1Checklists->pluck('label')->all());
        $this->assertSame([false, false], $day1Checklists->pluck('is_checked')->all());
        $this->assertSame([0, 1], $day1Checklists->pluck('sort_order')->all());

        // 2. executeRange() untuk 3 hari dimulai dari day1 (day1 skipped, day2 & day3 created)
        $rangeResult = $action->executeRange($day1, 3);

        $this->assertSame(2, $rangeResult['created_count']);
        $this->assertSame(1, $rangeResult['skipped_count']);

        $tasks = Task::query()
            ->where('fixed_schedule_id', $schedule->id)
            ->orderBy('scheduled_date')
            ->get();

        $this->assertCount(3, $tasks);

        foreach ($tasks as $generatedTask) {
            $items = $generatedTask->checklists()->orderBy('sort_order')->get();
            $this->assertCount(2, $items);
            $this->assertSame(['Cuci filter indoor', 'Cek tekanan freon'], $items->pluck('label')->all());
            $this->assertSame([false, false], $items->pluck('is_checked')->all());
            $this->assertSame([0, 1], $items->pluck('sort_order')->all());
        }
    }

    public function test_adhoc_and_matrix_task_creation_endpoints_persist_task_checklists(): void
    {
        $adhocResponse = $this->actingAs($this->admin)->postJson(route('ajax.tasks.adhoc'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Perbaikan Pipa Bocor',
            'estimated_minutes' => 40,
            'auto_start' => false,
            'checklists' => [
                'Tutup katup utama',
                '   ',
                'Ganti seal karet',
                'Uji kebocoran 10 menit',
            ],
        ]);

        $adhocResponse->assertCreated();
        $adhocTaskId = $adhocResponse->json('task.id');

        $adhocChecklists = TaskChecklist::query()
            ->where('task_id', $adhocTaskId)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(3, $adhocChecklists);
        $this->assertSame(['Tutup katup utama', 'Ganti seal karet', 'Uji kebocoran 10 menit'], $adhocChecklists->pluck('label')->all());
        $this->assertSame([0, 1, 2], $adhocChecklists->pluck('sort_order')->all());
        $this->assertSame([false, false, false], $adhocChecklists->pluck('is_checked')->all());

        $matrixResponse = $this->actingAs($this->admin)->postJson(route('ajax.fixed-schedules.matrix.tasks.store'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Cek Genset Mingguan',
            'scheduled_date' => '2026-11-25',
            'scheduled_start_time' => '08:30',
            'estimated_minutes' => 60,
            'checklists' => [
                'Periksa level oli',
                '',
                'Nyalakan pemanasan 5 menit',
            ],
        ]);

        $matrixResponse->assertCreated();
        $matrixTaskId = $matrixResponse->json('task.id');

        $matrixChecklists = TaskChecklist::query()
            ->where('task_id', $matrixTaskId)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(2, $matrixChecklists);
        $this->assertSame(['Periksa level oli', 'Nyalakan pemanasan 5 menit'], $matrixChecklists->pluck('label')->all());
        $this->assertSame([0, 1], $matrixChecklists->pluck('sort_order')->all());
    }

    public function test_toggle_checklist_updates_status_summary_and_enforces_authorization_and_task_state(): void
    {
        $otherManpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        Manpower::factory()->create([
            'user_id' => $otherManpowerUser->id,
            'is_active' => true,
        ]);

        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Pending,
        ]);

        $item1 = $task->checklists()->create(['label' => 'Langkah 1', 'is_checked' => false, 'sort_order' => 0]);
        $item2 = $task->checklists()->create(['label' => 'Langkah 2', 'is_checked' => false, 'sort_order' => 1]);

        // Manpower lain ditolak 403
        $this->actingAs($otherManpowerUser)
            ->postJson(route('ajax.my-tasks.checklists.toggle', [$task, $item1]))
            ->assertForbidden();

        // Tugas masih pending -> ditolak 409
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.checklists.toggle', [$task, $item1]))
            ->assertStatus(409);

        // Mulai tugas -> in_progress
        $task->update([
            'status' => TaskStatus::InProgress,
            'started_at' => now(),
        ]);

        // Toggle item 1 menjadi checked
        $checkResponse = $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.checklists.toggle', [$task, $item1]));

        $checkResponse->assertOk()
            ->assertJsonPath('checklist.id', $item1->id)
            ->assertJsonPath('checklist.is_checked', true)
            ->assertJsonPath('checklist_summary.total', 2)
            ->assertJsonPath('checklist_summary.checked', 1);

        $item1->refresh();
        $this->assertTrue($item1->is_checked);
        $this->assertNotNull($item1->checked_at);
        $this->assertSame($this->manpowerUser->id, $item1->checked_by);

        // Toggle item 2 menjadi checked
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.checklists.toggle', [$task, $item2]))
            ->assertOk()
            ->assertJsonPath('checklist_summary.total', 2)
            ->assertJsonPath('checklist_summary.checked', 2);

        // Toggle ulang item 1 menjadi unchecked
        $uncheckResponse = $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.checklists.toggle', [$task, $item1]));

        $uncheckResponse->assertOk()
            ->assertJsonPath('checklist.is_checked', false)
            ->assertJsonPath('checklist_summary.total', 2)
            ->assertJsonPath('checklist_summary.checked', 1);

        $item1->refresh();
        $this->assertFalse($item1->is_checked);
        $this->assertNull($item1->checked_at);
        $this->assertNull($item1->checked_by);
    }

    public function test_submit_task_is_rejected_when_checklist_incomplete_and_succeeds_after_all_checked(): void
    {
        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::InProgress,
            'started_at' => now()->subMinutes(15),
        ]);

        TaskEvidence::query()->create([
            'task_id' => $task->id,
            'type' => EvidenceType::Before,
            'file_path' => 'evidences/before-test.jpg',
            'uploaded_by' => $this->manpowerUser->id,
        ]);

        TaskEvidence::query()->create([
            'task_id' => $task->id,
            'type' => EvidenceType::After,
            'file_path' => 'evidences/after-test.jpg',
            'uploaded_by' => $this->manpowerUser->id,
        ]);

        $item1 = $task->checklists()->create(['label' => 'Verifikasi voltase', 'is_checked' => true, 'checked_at' => now(), 'checked_by' => $this->manpowerUser->id, 'sort_order' => 0]);
        $item2 = $task->checklists()->create(['label' => 'Pasang penutup panel', 'is_checked' => false, 'sort_order' => 1]);

        // Ditolak 409 karena item2 belum dicentang meskipun foto Before & After sudah ada
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Coba submit sebelum semua checklist selesai',
            ])
            ->assertStatus(409);

        $task->refresh();
        $this->assertSame(TaskStatus::InProgress, $task->status);

        // Centang item2
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.checklists.toggle', [$task, $item2]))
            ->assertOk()
            ->assertJsonPath('checklist_summary.checked', 2);

        // Sekarang submit berhasil
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.submit', $task), [
                'notes' => 'Semua SOP dan checklist selesai',
            ])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::WaitingApproval->value);

        $task->refresh();
        $this->assertSame(TaskStatus::WaitingApproval, $task->status);
        $this->assertNotNull($task->submitted_at);
        $this->assertTrue($item1->fresh()->is_checked);
        $this->assertTrue($item2->fresh()->is_checked);
    }

    public function test_my_tasks_approvals_and_task_show_views_render_checklist_items(): void
    {
        $activeTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Tugas Portal Lapangan',
            'status' => TaskStatus::InProgress,
            'started_at' => now(),
            'scheduled_date' => now()->toDateString(),
        ]);
        $activeTask->checklists()->create(['label' => 'SOP Lapangan Alpha', 'is_checked' => false, 'sort_order' => 0]);

        $waitingTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Tugas Menunggu Approval',
            'status' => TaskStatus::WaitingApproval,
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now()->subMinutes(5),
            'scheduled_date' => now()->toDateString(),
        ]);
        $waitingTask->checklists()->create(['label' => 'SOP Approval Beta', 'is_checked' => true, 'checked_at' => now(), 'checked_by' => $this->manpowerUser->id, 'sort_order' => 0]);

        // GET /my-tasks (HTML)
        $this->actingAs($this->manpowerUser)
            ->get(route('my-tasks.index'))
            ->assertOk()
            ->assertSee('Checklist Pengerjaan')
            ->assertSee('SOP Lapangan Alpha');

        // GET /approvals (HTML & JSON)
        $this->actingAs($this->admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Checklist Pengerjaan')
            ->assertSee('SOP Approval Beta');

        $this->actingAs($this->admin)
            ->getJson(route('approvals.index'))
            ->assertOk()
            ->assertJsonPath('tasks.0.checklist_summary.total', 1)
            ->assertJsonPath('tasks.0.checklist_summary.checked', 1)
            ->assertJsonPath('tasks.0.checklists.0.label', 'SOP Approval Beta');

        // GET /tasks/{task} (HTML)
        $this->actingAs($this->admin)
            ->get(route('tasks.show', $waitingTask))
            ->assertOk()
            ->assertSee('Checklist Pengerjaan')
            ->assertSee('1 / 1 selesai')
            ->assertSee('SOP Approval Beta');
    }
}
