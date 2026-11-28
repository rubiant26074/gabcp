<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_dashboard_page_renders_with_initial_payload(): void
    {
        $manpower = Manpower::factory()->create([
            'name' => 'Rahmat Hidayat',
            'code' => 'GA-501',
            'division' => 'Teknisi Listrik',
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Monitoring Manpower')
            ->assertSee($manpower->name);
    }

    public function test_ajax_dashboard_summary_filters_by_division_status_and_search(): void
    {
        $busyManpower = Manpower::factory()->create([
            'name' => 'Budi Teknisi',
            'code' => 'GA-001',
            'division' => 'Teknisi Listrik',
            'is_active' => true,
        ]);

        $overdueManpower = Manpower::factory()->create([
            'name' => 'Agus AC',
            'code' => 'GA-002',
            'division' => 'Teknisi AC',
            'is_active' => true,
        ]);

        $idleManpower = Manpower::factory()->create([
            'name' => 'Siti Kebersihan',
            'code' => 'GA-003',
            'division' => 'Kebersihan',
            'is_active' => true,
        ]);

        // Task aktif normal (belum overdue)
        Task::factory()->create([
            'manpower_id' => $busyManpower->id,
            'title' => 'Perbaikan Panel',
            'status' => TaskStatus::InProgress,
            'started_at' => now()->subMinutes(5),
            'target_finish_at' => now()->addMinutes(25),
            'scheduled_date' => now()->toDateString(),
        ]);

        // Task aktif overdue
        Task::factory()->create([
            'manpower_id' => $overdueManpower->id,
            'title' => 'Servis Chiller',
            'status' => TaskStatus::InProgress,
            'started_at' => now()->subMinutes(60),
            'target_finish_at' => now()->subMinutes(10),
            'scheduled_date' => now()->toDateString(),
        ]);

        // Tanpa filter: semua 3 manpower tampil, KPI akurat
        $this->actingAs($this->user)
            ->getJson(route('ajax.dashboard.summary'))
            ->assertOk()
            ->assertJsonPath('kpi.total_active_manpower', 3)
            ->assertJsonPath('kpi.busy_manpower', 2)
            ->assertJsonPath('kpi.idle_manpower', 1)
            ->assertJsonPath('kpi.tasks_overdue', 1)
            ->assertJsonCount(3, 'manpowers');

        // Filter status=busy -> 2 manpower (Budi & Agus)
        $this->actingAs($this->user)
            ->getJson(route('ajax.dashboard.summary', ['status' => 'busy']))
            ->assertOk()
            ->assertJsonCount(2, 'manpowers');

        // Filter status=idle -> 1 manpower (Siti)
        $this->actingAs($this->user)
            ->getJson(route('ajax.dashboard.summary', ['status' => 'idle']))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $idleManpower->id);

        // Filter status=overdue -> 1 manpower (Agus)
        $this->actingAs($this->user)
            ->getJson(route('ajax.dashboard.summary', ['status' => 'overdue']))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $overdueManpower->id);

        // Filter division
        $this->actingAs($this->user)
            ->getJson(route('ajax.dashboard.summary', ['division' => 'Teknisi Listrik']))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $busyManpower->id);

        // Filter search
        $this->actingAs($this->user)
            ->getJson(route('ajax.dashboard.summary', ['search' => 'Chiller']))
            ->assertOk()
            ->assertJsonCount(1, 'manpowers')
            ->assertJsonPath('manpowers.0.id', $overdueManpower->id);
    }
}
