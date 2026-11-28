<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ScheduleFrequency;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Models\FixedSchedule;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixedScheduleMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_guest_is_redirected_from_matrix_page_and_receives_unauthorized_on_ajax_endpoint(): void
    {
        $this->get(route('fixed-schedules.matrix'))
            ->assertRedirect('/login');

        $this->getJson(route('ajax.fixed-schedules.matrix.data'))
            ->assertUnauthorized();

        $this->postJson(route('ajax.fixed-schedules.matrix.tasks.store'), [])
            ->assertUnauthorized();

        $this->postJson(route('ajax.fixed-schedules.matrix.sync'), [])
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_view_matrix_page(): void
    {
        $manpower = Manpower::factory()->create([
            'name' => 'Budi Santoso',
            'division' => 'Teknisi Listrik',
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->get(route('fixed-schedules.matrix'))
            ->assertOk()
            ->assertSee('Matriks Jadwal Tetap')
            ->assertSee($manpower->name);
    }

    public function test_matrix_ajax_returns_expected_date_ranges_tasks_by_date_and_supports_filters(): void
    {
        $manpowerA = Manpower::factory()->create([
            'name' => 'Andi Wijaya',
            'code' => 'GA-101',
            'division' => 'Teknisi Listrik',
            'is_active' => true,
        ]);

        $manpowerB = Manpower::factory()->create([
            'name' => 'Siti Rahma',
            'code' => 'GA-202',
            'division' => 'Kebersihan',
            'is_active' => true,
        ]);

        Manpower::factory()->inactive()->create([
            'name' => 'Nonaktif User',
            'code' => 'GA-INACT-'.fake()->unique()->numerify('###'),
            'division' => 'Teknisi Listrik',
        ]);

        $startDate = '2026-11-23';

        Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'title' => 'Cek Panel Utama',
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Pending,
            'scheduled_date' => '2026-11-24',
            'scheduled_start_time' => '08:00:00',
            'estimated_minutes' => 45,
        ]);

        // Tugas adhoc tidak boleh muncul di matriks jadwal tetap
        Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'title' => 'Tugas Adhoc',
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Pending,
            'scheduled_date' => '2026-11-24',
        ]);

        foreach ([7, 14, 30, 90, 180, 365] as $days) {
            $response = $this->actingAs($this->user)
                ->getJson(route('ajax.fixed-schedules.matrix.data', [
                    'start_date' => $startDate,
                    'days' => $days,
                ]))
                ->assertOk()
                ->assertJsonPath('start_date', $startDate)
                ->assertJsonPath('days', $days)
                ->assertJsonCount($days, 'dates')
                ->assertJsonCount(2, 'manpowers');

            $dates = $response->json('dates');
            $this->assertIsArray($dates);
            foreach ($dates as $dateItem) {
                $this->assertArrayHasKey('year', $dateItem);
                $this->assertMatchesRegularExpression('/^\d{4}$/', (string) $dateItem['year']);
            }
            $this->assertSame('2026', $dates[0]['year']);
            if ($days >= 90) {
                $this->assertSame('2027', $dates[$days - 1]['year']);
            }

            $manpowers = collect($response->json('manpowers'));
            $rowA = $manpowers->firstWhere('id', $manpowerA->id);

            $this->assertNotNull($rowA);
            $this->assertArrayHasKey('tasks_by_date', $rowA);
            $this->assertCount($days, $rowA['tasks_by_date']);
            $this->assertCount(1, $rowA['tasks_by_date']['2026-11-24']);
            $this->assertSame('Cek Panel Utama', $rowA['tasks_by_date']['2026-11-24'][0]['title']);
        }

        // Filter berdasarkan division
        $this->actingAs($this->user)
            ->getJson(route('ajax.fixed-schedules.matrix.data', [
                'start_date' => $startDate,
                'days' => 7,
                'division' => 'Kebersihan',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $manpowerB->id);

        // Filter berdasarkan search (nama / kode)
        $this->actingAs($this->user)
            ->getJson(route('ajax.fixed-schedules.matrix.data', [
                'start_date' => $startDate,
                'days' => 7,
                'search' => 'GA-101',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $manpowerA->id);
    }

    public function test_user_can_create_fixed_task_directly_in_matrix_cell(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->user)
            ->postJson(route('ajax.fixed-schedules.matrix.tasks.store'), [
                'manpower_id' => $manpower->id,
                'scheduled_date' => '2026-11-25',
                'title' => 'Inspeksi Hydrant Lantai 2',
                'description' => 'Cek tekanan valve',
                'scheduled_start_time' => '09:30',
                'estimated_minutes' => 30,
            ])
            ->assertCreated()
            ->assertJsonPath('task.manpower_id', $manpower->id)
            ->assertJsonPath('task.scheduled_date', '2026-11-25')
            ->assertJsonPath('task.title', 'Inspeksi Hydrant Lantai 2')
            ->assertJsonPath('task.scheduled_start_time', '09:30:00')
            ->assertJsonPath('task.status', TaskStatus::Pending->value);

        $taskId = $response->json('task.id');

        $this->assertDatabaseHas('tasks', [
            'id' => $taskId,
            'manpower_id' => $manpower->id,
            'created_by' => $this->user->id,
            'title' => 'Inspeksi Hydrant Lantai 2',
            'schedule_type' => TaskScheduleType::Fixed->value,
            'status' => TaskStatus::Pending->value,
            'scheduled_start_time' => '09:30:00',
            'estimated_minutes' => 30,
        ]);

        $this->assertSame('2026-11-25', Task::query()->findOrFail($taskId)->scheduled_date?->toDateString());
    }

    public function test_user_can_update_and_move_pending_task_but_final_or_moved_in_progress_tasks_return_conflict(): void
    {
        $manpowerA = Manpower::factory()->create(['is_active' => true]);
        $manpowerB = Manpower::factory()->create(['is_active' => true]);

        $pendingTask = Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Pending,
            'scheduled_date' => '2026-11-24',
            'title' => 'Tugas Lama',
            'estimated_minutes' => 30,
        ]);

        // Berhasil ubah detail & pindahkan manpower_id + scheduled_date untuk tugas pending
        $this->actingAs($this->user)
            ->patchJson(route('ajax.fixed-schedules.matrix.tasks.update', $pendingTask), [
                'manpower_id' => $manpowerB->id,
                'scheduled_date' => '2026-11-26',
                'title' => 'Tugas Diperbarui',
                'scheduled_start_time' => '13:15',
                'estimated_minutes' => 60,
            ])
            ->assertOk()
            ->assertJsonPath('task.manpower_id', $manpowerB->id)
            ->assertJsonPath('task.scheduled_date', '2026-11-26')
            ->assertJsonPath('task.title', 'Tugas Diperbarui')
            ->assertJsonPath('task.scheduled_start_time', '13:15:00')
            ->assertJsonPath('task.estimated_minutes', 60);

        $this->assertDatabaseHas('tasks', [
            'id' => $pendingTask->id,
            'manpower_id' => $manpowerB->id,
            'title' => 'Tugas Diperbarui',
        ]);

        $this->assertSame('2026-11-26', $pendingTask->fresh()?->scheduled_date?->toDateString());

        // Menolak 409 Conflict untuk tugas completed
        $completedTask = Task::factory()->completed()->create([
            'manpower_id' => $manpowerA->id,
            'schedule_type' => TaskScheduleType::Fixed,
            'scheduled_date' => '2026-11-24',
        ]);

        $this->actingAs($this->user)
            ->patchJson(route('ajax.fixed-schedules.matrix.tasks.update', $completedTask), [
                'title' => 'Coba Ubah Completed',
            ])
            ->assertStatus(409);

        // Menolak 409 Conflict untuk tugas cancelled
        $cancelledTask = Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Cancelled,
            'scheduled_date' => '2026-11-24',
        ]);

        $this->actingAs($this->user)
            ->patchJson(route('ajax.fixed-schedules.matrix.tasks.update', $cancelledTask), [
                'title' => 'Coba Ubah Cancelled',
            ])
            ->assertStatus(409);

        // Menolak 409 Conflict jika mencoba memindahkan manpower_id atau scheduled_date pada tugas in_progress
        $inProgressTask = Task::factory()->inProgress()->create([
            'manpower_id' => $manpowerA->id,
            'schedule_type' => TaskScheduleType::Fixed,
            'scheduled_date' => '2026-11-24',
            'estimated_minutes' => 30,
        ]);

        $this->actingAs($this->user)
            ->patchJson(route('ajax.fixed-schedules.matrix.tasks.update', $inProgressTask), [
                'manpower_id' => $manpowerB->id,
            ])
            ->assertStatus(409);

        $this->actingAs($this->user)
            ->patchJson(route('ajax.fixed-schedules.matrix.tasks.update', $inProgressTask), [
                'scheduled_date' => '2026-11-27',
            ])
            ->assertStatus(409);

        // Tugas in_progress tetap bisa memperbarui judul/estimasi tanpa memindahkan manpower/tanggal
        $this->actingAs($this->user)
            ->patchJson(route('ajax.fixed-schedules.matrix.tasks.update', $inProgressTask), [
                'manpower_id' => $manpowerA->id,
                'scheduled_date' => '2026-11-24',
                'title' => 'Judul In Progress Baru',
                'estimated_minutes' => 45,
            ])
            ->assertOk()
            ->assertJsonPath('task.title', 'Judul In Progress Baru')
            ->assertJsonPath('task.estimated_minutes', 45);
    }

    public function test_user_can_delete_pending_task_but_in_progress_or_completed_tasks_return_conflict(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);

        $pendingTask = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($this->user)
            ->deleteJson(route('ajax.fixed-schedules.matrix.tasks.destroy', $pendingTask))
            ->assertOk();

        $this->assertDatabaseMissing('tasks', ['id' => $pendingTask->id]);

        $inProgressTask = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
            'schedule_type' => TaskScheduleType::Fixed,
        ]);

        $this->actingAs($this->user)
            ->deleteJson(route('ajax.fixed-schedules.matrix.tasks.destroy', $inProgressTask))
            ->assertStatus(409);

        $this->assertDatabaseHas('tasks', ['id' => $inProgressTask->id]);

        $completedTask = Task::factory()->completed()->create([
            'manpower_id' => $manpower->id,
            'schedule_type' => TaskScheduleType::Fixed,
        ]);

        $this->actingAs($this->user)
            ->deleteJson(route('ajax.fixed-schedules.matrix.tasks.destroy', $completedTask))
            ->assertStatus(409);

        $this->assertDatabaseHas('tasks', ['id' => $completedTask->id]);
    }

    public function test_sync_range_generates_tasks_from_fixed_schedules_idempotently(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);

        // Senin 2026-11-23 s.d. Minggu 2026-11-29 (7 hari)
        $startDate = CarbonImmutable::parse('2026-11-23');

        $dailySchedule = FixedSchedule::factory()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Cek Harian',
            'frequency' => ScheduleFrequency::Daily,
            'is_active' => true,
        ]);

        // Hanya hari Rabu (dayOfWeekIso = 3, yaitu 2026-11-25)
        $weeklySchedule = FixedSchedule::factory()->weekly(3)->create([
            'manpower_id' => $manpower->id,
            'title' => 'Cek Mingguan Rabu',
            'is_active' => true,
        ]);

        // Sync pertama: 7 tugas harian + 1 tugas mingguan = 8 tugas dibuat
        $this->actingAs($this->user)
            ->postJson(route('ajax.fixed-schedules.matrix.sync'), [
                'start_date' => $startDate->toDateString(),
                'days' => 7,
            ])
            ->assertOk()
            ->assertJsonPath('start_date', '2026-11-23')
            ->assertJsonPath('end_date', '2026-11-29')
            ->assertJsonPath('days', 7)
            ->assertJsonPath('created_count', 8)
            ->assertJsonPath('skipped_count', 0);

        $this->assertSame(
            7,
            Task::query()->where('fixed_schedule_id', $dailySchedule->id)->count()
        );
        $this->assertSame(
            1,
            Task::query()->where('fixed_schedule_id', $weeklySchedule->id)->count()
        );
        $weeklyTask = Task::query()
            ->where('fixed_schedule_id', $weeklySchedule->id)
            ->firstOrFail();

        $this->assertSame('2026-11-25', $weeklyTask->scheduled_date?->toDateString());
        $this->assertSame(TaskScheduleType::Fixed, $weeklyTask->schedule_type);

        // Sync kedua pada rentang yang sama: idempoten (0 dibuat, 8 dilewati)
        $this->actingAs($this->user)
            ->postJson(route('ajax.fixed-schedules.matrix.sync'), [
                'start_date' => $startDate->toDateString(),
                'days' => 7,
            ])
            ->assertOk()
            ->assertJsonPath('created_count', 0)
            ->assertJsonPath('skipped_count', 8);

        $this->assertSame(
            8,
            Task::query()->whereIn('fixed_schedule_id', [$dailySchedule->id, $weeklySchedule->id])->count()
        );
    }

    public function test_sync_range_generates_tasks_for_90_days_idempotently(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);

        // Senin 2026-11-23 s.d. Sabtu 2027-02-20 (90 hari: 12 minggu penuh + 6 hari, mencakup 13 hari Rabu)
        $startDate = CarbonImmutable::parse('2026-11-23');

        $dailySchedule = FixedSchedule::factory()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Cek Harian 90 Hari',
            'frequency' => ScheduleFrequency::Daily,
            'is_active' => true,
        ]);

        $weeklySchedule = FixedSchedule::factory()->weekly(3)->create([
            'manpower_id' => $manpower->id,
            'title' => 'Cek Mingguan Rabu 90 Hari',
            'is_active' => true,
        ]);

        // Sync pertama: 90 tugas harian + 13 tugas mingguan = 103 tugas dibuat
        $this->actingAs($this->user)
            ->postJson(route('ajax.fixed-schedules.matrix.sync'), [
                'start_date' => $startDate->toDateString(),
                'days' => 90,
            ])
            ->assertOk()
            ->assertJsonPath('start_date', '2026-11-23')
            ->assertJsonPath('end_date', '2027-02-20')
            ->assertJsonPath('days', 90)
            ->assertJsonPath('created_count', 103)
            ->assertJsonPath('skipped_count', 0);

        $this->assertSame(
            90,
            Task::query()->where('fixed_schedule_id', $dailySchedule->id)->count()
        );
        $this->assertSame(
            13,
            Task::query()->where('fixed_schedule_id', $weeklySchedule->id)->count()
        );

        // Sync kedua pada rentang 90 hari yang sama: idempoten (0 dibuat, 103 dilewati)
        $this->actingAs($this->user)
            ->postJson(route('ajax.fixed-schedules.matrix.sync'), [
                'start_date' => $startDate->toDateString(),
                'days' => 90,
            ])
            ->assertOk()
            ->assertJsonPath('created_count', 0)
            ->assertJsonPath('skipped_count', 103);

        $this->assertSame(
            103,
            Task::query()->whereIn('fixed_schedule_id', [$dailySchedule->id, $weeklySchedule->id])->count()
        );
    }
}
