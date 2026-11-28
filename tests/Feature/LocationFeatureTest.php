<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ScheduleFrequency;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\FixedSchedule;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    public function test_default_locations_are_seeded_by_migration(): void
    {
        $expectedLocations = [
            'Pabrik Deltamas',
            'Pabrik Delta Silicon',
            'Pabrik Citarik',
            'Gudang MBJ',
            'Rumah Ambrosia Simpruk',
        ];

        $this->assertSame(5, Location::query()->count());

        foreach ($expectedLocations as $name) {
            $this->assertDatabaseHas('locations', [
                'name' => $name,
                'is_active' => true,
            ]);
        }
    }

    public function test_fixed_schedule_stores_location_and_generate_today_inherits_location_id(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);
        $location = Location::query()->where('name', 'Pabrik Deltamas')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('fixed-schedules.store'), [
                'manpower_id' => $manpower->id,
                'location_id' => $location->id,
                'title' => 'Inspeksi Panel Utama',
                'description' => 'Cek tegangan dan suhu panel',
                'frequency' => ScheduleFrequency::Daily->value,
                'start_time' => '08:00',
                'estimated_minutes' => 30,
                'is_active' => true,
            ])
            ->assertRedirect(route('fixed-schedules.index'));

        $schedule = FixedSchedule::query()->where('title', 'Inspeksi Panel Utama')->firstOrFail();
        $this->assertSame($location->id, $schedule->location_id);

        $this->actingAs($this->admin)
            ->postJson(route('ajax.schedules.generate-today'))
            ->assertOk()
            ->assertJsonPath('created_count', 1);

        $this->assertDatabaseHas('tasks', [
            'fixed_schedule_id' => $schedule->id,
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
            'title' => 'Inspeksi Panel Utama',
        ]);
    }

    public function test_ajax_store_adhoc_task_returns_location_id_and_location_name(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);
        $location = Location::query()->where('name', 'Pabrik Delta Silicon')->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->postJson(route('ajax.tasks.adhoc'), [
                'manpower_id' => $manpower->id,
                'location_id' => $location->id,
                'title' => 'Perbaikan Lampu Gudang',
                'estimated_minutes' => 45,
            ]);

        $response->assertCreated()
            ->assertJsonPath('task.location_id', $location->id)
            ->assertJsonPath('task.location_name', 'Pabrik Delta Silicon');

        $this->assertDatabaseHas('tasks', [
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
            'title' => 'Perbaikan Lampu Gudang',
        ]);
    }

    public function test_matrix_endpoints_store_update_and_filter_tasks_by_location(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);
        $loc1 = Location::query()->where('name', 'Pabrik Citarik')->firstOrFail();
        $loc2 = Location::query()->where('name', 'Gudang MBJ')->firstOrFail();
        $date = now()->toDateString();

        // Store matrix task with location_id
        $storeResponse = $this->actingAs($this->admin)
            ->postJson(route('ajax.fixed-schedules.matrix.tasks.store'), [
                'manpower_id' => $manpower->id,
                'location_id' => $loc1->id,
                'scheduled_date' => $date,
                'title' => 'Pembersihan Area Produksi',
                'scheduled_start_time' => '09:00',
                'estimated_minutes' => 60,
            ]);

        $storeResponse->assertCreated()
            ->assertJsonPath('task.location_id', $loc1->id)
            ->assertJsonPath('task.location_name', 'Pabrik Citarik');

        $taskId = $storeResponse->json('task.id');

        // Update matrix task location_id
        $updateResponse = $this->actingAs($this->admin)
            ->patchJson(route('ajax.fixed-schedules.matrix.tasks.update', $taskId), [
                'location_id' => $loc2->id,
            ]);

        $updateResponse->assertOk()
            ->assertJsonPath('task.location_id', $loc2->id)
            ->assertJsonPath('task.location_name', 'Gudang MBJ');

        $this->assertDatabaseHas('tasks', [
            'id' => $taskId,
            'location_id' => $loc2->id,
        ]);

        // Create another task at loc1 on the same date
        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $loc1->id,
            'title' => 'Tugas Citarik',
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Pending,
            'scheduled_date' => $date,
        ]);

        // Filter matrix data by loc2 -> only updated task returned
        $filterLoc2 = $this->actingAs($this->admin)
            ->getJson(route('ajax.fixed-schedules.matrix.data', [
                'start_date' => $date,
                'days' => 1,
                'location_id' => $loc2->id,
            ]));

        $filterLoc2->assertOk()
            ->assertJsonCount(1, "manpowers.0.tasks_by_date.{$date}")
            ->assertJsonPath("manpowers.0.tasks_by_date.{$date}.0.id", $taskId)
            ->assertJsonPath("manpowers.0.tasks_by_date.{$date}.0.location_id", $loc2->id)
            ->assertJsonPath("manpowers.0.tasks_by_date.{$date}.0.location_name", 'Gudang MBJ');

        // Filter matrix data by loc1 -> only Tugas Citarik returned
        $filterLoc1 = $this->actingAs($this->admin)
            ->getJson(route('ajax.fixed-schedules.matrix.data', [
                'start_date' => $date,
                'days' => 1,
                'location_id' => $loc1->id,
            ]));

        $filterLoc1->assertOk()
            ->assertJsonCount(1, "manpowers.0.tasks_by_date.{$date}")
            ->assertJsonPath("manpowers.0.tasks_by_date.{$date}.0.title", 'Tugas Citarik')
            ->assertJsonPath("manpowers.0.tasks_by_date.{$date}.0.location_id", $loc1->id);
    }

    public function test_dashboard_summary_filters_by_location_and_includes_location_fields_on_tasks(): void
    {
        $loc1 = Location::query()->where('name', 'Pabrik Deltamas')->firstOrFail();
        $loc2 = Location::query()->where('name', 'Rumah Ambrosia Simpruk')->firstOrFail();

        $manpowerActive = Manpower::factory()->create(['name' => 'Teknisi Deltamas', 'is_active' => true]);
        $manpowerPending = Manpower::factory()->create(['name' => 'Teknisi Simpruk', 'is_active' => true]);
        Manpower::factory()->create(['name' => 'Teknisi Idle', 'is_active' => true]);

        $today = now()->toDateString();

        Task::factory()->create([
            'manpower_id' => $manpowerActive->id,
            'location_id' => $loc1->id,
            'title' => 'Servis Mesin Deltamas',
            'status' => TaskStatus::InProgress,
            'started_at' => now()->subMinutes(10),
            'target_finish_at' => now()->addMinutes(20),
            'scheduled_date' => $today,
        ]);

        Task::factory()->create([
            'manpower_id' => $manpowerPending->id,
            'location_id' => $loc2->id,
            'title' => 'Perawatan Taman Simpruk',
            'status' => TaskStatus::Pending,
            'scheduled_date' => $today,
        ]);

        // Filter by loc1 -> only manpowerActive returned with active_task location info
        $this->actingAs($this->admin)
            ->getJson(route('ajax.dashboard.summary', ['location_id' => $loc1->id]))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $manpowerActive->id)
            ->assertJsonPath('manpowers.0.active_task.location_id', $loc1->id)
            ->assertJsonPath('manpowers.0.active_task.location_name', 'Pabrik Deltamas');

        // Filter by loc2 -> only manpowerPending returned with pending_tasks location info
        $this->actingAs($this->admin)
            ->getJson(route('ajax.dashboard.summary', ['location_id' => $loc2->id]))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $manpowerPending->id)
            ->assertJsonPath('manpowers.0.pending_tasks.0.location_id', $loc2->id)
            ->assertJsonPath('manpowers.0.pending_tasks.0.location_name', 'Rumah Ambrosia Simpruk');
    }

    public function test_system_reset_preserves_default_locations(): void
    {
        $location = Location::query()->where('name', 'Pabrik Deltamas')->firstOrFail();
        $manpower = Manpower::factory()->create();
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
        ]);
        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
            'fixed_schedule_id' => $schedule->id,
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('system.reset-database'), [
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(0, Task::query()->count());
        $this->assertSame(0, FixedSchedule::withTrashed()->count());
        $this->assertSame(0, Manpower::withTrashed()->count());
        $this->assertSame(5, Location::query()->count());
    }
}
