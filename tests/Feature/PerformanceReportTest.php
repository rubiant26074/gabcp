<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $this->manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
    }

    public function test_guest_is_redirected_to_login_for_report_routes(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.export'))->assertRedirect(route('login'));
    }

    public function test_manpower_receives_forbidden_for_report_and_export_routes(): void
    {
        $this->actingAs($this->manpowerUser)
            ->get(route('reports.index'))
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->get(route('reports.export'))
            ->assertForbidden();
    }

    public function test_admin_and_supervisor_can_access_reports_with_filters(): void
    {
        $manpowerA = Manpower::factory()->create(['name' => 'Andi Teknisi']);
        $manpowerB = Manpower::factory()->create(['name' => 'Budi Teknisi']);
        $locationA = Location::query()->where('name', 'Pabrik Deltamas')->firstOrFail();
        $locationB = Location::query()->where('name', 'Gudang MBJ')->firstOrFail();

        Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'location_id' => $locationA->id,
            'title' => 'Tugas Masuk Filter',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-10',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-10 08:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-10 08:30:00'),
            'submitted_at' => Carbon::parse('2026-11-10 08:25:00'),
            'completed_at' => Carbon::parse('2026-11-10 08:28:00'),
        ]);

        // Tugas di luar filter (tanggal, manpower, dan lokasi berbeda)
        Task::factory()->create([
            'manpower_id' => $manpowerB->id,
            'location_id' => $locationB->id,
            'title' => 'Tugas Di Luar Filter',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-10-05',
            'estimated_minutes' => 45,
            'started_at' => Carbon::parse('2026-10-05 09:00:00'),
            'target_finish_at' => Carbon::parse('2026-10-05 09:45:00'),
            'submitted_at' => Carbon::parse('2026-10-05 09:40:00'),
            'completed_at' => Carbon::parse('2026-10-05 09:42:00'),
        ]);

        $query = [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'manpower_id' => $manpowerA->id,
            'location_id' => $locationA->id,
        ];

        foreach ([$this->admin, $this->supervisor] as $actor) {
            $response = $this->actingAs($actor)
                ->get(route('reports.index', $query));

            $response->assertOk();
            $response->assertViewHas('report', function (array $report) use ($manpowerA, $locationA): bool {
                return $report['summary']['total_tasks'] === 1
                    && $report['summary']['completed_tasks'] === 1
                    && $report['summary']['on_time_tasks'] === 1
                    && $report['summary']['late_tasks'] === 0
                    && count($report['by_manpower']) === 1
                    && $report['by_manpower'][0]['manpower_id'] === $manpowerA->id
                    && count($report['by_location']) === 1
                    && $report['by_location'][0]['location_id'] === $locationA->id;
            });
        }
    }

    public function test_kpi_calculation_accuracy_for_summary_manpower_and_location_breakdown(): void
    {
        $manpowerA = Manpower::factory()->create(['name' => 'Andi KPI', 'code' => 'MP-A', 'division' => 'ME']);
        $manpowerB = Manpower::factory()->create(['name' => 'Budi KPI', 'code' => 'MP-B', 'division' => 'Sipil']);
        $location1 = Location::query()->where('name', 'Pabrik Deltamas')->firstOrFail();
        $location2 = Location::query()->where('name', 'Gudang MBJ')->firstOrFail();

        // 1. Tepat waktu: estimasi 30m, aktual 25m
        Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'location_id' => $location1->id,
            'title' => 'Tepat Waktu 1',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-12',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-12 08:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-12 08:30:00'),
            'submitted_at' => Carbon::parse('2026-11-12 08:25:00'),
            'completed_at' => Carbon::parse('2026-11-12 08:26:00'),
        ]);

        // 2. Terlambat: estimasi 30m, aktual 45m
        Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'location_id' => $location1->id,
            'title' => 'Terlambat 1',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-13',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-13 09:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-13 09:30:00'),
            'submitted_at' => Carbon::parse('2026-11-13 09:45:00'),
            'completed_at' => Carbon::parse('2026-11-13 09:46:00'),
        ]);

        // 3. Tepat waktu: estimasi 60m, aktual 50m
        Task::factory()->create([
            'manpower_id' => $manpowerB->id,
            'location_id' => $location2->id,
            'title' => 'Tepat Waktu 2',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-14',
            'estimated_minutes' => 60,
            'started_at' => Carbon::parse('2026-11-14 10:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-14 11:00:00'),
            'submitted_at' => Carbon::parse('2026-11-14 10:50:00'),
            'completed_at' => Carbon::parse('2026-11-14 10:52:00'),
        ]);

        // 4. Belum selesai (Pending): masuk total_tasks tapi tidak masuk completed_tasks
        Task::factory()->create([
            'manpower_id' => $manpowerB->id,
            'location_id' => $location2->id,
            'title' => 'Masih Pending',
            'status' => TaskStatus::Pending,
            'scheduled_date' => '2026-11-15',
            'estimated_minutes' => 45,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.index', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]));

        $response->assertOk();

        /** @var array<string, mixed> $report */
        $report = $response->viewData('report');

        $this->assertSame([
            'total_tasks' => 4,
            'completed_tasks' => 3,
            'on_time_tasks' => 2,
            'late_tasks' => 1,
            'on_time_rate' => 66.7,
            'avg_actual_minutes' => 40.0,
            'avg_estimated_minutes' => 40.0,
            'total_material_cost' => 0,
        ], $report['summary']);

        $byManpower = collect($report['by_manpower'])->keyBy('manpower_id');
        $this->assertSame(2, $byManpower[$manpowerA->id]['total_tasks']);
        $this->assertSame(2, $byManpower[$manpowerA->id]['completed_tasks']);
        $this->assertSame(1, $byManpower[$manpowerA->id]['on_time_tasks']);
        $this->assertSame(1, $byManpower[$manpowerA->id]['late_tasks']);
        $this->assertSame(50.0, $byManpower[$manpowerA->id]['on_time_rate']);

        $this->assertSame(2, $byManpower[$manpowerB->id]['total_tasks']);
        $this->assertSame(1, $byManpower[$manpowerB->id]['completed_tasks']);
        $this->assertSame(1, $byManpower[$manpowerB->id]['on_time_tasks']);
        $this->assertSame(0, $byManpower[$manpowerB->id]['late_tasks']);
        $this->assertSame(100.0, $byManpower[$manpowerB->id]['on_time_rate']);

        $byLocation = collect($report['by_location'])->keyBy('location_id');
        $this->assertSame([
            'location_id' => $location1->id,
            'location_name' => 'Pabrik Deltamas',
            'total_tasks' => 2,
            'completed_tasks' => 2,
            'on_time_tasks' => 1,
            'late_tasks' => 1,
            'total_material_cost' => 0,
        ], $byLocation[$location1->id]);

        $this->assertSame([
            'location_id' => $location2->id,
            'location_name' => 'Gudang MBJ',
            'total_tasks' => 2,
            'completed_tasks' => 1,
            'on_time_tasks' => 1,
            'late_tasks' => 0,
            'total_material_cost' => 0,
        ], $byLocation[$location2->id]);
    }

    public function test_export_csv_returns_utf8_bom_csv_header_and_filtered_rows(): void
    {
        $manpowerA = Manpower::factory()->create(['name' => 'Citra Teknisi', 'division' => 'Utility']);
        $manpowerB = Manpower::factory()->create(['name' => 'Dedi Teknisi', 'division' => 'Sipil']);
        $location = Location::query()->where('name', 'Pabrik Deltamas')->firstOrFail();

        Task::factory()->create([
            'manpower_id' => $manpowerA->id,
            'location_id' => $location->id,
            'title' => 'Perbaikan Chiller Utama',
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-18',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-18 08:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-18 08:30:00'),
            'submitted_at' => Carbon::parse('2026-11-18 08:20:00'),
            'completed_at' => Carbon::parse('2026-11-18 08:22:00'),
        ]);

        Task::factory()->create([
            'manpower_id' => $manpowerB->id,
            'location_id' => $location->id,
            'title' => 'Tugas Manpower Lain',
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-18',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-18 09:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-18 09:30:00'),
            'submitted_at' => Carbon::parse('2026-11-18 09:40:00'),
            'completed_at' => Carbon::parse('2026-11-18 09:41:00'),
        ]);

        $response = $this->actingAs($this->supervisor)->get(route('reports.export', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'manpower_id' => $manpowerA->id,
            'location_id' => $location->id,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Tanggal,Manpower,Divisi,Lokasi,Tipe,Judul,Status', $content);
        $this->assertStringContainsString('Perbaikan Chiller Utama', $content);
        $this->assertStringContainsString('Citra Teknisi', $content);
        $this->assertStringContainsString('Tepat Waktu', $content);
        $this->assertStringNotContainsString('Tugas Manpower Lain', $content);
    }
}
