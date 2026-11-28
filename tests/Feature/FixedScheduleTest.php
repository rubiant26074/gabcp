<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ScheduleFrequency;
use App\Models\FixedSchedule;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixedScheduleTest extends TestCase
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

    public function test_fixed_schedule_index_and_create_page_render_properly(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Cek Panel Pagi',
        ]);

        $this->actingAs($this->user)
            ->get(route('fixed-schedules.index'))
            ->assertOk()
            ->assertSee($schedule->title);

        $this->actingAs($this->user)
            ->get(route('fixed-schedules.create'))
            ->assertOk()
            ->assertSee('Tambah Jadwal Tetap');
    }

    public function test_user_can_create_daily_weekly_and_monthly_fixed_schedules(): void
    {
        $this->actingAs($this->user)->post(route('fixed-schedules.store'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Inspeksi Harian',
            'frequency' => ScheduleFrequency::Daily->value,
            'start_time' => '08:00',
            'estimated_minutes' => 30,
            'is_active' => '1',
        ])->assertRedirect(route('fixed-schedules.index'));

        $this->actingAs($this->user)->post(route('fixed-schedules.store'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Inspeksi Mingguan',
            'frequency' => ScheduleFrequency::Weekly->value,
            'day_of_week' => 3,
            'start_time' => '09:30',
            'estimated_minutes' => 60,
            'is_active' => '1',
        ])->assertRedirect(route('fixed-schedules.index'));

        $this->actingAs($this->user)->post(route('fixed-schedules.store'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Inspeksi Bulanan',
            'frequency' => ScheduleFrequency::Monthly->value,
            'day_of_month' => 15,
            'start_time' => '10:00',
            'estimated_minutes' => 90,
            'is_active' => '1',
        ])->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'title' => 'Inspeksi Harian',
            'frequency' => 'daily',
            'day_of_week' => null,
            'day_of_month' => null,
        ]);

        $this->assertDatabaseHas('fixed_schedules', [
            'title' => 'Inspeksi Mingguan',
            'frequency' => 'weekly',
            'day_of_week' => 3,
            'day_of_month' => null,
        ]);

        $this->assertDatabaseHas('fixed_schedules', [
            'title' => 'Inspeksi Bulanan',
            'frequency' => 'monthly',
            'day_of_week' => null,
            'day_of_month' => 15,
        ]);
    }

    public function test_user_can_edit_update_and_delete_fixed_schedule(): void
    {
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Judul Awal',
            'frequency' => ScheduleFrequency::Daily,
            'start_time' => '08:00:00',
            'estimated_minutes' => 30,
        ]);

        $this->actingAs($this->user)
            ->get(route('fixed-schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('Judul Awal');

        $this->actingAs($this->user)
            ->put(route('fixed-schedules.update', $schedule), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Judul Diubah',
                'frequency' => ScheduleFrequency::Weekly->value,
                'day_of_week' => 5,
                'start_time' => '13:00',
                'estimated_minutes' => 45,
                'is_active' => '1',
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertDatabaseHas('fixed_schedules', [
            'id' => $schedule->id,
            'title' => 'Judul Diubah',
            'frequency' => 'weekly',
            'day_of_week' => 5,
            'estimated_minutes' => 45,
        ]);

        $this->actingAs($this->user)
            ->delete(route('fixed-schedules.destroy', $schedule))
            ->assertRedirect(route('fixed-schedules.index'));

        $this->assertSoftDeleted('fixed_schedules', ['id' => $schedule->id]);
    }

    public function test_generate_today_schedules_endpoint_is_idempotent(): void
    {
        $now = now();
        $todayIsoWeekday = $now->dayOfWeekIso;
        $todayDayOfMonth = $now->day;

        // Daily aktif -> harus ter-generate
        FixedSchedule::factory()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Rutinitas Harian',
            'frequency' => ScheduleFrequency::Daily,
            'is_active' => true,
        ]);

        // Weekly sesuai hari ini -> harus ter-generate
        FixedSchedule::factory()->weekly($todayIsoWeekday)->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Rutinitas Mingguan Hari Ini',
            'is_active' => true,
        ]);

        // Monthly sesuai tanggal hari ini -> harus ter-generate
        FixedSchedule::factory()->monthly($todayDayOfMonth)->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Rutinitas Bulanan Hari Ini',
            'is_active' => true,
        ]);

        // Inactive -> tidak boleh ter-generate
        FixedSchedule::factory()->inactive()->create([
            'manpower_id' => $this->manpower->id,
            'title' => 'Rutinitas Nonaktif',
            'frequency' => ScheduleFrequency::Daily,
        ]);

        // Panggilan pertama: membuat 3 task
        $firstResponse = $this->actingAs($this->user)
            ->postJson(route('ajax.schedules.generate-today'));

        $firstResponse->assertOk()
            ->assertJson([
                'date' => $now->toDateString(),
                'created_count' => 3,
                'skipped_count' => 0,
            ]);

        $this->assertSame(3, Task::query()->count());

        // Panggilan kedua: idempoten, tidak membuat duplikat
        $secondResponse = $this->actingAs($this->user)
            ->postJson(route('ajax.schedules.generate-today'));

        $secondResponse->assertOk()
            ->assertJson([
                'date' => $now->toDateString(),
                'created_count' => 0,
                'skipped_count' => 3,
            ]);

        $this->assertSame(3, Task::query()->count());
    }
}
