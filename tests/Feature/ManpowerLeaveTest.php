<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use App\Enums\ManpowerLeaveType;
use App\Enums\ScheduleFrequency;
use App\Enums\UserRole;
use App\Models\FixedSchedule;
use App\Models\Manpower;
use App\Models\ManpowerLeave;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManpowerLeaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_unauthorized_and_manpower_is_forbidden_on_manpower_leave_endpoints(): void
    {
        $manpower = Manpower::factory()->create();
        $leave = ManpowerLeave::query()->create([
            'manpower_id' => $manpower->id,
            'leave_date' => '2026-11-27',
            'type' => ManpowerLeaveType::Cuti,
            'notes' => 'Cuti tahunan',
        ]);

        $this->postJson(route('ajax.manpower-leaves.store'), [
            'manpower_id' => $manpower->id,
            'leave_date' => '2026-11-28',
            'type' => ManpowerLeaveType::Izin->value,
        ])->assertUnauthorized();

        $this->deleteJson(route('ajax.manpower-leaves.destroy', $leave))
            ->assertUnauthorized();

        $manpowerUser = User::factory()->create([
            'role' => UserRole::Manpower,
        ]);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.manpower-leaves.store'), [
                'manpower_id' => $manpower->id,
                'leave_date' => '2026-11-28',
                'type' => ManpowerLeaveType::Izin->value,
            ])
            ->assertForbidden();

        $this->actingAs($manpowerUser)
            ->deleteJson(route('ajax.manpower-leaves.destroy', $leave))
            ->assertForbidden();

        $this->assertDatabaseHas('manpower_leaves', ['id' => $leave->id]);
    }

    public function test_admin_and_supervisor_can_store_upsert_and_delete_manpower_leaves(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $manpower = Manpower::factory()->create();

        $types = [
            ['date' => '2026-11-24', 'type' => ManpowerLeaveType::Cuti, 'notes' => 'Cuti keluarga'],
            ['date' => '2026-11-25', 'type' => ManpowerLeaveType::Izin, 'notes' => 'Urusan pribadi'],
            ['date' => '2026-11-26', 'type' => ManpowerLeaveType::Sakit, 'notes' => 'Demam'],
            ['date' => '2026-11-27', 'type' => ManpowerLeaveType::Off, 'notes' => 'Libur mingguan'],
        ];

        foreach ($types as $item) {
            $this->actingAs($admin)
                ->postJson(route('ajax.manpower-leaves.store'), [
                    'manpower_id' => $manpower->id,
                    'leave_date' => $item['date'],
                    'type' => $item['type']->value,
                    'notes' => $item['notes'],
                ])
                ->assertOk()
                ->assertJsonPath('leave.manpower_id', $manpower->id)
                ->assertJsonPath('leave.leave_date', $item['date'])
                ->assertJsonPath('leave.type', $item['type']->value)
                ->assertJsonPath('leave.type_label', $item['type']->label())
                ->assertJsonPath('leave.notes', $item['notes']);
        }

        // Upsert pada tanggal yang sama oleh Supervisor
        $upsertResponse = $this->actingAs($supervisor)
            ->postJson(route('ajax.manpower-leaves.store'), [
                'manpower_id' => $manpower->id,
                'leave_date' => '2026-11-24',
                'type' => ManpowerLeaveType::Sakit->value,
                'notes' => 'Update menjadi sakit',
            ]);

        $upsertResponse
            ->assertOk()
            ->assertJsonPath('leave.type', ManpowerLeaveType::Sakit->value)
            ->assertJsonPath('leave.type_label', ManpowerLeaveType::Sakit->label())
            ->assertJsonPath('leave.notes', 'Update menjadi sakit');

        $this->assertSame(
            1,
            ManpowerLeave::query()
                ->where('manpower_id', $manpower->id)
                ->whereDate('leave_date', '2026-11-24')
                ->count()
        );

        $leaveId = (int) $upsertResponse->json('leave.id');

        $this->actingAs($supervisor)
            ->deleteJson(route('ajax.manpower-leaves.destroy', $leaveId))
            ->assertOk();

        $this->assertDatabaseMissing('manpower_leaves', ['id' => $leaveId]);

        $otherLeave = ManpowerLeave::query()
            ->where('manpower_id', $manpower->id)
            ->whereDate('leave_date', '2026-11-25')
            ->firstOrFail();

        $this->actingAs($admin)
            ->deleteJson(route('ajax.manpower-leaves.destroy', $otherLeave))
            ->assertOk();

        $this->assertDatabaseMissing('manpower_leaves', ['id' => $otherLeave->id]);
    }

    public function test_fixed_schedule_matrix_includes_leaves_by_date_within_requested_range(): void
    {
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $manpower = Manpower::factory()->create(['is_active' => true]);

        $inRangeLeave = ManpowerLeave::query()->create([
            'manpower_id' => $manpower->id,
            'leave_date' => '2026-11-25',
            'type' => ManpowerLeaveType::Izin,
            'notes' => 'Izin keperluan keluarga',
            'created_by' => $supervisor->id,
        ]);

        // Di luar rentang 7 hari (2026-11-23 s.d. 2026-11-29)
        ManpowerLeave::query()->create([
            'manpower_id' => $manpower->id,
            'leave_date' => '2026-12-05',
            'type' => ManpowerLeaveType::Cuti,
            'notes' => 'Di luar rentang',
            'created_by' => $supervisor->id,
        ]);

        $response = $this->actingAs($supervisor)
            ->getJson(route('ajax.fixed-schedules.matrix.data', [
                'start_date' => '2026-11-23',
            ]));

        $response->assertOk()
            ->assertJsonPath('start_date', '2026-11-23')
            ->assertJsonPath('end_date', '2026-11-29');

        $row = collect($response->json('manpowers'))->firstWhere('id', $manpower->id);
        $this->assertNotNull($row);
        $this->assertArrayHasKey('leaves_by_date', $row);
        $this->assertArrayHasKey('2026-11-25', $row['leaves_by_date']);
        $this->assertArrayNotHasKey('2026-12-05', $row['leaves_by_date']);
        $this->assertSame($inRangeLeave->id, $row['leaves_by_date']['2026-11-25']['id']);
        $this->assertSame('izin', $row['leaves_by_date']['2026-11-25']['type']);
        $this->assertSame('Izin', $row['leaves_by_date']['2026-11-25']['type_label']);
        $this->assertSame('Izin keperluan keluarga', $row['leaves_by_date']['2026-11-25']['notes']);
    }

    public function test_dashboard_summary_includes_today_leave_off_availability_kpi_and_status_filter(): void
    {
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $offManpower = Manpower::factory()->create(['name' => 'Agus Off', 'is_active' => true]);
        $idleManpower = Manpower::factory()->create(['name' => 'Budi Idle', 'is_active' => true]);

        $today = now()->toDateString();

        $leave = ManpowerLeave::query()->create([
            'manpower_id' => $offManpower->id,
            'leave_date' => $today,
            'type' => ManpowerLeaveType::Cuti,
            'notes' => 'Cuti hari ini',
            'created_by' => $supervisor->id,
        ]);

        $summaryResponse = $this->actingAs($supervisor)
            ->getJson(route('ajax.dashboard.summary'));

        $summaryResponse->assertOk()
            ->assertJsonPath('kpi.total_active_manpower', 2)
            ->assertJsonPath('kpi.off_manpower', 1)
            ->assertJsonPath('kpi.idle_manpower', 1);

        $cards = collect($summaryResponse->json('manpowers'));
        $offCard = $cards->firstWhere('id', $offManpower->id);
        $idleCard = $cards->firstWhere('id', $idleManpower->id);

        $this->assertNotNull($offCard);
        $this->assertSame('off', $offCard['availability']);
        $this->assertSame([
            'id' => $leave->id,
            'type' => 'cuti',
            'type_label' => 'Cuti',
            'notes' => 'Cuti hari ini',
        ], $offCard['today_leave']);

        $this->assertNotNull($idleCard);
        $this->assertSame('idle', $idleCard['availability']);
        $this->assertNull($idleCard['today_leave']);

        $filteredResponse = $this->actingAs($supervisor)
            ->getJson(route('ajax.dashboard.summary', ['status' => 'off']));

        $filteredResponse->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $offManpower->id)
            ->assertJsonPath('manpowers.0.availability', 'off');
    }

    public function test_generate_daily_fixed_tasks_skips_manpower_with_leave_on_execute_and_execute_range(): void
    {
        $manpowerOnLeave = Manpower::factory()->create(['is_active' => true]);
        $manpowerWorking = Manpower::factory()->create(['is_active' => true]);

        $leaveSchedule = FixedSchedule::factory()->create([
            'manpower_id' => $manpowerOnLeave->id,
            'frequency' => ScheduleFrequency::Daily,
            'is_active' => true,
        ]);

        $workingSchedule = FixedSchedule::factory()->create([
            'manpower_id' => $manpowerWorking->id,
            'frequency' => ScheduleFrequency::Daily,
            'is_active' => true,
        ]);

        ManpowerLeave::query()->create([
            'manpower_id' => $manpowerOnLeave->id,
            'leave_date' => '2026-11-27',
            'type' => ManpowerLeaveType::Off,
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        $singleResult = $action->execute(CarbonImmutable::parse('2026-11-27'));

        $this->assertSame(1, $singleResult['created_count']);
        $this->assertSame(1, $singleResult['skipped_count']);
        $this->assertFalse(
            Task::query()
                ->where('fixed_schedule_id', $leaveSchedule->id)
                ->whereDate('scheduled_date', '2026-11-27')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $workingSchedule->id)
                ->whereDate('scheduled_date', '2026-11-27')
                ->exists()
        );

        // Uji executeRange untuk 2 hari: 2026-11-28 (manpowerOnLeave izin) & 2026-11-29 (keduanya masuk)
        ManpowerLeave::query()->create([
            'manpower_id' => $manpowerOnLeave->id,
            'leave_date' => '2026-11-28',
            'type' => ManpowerLeaveType::Sakit,
        ]);

        $rangeResult = $action->executeRange(CarbonImmutable::parse('2026-11-28'), 2);

        $this->assertSame(3, $rangeResult['created_count']);
        $this->assertSame(1, $rangeResult['skipped_count']);

        $this->assertFalse(
            Task::query()
                ->where('fixed_schedule_id', $leaveSchedule->id)
                ->whereDate('scheduled_date', '2026-11-28')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $leaveSchedule->id)
                ->whereDate('scheduled_date', '2026-11-29')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $workingSchedule->id)
                ->whereDate('scheduled_date', '2026-11-28')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $workingSchedule->id)
                ->whereDate('scheduled_date', '2026-11-29')
                ->exists()
        );
    }

    public function test_creating_adhoc_task_for_manpower_on_leave_still_saves_task_with_warning(): void
    {
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $manpower = Manpower::factory()->create([
            'name' => 'Rudi Hartono',
            'is_active' => true,
        ]);

        ManpowerLeave::query()->create([
            'manpower_id' => $manpower->id,
            'leave_date' => '2026-11-30',
            'type' => ManpowerLeaveType::Izin,
            'notes' => 'Izin urusan keluarga',
        ]);

        $response = $this->actingAs($supervisor)
            ->postJson(route('ajax.tasks.adhoc'), [
                'manpower_id' => $manpower->id,
                'title' => 'Perbaikan Darurat AC',
                'estimated_minutes' => 30,
                'scheduled_date' => '2026-11-30',
                'scheduled_start_time' => '10:00',
            ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Tugas ad-hoc berhasil dibuat.')
            ->assertJsonPath('warning', 'Perhatian: Rudi Hartono sedang berstatus Izin pada tanggal tersebut.');

        $this->assertTrue(
            Task::query()
                ->where('manpower_id', $manpower->id)
                ->where('title', 'Perbaikan Darurat AC')
                ->whereDate('scheduled_date', '2026-11-30')
                ->exists()
        );
    }

    public function test_system_reset_database_clears_manpower_leaves_back_to_zero(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $manpower = Manpower::factory()->create();

        ManpowerLeave::query()->create([
            'manpower_id' => $manpower->id,
            'leave_date' => '2026-11-27',
            'type' => ManpowerLeaveType::Cuti,
            'created_by' => $admin->id,
        ]);

        $this->assertSame(1, ManpowerLeave::query()->count());

        $response = $this->actingAs($admin)->post(route('system.reset-database'), [
            'confirmation' => 'RESET',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertSame(0, ManpowerLeave::query()->count());
    }
}
