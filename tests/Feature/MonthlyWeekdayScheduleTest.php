<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use App\Enums\ScheduleFrequency;
use App\Models\FixedSchedule;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyWeekdayScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Manpower $manpower;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->manpower = Manpower::factory()->create(['is_active' => true]);
    }

    public function test_user_can_store_monthly_schedule_with_weekday_mode(): void
    {
        $response = $this->actingAs($this->user)->post(route('fixed-schedules.store'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Audit Bulanan Senin Pertama',
            'frequency' => ScheduleFrequency::Monthly->value,
            'monthly_mode' => 'weekday',
            'week_of_month' => 1,
            'day_of_week' => 1,
            'day_of_month' => 15,
            'start_time' => '08:30',
            'estimated_minutes' => 60,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'manpower_id' => $this->manpower->id,
            'title' => 'Audit Bulanan Senin Pertama',
            'frequency' => ScheduleFrequency::Monthly->value,
            'week_of_month' => 1,
            'day_of_week' => 1,
            'day_of_month' => null,
        ]);
    }

    public function test_user_can_update_monthly_schedule_to_weekday_mode_and_back_to_date_mode(): void
    {
        $schedule = FixedSchedule::factory()->monthly(10)->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Jadwal Bulanan Awal',
        ]);

        $this->actingAs($this->user)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Jadwal Bulanan Minggu Terakhir',
                'frequency' => ScheduleFrequency::Monthly->value,
                'monthly_mode' => 'weekday',
                'week_of_month' => 5,
                'day_of_week' => 5,
                'start_time' => '14:00',
                'estimated_minutes' => 45,
                'is_active' => '1',
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'id' => $schedule->id,
            'title' => 'Jadwal Bulanan Minggu Terakhir',
            'frequency' => ScheduleFrequency::Monthly->value,
            'week_of_month' => 5,
            'day_of_week' => 5,
            'day_of_month' => null,
        ]);

        $this->actingAs($this->user)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Jadwal Bulanan Tanggal 20',
                'frequency' => ScheduleFrequency::Monthly->value,
                'monthly_mode' => 'date',
                'day_of_month' => 20,
                'start_time' => '14:00',
                'estimated_minutes' => 45,
                'is_active' => '1',
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'id' => $schedule->id,
            'title' => 'Jadwal Bulanan Tanggal 20',
            'frequency' => ScheduleFrequency::Monthly->value,
            'day_of_month' => 20,
            'week_of_month' => null,
            'day_of_week' => null,
        ]);
    }

    public function test_user_can_store_monthly_schedule_with_date_mode_and_clears_weekday_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('fixed-schedules.store'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Inspeksi Tanggal 15',
            'frequency' => ScheduleFrequency::Monthly->value,
            'monthly_mode' => 'date',
            'day_of_month' => 15,
            'week_of_month' => 2,
            'day_of_week' => 3,
            'start_time' => '10:00',
            'estimated_minutes' => 90,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'manpower_id' => $this->manpower->id,
            'title' => 'Inspeksi Tanggal 15',
            'frequency' => ScheduleFrequency::Monthly->value,
            'day_of_month' => 15,
            'week_of_month' => null,
            'day_of_week' => null,
        ]);
    }

    public function test_validation_fails_when_monthly_weekday_mode_is_missing_week_or_day(): void
    {
        $basePayload = [
            'manpower_id' => $this->manpower->id,
            'title' => 'Jadwal Invalid',
            'frequency' => ScheduleFrequency::Monthly->value,
            'monthly_mode' => 'weekday',
            'start_time' => '08:00',
            'estimated_minutes' => 30,
            'is_active' => '1',
        ];

        // Tanpa week_of_month dan day_of_week (JSON -> 422)
        $this->actingAs($this->user)
            ->postJson(route('fixed-schedules.store'), $basePayload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['week_of_month', 'day_of_week']);

        // Tanpa week_of_month saja (Web -> session error)
        $this->actingAs($this->user)
            ->post(route('fixed-schedules.store'), array_merge($basePayload, [
                'day_of_week' => 1,
            ]))
            ->assertSessionHasErrors(['week_of_month']);

        // Tanpa day_of_week saja (Web -> session error)
        $this->actingAs($this->user)
            ->post(route('fixed-schedules.store'), array_merge($basePayload, [
                'week_of_month' => 1,
            ]))
            ->assertSessionHasErrors(['day_of_week']);
    }

    public function test_generate_daily_tasks_for_first_monday_of_month(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Senin Minggu Ke-1',
            'frequency' => ScheduleFrequency::Monthly,
            'week_of_month' => 1,
            'day_of_week' => 1,
            'day_of_month' => null,
            'is_active' => true,
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        // 2026-11-02 adalah Senin minggu ke-1 November 2026 -> harus ter-generate
        $firstMondayResult = $action->execute(CarbonImmutable::parse('2026-11-02'));
        $this->assertSame([
            'date' => '2026-11-02',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $firstMondayResult);

        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-11-02')
                ->exists()
        );

        // 2026-11-09 adalah Senin minggu ke-2 November 2026 -> TIDAK boleh ter-generate
        $secondMondayResult = $action->execute(CarbonImmutable::parse('2026-11-09'));
        $this->assertSame([
            'date' => '2026-11-09',
            'created_count' => 0,
            'skipped_count' => 0,
        ], $secondMondayResult);

        $this->assertSame(1, Task::query()->where('fixed_schedule_id', $schedule->id)->count());
    }

    public function test_generate_daily_tasks_for_last_monday_of_month(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Senin Minggu Terakhir',
            'frequency' => ScheduleFrequency::Monthly,
            'week_of_month' => 5,
            'day_of_week' => 1,
            'day_of_month' => null,
            'is_active' => true,
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        // 2026-11-23 adalah Senin ke-4 (bukan Senin terakhir) -> TIDAK boleh ter-generate
        $fourthMondayResult = $action->execute(CarbonImmutable::parse('2026-11-23'));
        $this->assertSame([
            'date' => '2026-11-23',
            'created_count' => 0,
            'skipped_count' => 0,
        ], $fourthMondayResult);

        // 2026-11-30 adalah Senin terakhir di November 2026 -> harus ter-generate
        $lastMondayResult = $action->execute(CarbonImmutable::parse('2026-11-30'));
        $this->assertSame([
            'date' => '2026-11-30',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $lastMondayResult);

        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-11-30')
                ->exists()
        );
        $this->assertSame(1, Task::query()->where('fixed_schedule_id', $schedule->id)->count());
    }
}
