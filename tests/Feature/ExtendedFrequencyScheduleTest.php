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

class ExtendedFrequencyScheduleTest extends TestCase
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

    public function test_user_can_store_bimonthly_quarterly_and_yearly_schedules_in_date_mode(): void
    {
        $cases = [
            [
                'frequency' => ScheduleFrequency::Bimonthly->value,
                'title' => 'Servis AC 2 Bulanan',
                'month_of_year' => 1,
                'day_of_month' => 15,
            ],
            [
                'frequency' => ScheduleFrequency::Quarterly->value,
                'title' => 'Kalibrasi 3 Bulanan',
                'month_of_year' => 3,
                'day_of_month' => 20,
            ],
            [
                'frequency' => ScheduleFrequency::Semiannual->value,
                'title' => 'Maintenance 6 Bulanan',
                'month_of_year' => 1,
                'day_of_month' => 15,
            ],
            [
                'frequency' => ScheduleFrequency::Yearly->value,
                'title' => 'Audit Tahunan',
                'month_of_year' => 12,
                'day_of_month' => 1,
            ],
        ];

        foreach ($cases as $case) {
            $response = $this->actingAs($this->user)->post(route('fixed-schedules.store'), [
                'manpower_id' => $this->manpower->id,
                'title' => $case['title'],
                'frequency' => $case['frequency'],
                'monthly_mode' => 'date',
                'month_of_year' => $case['month_of_year'],
                'day_of_month' => $case['day_of_month'],
                'week_of_month' => 2,
                'day_of_week' => 3,
                'start_time' => '08:30',
                'estimated_minutes' => 60,
                'is_active' => '1',
            ]);

            $response->assertRedirect(route('fixed-schedules.index'));

            $this->assertDatabaseHas('fixed_schedules', [
                'manpower_id' => $this->manpower->id,
                'title' => $case['title'],
                'frequency' => $case['frequency'],
                'month_of_year' => $case['month_of_year'],
                'day_of_month' => $case['day_of_month'],
                'week_of_month' => null,
                'day_of_week' => null,
            ]);
        }
    }

    public function test_user_can_store_bimonthly_quarterly_and_yearly_schedules_in_weekday_mode(): void
    {
        $cases = [
            [
                'frequency' => ScheduleFrequency::Bimonthly->value,
                'title' => 'Pembersihan 2 Bulanan Senin Ke-1',
                'month_of_year' => 2,
                'week_of_month' => 1,
                'day_of_week' => 1,
            ],
            [
                'frequency' => ScheduleFrequency::Quarterly->value,
                'title' => 'Evaluasi 3 Bulanan Jumat Terakhir',
                'month_of_year' => 1,
                'week_of_month' => 5,
                'day_of_week' => 5,
            ],
            [
                'frequency' => ScheduleFrequency::Semiannual->value,
                'title' => 'Audit Internal 6 Bulanan Senin Ke-1',
                'month_of_year' => 2,
                'week_of_month' => 1,
                'day_of_week' => 1,
            ],
            [
                'frequency' => ScheduleFrequency::Yearly->value,
                'title' => 'General Checkup Tahunan Rabu Ke-2',
                'month_of_year' => 11,
                'week_of_month' => 2,
                'day_of_week' => 3,
            ],
        ];

        foreach ($cases as $case) {
            $response = $this->actingAs($this->user)->post(route('fixed-schedules.store'), [
                'manpower_id' => $this->manpower->id,
                'title' => $case['title'],
                'frequency' => $case['frequency'],
                'monthly_mode' => 'weekday',
                'month_of_year' => $case['month_of_year'],
                'week_of_month' => $case['week_of_month'],
                'day_of_week' => $case['day_of_week'],
                'day_of_month' => 15,
                'start_time' => '09:00',
                'estimated_minutes' => 90,
                'is_active' => '1',
            ]);

            $response->assertRedirect(route('fixed-schedules.index'));

            $this->assertDatabaseHas('fixed_schedules', [
                'manpower_id' => $this->manpower->id,
                'title' => $case['title'],
                'frequency' => $case['frequency'],
                'month_of_year' => $case['month_of_year'],
                'week_of_month' => $case['week_of_month'],
                'day_of_week' => $case['day_of_week'],
                'day_of_month' => null,
            ]);
        }
    }

    public function test_user_can_update_extended_frequency_schedules_between_date_and_weekday_modes(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Jadwal Awal 2 Bulanan',
            'frequency' => ScheduleFrequency::Bimonthly,
            'month_of_year' => 1,
            'day_of_month' => 15,
            'week_of_month' => null,
            'day_of_week' => null,
        ]);

        // Update ke quarterly mode weekday
        $this->actingAs($this->user)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Jadwal Diubah ke 3 Bulanan Weekday',
                'frequency' => ScheduleFrequency::Quarterly->value,
                'monthly_mode' => 'weekday',
                'month_of_year' => 4,
                'week_of_month' => 1,
                'day_of_week' => 1,
                'start_time' => '10:00',
                'estimated_minutes' => 45,
                'is_active' => '1',
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'id' => $schedule->id,
            'title' => 'Jadwal Diubah ke 3 Bulanan Weekday',
            'frequency' => ScheduleFrequency::Quarterly->value,
            'month_of_year' => 4,
            'week_of_month' => 1,
            'day_of_week' => 1,
            'day_of_month' => null,
        ]);

        // Update ke yearly mode date
        $this->actingAs($this->user)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Jadwal Diubah ke Tahunan Date',
                'frequency' => ScheduleFrequency::Yearly->value,
                'monthly_mode' => 'date',
                'month_of_year' => 12,
                'day_of_month' => 1,
                'start_time' => '13:30',
                'estimated_minutes' => 120,
                'is_active' => '1',
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'id' => $schedule->id,
            'title' => 'Jadwal Diubah ke Tahunan Date',
            'frequency' => ScheduleFrequency::Yearly->value,
            'month_of_year' => 12,
            'day_of_month' => 1,
            'week_of_month' => null,
            'day_of_week' => null,
        ]);

        // Update ke semiannual mode weekday
        $this->actingAs($this->user)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Jadwal Diubah ke 6 Bulanan Weekday',
                'frequency' => ScheduleFrequency::Semiannual->value,
                'monthly_mode' => 'weekday',
                'month_of_year' => 6,
                'week_of_month' => 2,
                'day_of_week' => 4,
                'start_time' => '14:00',
                'estimated_minutes' => 90,
                'is_active' => '1',
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'id' => $schedule->id,
            'title' => 'Jadwal Diubah ke 6 Bulanan Weekday',
            'frequency' => ScheduleFrequency::Semiannual->value,
            'month_of_year' => 6,
            'week_of_month' => 2,
            'day_of_week' => 4,
            'day_of_month' => null,
        ]);

        // Update ke semiannual mode date
        $this->actingAs($this->user)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Jadwal Diubah ke 6 Bulanan Date',
                'frequency' => ScheduleFrequency::Semiannual->value,
                'monthly_mode' => 'date',
                'month_of_year' => 1,
                'day_of_month' => 15,
                'start_time' => '15:00',
                'estimated_minutes' => 60,
                'is_active' => '1',
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'id' => $schedule->id,
            'title' => 'Jadwal Diubah ke 6 Bulanan Date',
            'frequency' => ScheduleFrequency::Semiannual->value,
            'month_of_year' => 1,
            'day_of_month' => 15,
            'week_of_month' => null,
            'day_of_week' => null,
        ]);
    }

    public function test_validation_fails_when_extended_frequency_is_missing_or_has_out_of_range_month_of_year(): void
    {
        $frequencies = [
            ScheduleFrequency::Bimonthly->value,
            ScheduleFrequency::Quarterly->value,
            ScheduleFrequency::Semiannual->value,
            ScheduleFrequency::Yearly->value,
        ];

        $existingSchedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'frequency' => ScheduleFrequency::Monthly,
            'day_of_month' => 10,
        ]);

        foreach ($frequencies as $frequency) {
            $basePayload = [
                'manpower_id' => $this->manpower->id,
                'title' => 'Jadwal Invalid '.$frequency,
                'frequency' => $frequency,
                'monthly_mode' => 'date',
                'day_of_month' => 15,
                'start_time' => '08:00',
                'estimated_minutes' => 30,
                'is_active' => '1',
            ];

            // Store tanpa month_of_year
            $this->actingAs($this->user)
                ->postJson(route('fixed-schedules.store'), $basePayload)
                ->assertStatus(422)
                ->assertJsonValidationErrors(['month_of_year']);

            // Store dengan month_of_year di luar 1..12 (0 dan 13)
            foreach ([0, 13] as $invalidMonth) {
                $this->actingAs($this->user)
                    ->postJson(route('fixed-schedules.store'), array_merge($basePayload, [
                        'month_of_year' => $invalidMonth,
                    ]))
                    ->assertStatus(422)
                    ->assertJsonValidationErrors(['month_of_year']);
            }

            // Update tanpa month_of_year & di luar 1..12
            $this->actingAs($this->user)
                ->putJson(route('fixed-schedules.update', $existingSchedule), $basePayload)
                ->assertStatus(422)
                ->assertJsonValidationErrors(['month_of_year']);

            $this->actingAs($this->user)
                ->putJson(route('fixed-schedules.update', $existingSchedule), array_merge($basePayload, [
                    'month_of_year' => 13,
                ]))
                ->assertStatus(422)
                ->assertJsonValidationErrors(['month_of_year']);
        }
    }

    public function test_generate_daily_tasks_for_bimonthly_schedule(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Inspeksi 2 Bulanan Tanggal 15',
            'frequency' => ScheduleFrequency::Bimonthly,
            'month_of_year' => 1,
            'day_of_month' => 15,
            'week_of_month' => null,
            'day_of_week' => null,
            'is_active' => true,
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        // 2026-01-15 (bulan 1, selisih 0 % 2 == 0) -> ter-generate
        $janResult = $action->execute(CarbonImmutable::parse('2026-01-15'));
        $this->assertSame([
            'date' => '2026-01-15',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $janResult);

        // 2026-02-15 (bulan 2, selisih 1 % 2 != 0) -> TIDAK ter-generate
        $febResult = $action->execute(CarbonImmutable::parse('2026-02-15'));
        $this->assertSame([
            'date' => '2026-02-15',
            'created_count' => 0,
            'skipped_count' => 0,
        ], $febResult);

        // 2026-03-15 (bulan 3, selisih 2 % 2 == 0) -> ter-generate
        $marResult = $action->execute(CarbonImmutable::parse('2026-03-15'));
        $this->assertSame([
            'date' => '2026-03-15',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $marResult);

        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-01-15')
                ->exists()
        );
        $this->assertFalse(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-02-15')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-03-15')
                ->exists()
        );
        $this->assertSame(2, Task::query()->where('fixed_schedule_id', $schedule->id)->count());
    }

    public function test_generate_daily_tasks_for_quarterly_weekday_schedule(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Review 3 Bulanan Senin Minggu Ke-1',
            'frequency' => ScheduleFrequency::Quarterly,
            'month_of_year' => 1,
            'week_of_month' => 1,
            'day_of_week' => 1,
            'day_of_month' => null,
            'is_active' => true,
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        // 2026-01-05 (Senin minggu ke-1 Januari 2026) -> ter-generate
        $janResult = $action->execute(CarbonImmutable::parse('2026-01-05'));
        $this->assertSame([
            'date' => '2026-01-05',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $janResult);

        // 2026-02-02 (Senin minggu ke-1 Februari 2026) -> TIDAK ter-generate
        $febResult = $action->execute(CarbonImmutable::parse('2026-02-02'));
        $this->assertSame([
            'date' => '2026-02-02',
            'created_count' => 0,
            'skipped_count' => 0,
        ], $febResult);

        // 2026-03-02 (Senin minggu ke-1 Maret 2026) -> TIDAK ter-generate
        $marResult = $action->execute(CarbonImmutable::parse('2026-03-02'));
        $this->assertSame([
            'date' => '2026-03-02',
            'created_count' => 0,
            'skipped_count' => 0,
        ], $marResult);

        // 2026-04-06 (Senin minggu ke-1 April 2026) -> ter-generate
        $aprResult = $action->execute(CarbonImmutable::parse('2026-04-06'));
        $this->assertSame([
            'date' => '2026-04-06',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $aprResult);

        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-01-05')
                ->exists()
        );
        $this->assertFalse(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-02-02')
                ->exists()
        );
        $this->assertFalse(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-03-02')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-04-06')
                ->exists()
        );
        $this->assertSame(2, Task::query()->where('fixed_schedule_id', $schedule->id)->count());
    }

    public function test_generate_daily_tasks_for_yearly_schedule(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Audit Tahunan 1 Desember',
            'frequency' => ScheduleFrequency::Yearly,
            'month_of_year' => 12,
            'day_of_month' => 1,
            'week_of_month' => null,
            'day_of_week' => null,
            'is_active' => true,
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        // 2026-11-01 -> TIDAK ter-generate
        $novResult = $action->execute(CarbonImmutable::parse('2026-11-01'));
        $this->assertSame([
            'date' => '2026-11-01',
            'created_count' => 0,
            'skipped_count' => 0,
        ], $novResult);

        // 2026-12-01 -> ter-generate
        $decResult = $action->execute(CarbonImmutable::parse('2026-12-01'));
        $this->assertSame([
            'date' => '2026-12-01',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $decResult);

        $this->assertFalse(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-11-01')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-12-01')
                ->exists()
        );
        $this->assertSame(1, Task::query()->where('fixed_schedule_id', $schedule->id)->count());
    }

    public function test_generate_daily_tasks_for_semiannual_schedule(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Maintenance 6 Bulanan Tanggal 15',
            'frequency' => ScheduleFrequency::Semiannual,
            'month_of_year' => 1,
            'day_of_month' => 15,
            'week_of_month' => null,
            'day_of_week' => null,
            'is_active' => true,
        ]);

        $action = app(GenerateDailyFixedTasksAction::class);

        // 2026-01-15 (bulan 1, selisih 0 % 6 == 0) -> ter-generate
        $janResult = $action->execute(CarbonImmutable::parse('2026-01-15'));
        $this->assertSame([
            'date' => '2026-01-15',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $janResult);

        // 2026-04-15 (bulan 4, selisih 3 % 6 != 0) -> TIDAK ter-generate
        $aprResult = $action->execute(CarbonImmutable::parse('2026-04-15'));
        $this->assertSame([
            'date' => '2026-04-15',
            'created_count' => 0,
            'skipped_count' => 0,
        ], $aprResult);

        // 2026-07-15 (bulan 7, selisih 6 % 6 == 0) -> ter-generate
        $julResult = $action->execute(CarbonImmutable::parse('2026-07-15'));
        $this->assertSame([
            'date' => '2026-07-15',
            'created_count' => 1,
            'skipped_count' => 0,
        ], $julResult);

        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-01-15')
                ->exists()
        );
        $this->assertFalse(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-04-15')
                ->exists()
        );
        $this->assertTrue(
            Task::query()
                ->where('fixed_schedule_id', $schedule->id)
                ->whereDate('scheduled_date', '2026-07-15')
                ->exists()
        );
        $this->assertSame(2, Task::query()->where('fixed_schedule_id', $schedule->id)->count());
    }
}
