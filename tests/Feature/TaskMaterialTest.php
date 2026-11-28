<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskMaterial;
use App\Models\User;
use App\Services\PerformanceReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskMaterialTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUserA;

    private Manpower $manpowerA;

    private User $manpowerUserB;

    private Manpower $manpowerB;

    private Location $locationA;

    private Location $locationB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->supervisor = User::factory()->create(['role' => UserRole::Supervisor]);

        $this->manpowerUserA = User::factory()->create(['role' => UserRole::Manpower]);
        $this->manpowerA = Manpower::factory()->create([
            'user_id' => $this->manpowerUserA->id,
            'name' => 'Andi Teknisi',
            'code' => 'MP-MAT-01',
            'division' => 'Mekanik',
            'is_active' => true,
        ]);

        $this->manpowerUserB = User::factory()->create(['role' => UserRole::Manpower]);
        $this->manpowerB = Manpower::factory()->create([
            'user_id' => $this->manpowerUserB->id,
            'name' => 'Budi Teknisi',
            'code' => 'MP-MAT-02',
            'division' => 'Elektrik',
            'is_active' => true,
        ]);

        $this->locationA = Location::query()->create([
            'name' => 'Workshop Utama',
            'is_active' => true,
        ]);

        $this->locationB = Location::query()->create([
            'name' => 'Gudang Pendingin',
            'is_active' => true,
        ]);
    }

    public function test_guest_receives_401_for_task_material_ajax_endpoints(): void
    {
        $task = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->locationA->id,
            'status' => TaskStatus::InProgress,
        ]);

        $material = TaskMaterial::query()->create([
            'task_id' => $task->id,
            'name' => 'Oli Mesin SAE 40',
            'quantity' => 2,
            'unit' => 'liter',
            'unit_cost' => 45000,
            'total_cost' => 90000,
        ]);

        $this->postJson(route('ajax.tasks.materials.store', $task), [
            'name' => 'Filter Udara',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_cost' => 50000,
        ])->assertUnauthorized();

        $this->deleteJson(route('ajax.tasks.materials.destroy', [$task, $material]))
            ->assertUnauthorized();
    }

    public function test_owner_manpower_can_add_and_delete_material_on_in_progress_task_while_other_manpower_gets_403(): void
    {
        $task = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->locationA->id,
            'status' => TaskStatus::InProgress,
        ]);

        $otherTask = Task::factory()->create([
            'manpower_id' => $this->manpowerB->id,
            'location_id' => $this->locationB->id,
            'status' => TaskStatus::InProgress,
        ]);

        // Manpower pemilik tugas menambah material dengan qty desimal untuk menguji round(quantity * unit_cost)
        $storeResponse = $this->actingAs($this->manpowerUserA)
            ->postJson(route('ajax.tasks.materials.store', $task), [
                'name' => 'Kabel NYY 3x2.5',
                'quantity' => 1.5,
                'unit' => 'meter',
                'unit_cost' => 33333,
                'notes' => 'Penggantian kabel panel',
            ]);

        $storeResponse->assertCreated()
            ->assertJsonPath('material.name', 'Kabel NYY 3x2.5')
            ->assertJsonPath('material.total_cost', 50000)
            ->assertJsonPath('total_material_cost', 50000);

        $firstMaterialId = (int) $storeResponse->json('material.id');

        $this->assertDatabaseHas('task_materials', [
            'id' => $firstMaterialId,
            'task_id' => $task->id,
            'total_cost' => 50000,
            'added_by' => $this->manpowerUserA->id,
        ]);

        // Tambah material kedua untuk memastikan akumulasi total_material_cost
        $this->actingAs($this->manpowerUserA)
            ->postJson(route('ajax.tasks.materials.store', $task), [
                'name' => 'MCB 16A',
                'quantity' => 2,
                'unit' => 'pcs',
                'unit_cost' => 25000,
            ])
            ->assertCreated()
            ->assertJsonPath('material.total_cost', 50000)
            ->assertJsonPath('total_material_cost', 100000);

        // Manpower lain mendapat 403 Forbidden saat mencoba menambah atau menghapus
        $this->actingAs($this->manpowerUserB)
            ->postJson(route('ajax.tasks.materials.store', $task), [
                'name' => 'Material Ilegal',
                'quantity' => 1,
                'unit' => 'pcs',
                'unit_cost' => 10000,
            ])
            ->assertForbidden();

        $this->actingAs($this->manpowerUserB)
            ->deleteJson(route('ajax.tasks.materials.destroy', [$task, $firstMaterialId]))
            ->assertForbidden();

        // Hapus material milik task lain mendapat 404
        $otherMaterial = TaskMaterial::query()->create([
            'task_id' => $otherTask->id,
            'name' => 'Sekring 10A',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_cost' => 5000,
            'total_cost' => 5000,
        ]);

        $this->actingAs($this->manpowerUserA)
            ->deleteJson(route('ajax.tasks.materials.destroy', [$task, $otherMaterial->id]))
            ->assertNotFound();

        // Pemilik tugas dapat menghapus materialnya sendiri (200)
        $this->actingAs($this->manpowerUserA)
            ->deleteJson(route('ajax.tasks.materials.destroy', [$task, $firstMaterialId]))
            ->assertOk()
            ->assertJsonPath('total_material_cost', 50000);

        $this->assertDatabaseMissing('task_materials', [
            'id' => $firstMaterialId,
        ]);
    }

    public function test_admin_and_supervisor_can_manage_materials_but_receive_409_on_completed_or_cancelled_tasks(): void
    {
        $activeTask = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->locationA->id,
            'status' => TaskStatus::InProgress,
        ]);

        foreach ([$this->admin, $this->supervisor] as $actor) {
            $addResponse = $this->actingAs($actor)
                ->postJson(route('ajax.tasks.materials.store', $activeTask), [
                    'name' => 'Seal Pompa',
                    'quantity' => 2,
                    'unit' => 'pcs',
                    'unit_cost' => 15000,
                ]);

            $addResponse->assertCreated()
                ->assertJsonPath('material.total_cost', 30000);

            $materialId = (int) $addResponse->json('material.id');

            $this->actingAs($actor)
                ->deleteJson(route('ajax.tasks.materials.destroy', [$activeTask, $materialId]))
                ->assertOk()
                ->assertJsonPath('total_material_cost', 0);
        }

        foreach ([TaskStatus::Completed, TaskStatus::Cancelled] as $finalStatus) {
            $finalTask = Task::factory()->create([
                'manpower_id' => $this->manpowerA->id,
                'location_id' => $this->locationA->id,
                'status' => $finalStatus,
            ]);

            $existingMaterial = TaskMaterial::query()->create([
                'task_id' => $finalTask->id,
                'name' => 'V-Belt B42',
                'quantity' => 1,
                'unit' => 'pcs',
                'unit_cost' => 65000,
                'total_cost' => 65000,
            ]);

            foreach ([$this->admin, $this->supervisor] as $actor) {
                $this->actingAs($actor)
                    ->postJson(route('ajax.tasks.materials.store', $finalTask), [
                        'name' => 'Tambahan Terlambat',
                        'quantity' => 1,
                        'unit' => 'pcs',
                        'unit_cost' => 10000,
                    ])
                    ->assertStatus(409);

                $this->actingAs($actor)
                    ->deleteJson(route('ajax.tasks.materials.destroy', [$finalTask, $existingMaterial->id]))
                    ->assertStatus(409);
            }
        }
    }

    public function test_my_tasks_approvals_task_show_and_task_pdf_display_material_details_and_total_cost(): void
    {
        $task = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->locationA->id,
            'title' => 'Overhaul Pompa Pendingin',
            'status' => TaskStatus::WaitingApproval,
            'scheduled_date' => now()->toDateString(),
            'started_at' => now()->subMinutes(40),
            'submitted_at' => now()->subMinutes(5),
        ]);

        TaskMaterial::query()->create([
            'task_id' => $task->id,
            'name' => 'Filter Oli Industrial',
            'quantity' => 2,
            'unit' => 'pcs',
            'unit_cost' => 45000,
            'total_cost' => 90000,
            'notes' => 'Stok gudang A',
        ]);

        TaskMaterial::query()->create([
            'task_id' => $task->id,
            'name' => 'Bearing SKF 6205',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_cost' => 35000,
            'total_cost' => 35000,
        ]);

        // 1. GET /my-tasks (HTML & AJAX JSON)
        $this->actingAs($this->manpowerUserA)
            ->get(route('my-tasks.index'))
            ->assertOk()
            ->assertSee('Filter Oli Industrial')
            ->assertSee('Bearing SKF 6205')
            ->assertSee('125000');

        $this->actingAs($this->manpowerUserA)
            ->getJson(route('ajax.my-tasks.index'))
            ->assertOk()
            ->assertSee('Filter Oli Industrial')
            ->assertSee('Bearing SKF 6205')
            ->assertSee('125000');

        // 2. GET /approvals (JSON & HTML)
        $this->actingAs($this->supervisor)
            ->getJson(route('approvals.index'))
            ->assertOk()
            ->assertJsonPath('tasks.0.total_material_cost', 125000)
            ->assertJsonPath('tasks.0.materials.0.name', 'Filter Oli Industrial')
            ->assertJsonPath('tasks.0.materials.1.name', 'Bearing SKF 6205');

        $this->actingAs($this->supervisor)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Filter Oli Industrial')
            ->assertSee('Bearing SKF 6205')
            ->assertSee('125000');

        // 3. GET /tasks/{task}
        $this->actingAs($this->admin)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Pemakaian Material')
            ->assertSee('Filter Oli Industrial')
            ->assertSee('Bearing SKF 6205')
            ->assertSee('Rp 125.000');

        // 4. GET /tasks/{task}/pdf
        $pdfResponse = $this->actingAs($this->admin)
            ->get(route('tasks.pdf', $task));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertTrue(str_starts_with((string) $pdfResponse->getContent(), '%PDF-'));

        $task->load(['manpower', 'location', 'asset', 'approver', 'checklists.checker', 'beforeEvidences.uploader', 'afterEvidences.uploader', 'materials']);
        $renderedPdfHtml = view('pdf.task-detail', [
            'task' => $task,
            'evidencePairs' => [],
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Pemakaian Material', $renderedPdfHtml);
        $this->assertStringContainsString('Filter Oli Industrial', $renderedPdfHtml);
        $this->assertStringContainsString('Bearing SKF 6205', $renderedPdfHtml);
        $this->assertStringContainsString('Rp 125.000', $renderedPdfHtml);
    }

    public function test_reports_csv_and_pdf_calculate_and_display_total_material_cost_accurately(): void
    {
        $taskA = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->locationA->id,
            'title' => 'Perbaikan Chiller A',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-10',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-10 08:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-10 08:30:00'),
            'submitted_at' => Carbon::parse('2026-11-10 08:25:00'),
            'completed_at' => Carbon::parse('2026-11-10 08:28:00'),
        ]);

        TaskMaterial::query()->create([
            'task_id' => $taskA->id,
            'name' => 'Freon R410A',
            'quantity' => 1,
            'unit' => 'tabung',
            'unit_cost' => 90000,
            'total_cost' => 90000,
        ]);

        TaskMaterial::query()->create([
            'task_id' => $taskA->id,
            'name' => 'Pipa Tembaga',
            'quantity' => 1,
            'unit' => 'meter',
            'unit_cost' => 35000,
            'total_cost' => 35000,
        ]);

        $taskB = Task::factory()->create([
            'manpower_id' => $this->manpowerB->id,
            'location_id' => $this->locationB->id,
            'title' => 'Perbaikan Panel B',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-12',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-12 09:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-12 09:30:00'),
            'submitted_at' => Carbon::parse('2026-11-12 09:20:00'),
            'completed_at' => Carbon::parse('2026-11-12 09:25:00'),
        ]);

        TaskMaterial::query()->create([
            'task_id' => $taskB->id,
            'name' => 'Kontaktor 32A',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_cost' => 50000,
            'total_cost' => 50000,
        ]);

        $query = [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ];

        // 1. GET /reports
        $reportResponse = $this->actingAs($this->admin)
            ->get(route('reports.index', $query));

        $reportResponse->assertOk()
            ->assertSee('Rp 175.000')
            ->assertSee('Rp 125.000')
            ->assertSee('Rp 50.000');

        /** @var array<string, mixed> $report */
        $report = $reportResponse->viewData('report');

        $this->assertSame(175000, $report['summary']['total_material_cost']);

        $byManpower = collect($report['by_manpower'])->keyBy('manpower_id');
        $this->assertSame(125000, $byManpower[$this->manpowerA->id]['total_material_cost']);
        $this->assertSame(50000, $byManpower[$this->manpowerB->id]['total_material_cost']);

        $byLocation = collect($report['by_location'])->keyBy('location_id');
        $this->assertSame(125000, $byLocation[$this->locationA->id]['total_material_cost']);
        $this->assertSame(50000, $byLocation[$this->locationB->id]['total_material_cost']);

        // 2. GET /reports/export (CSV)
        $csvResponse = $this->actingAs($this->supervisor)
            ->get(route('reports.export', $query));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Biaya Material (Rp)', $csvContent);
        $this->assertStringContainsString('125000', $csvContent);
        $this->assertStringContainsString('50000', $csvContent);

        // 3. GET /reports/pdf
        $pdfResponse = $this->actingAs($this->admin)
            ->get(route('reports.pdf', $query));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertTrue(str_starts_with((string) $pdfResponse->getContent(), '%PDF-'));

        $reportService = app(PerformanceReportService::class);
        $normalized = $reportService->normalizeFilters($query);
        $renderedReportPdf = view('pdf.performance-report', [
            'report' => $report,
            'filters' => $normalized,
            'selectedManpower' => null,
            'selectedLocation' => null,
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Rp 175.000', $renderedReportPdf);
        $this->assertStringContainsString('Rp 125.000', $renderedReportPdf);
        $this->assertStringContainsString('Rp 50.000', $renderedReportPdf);
    }

    public function test_system_reset_database_clears_task_materials_to_zero(): void
    {
        $task = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->locationA->id,
            'created_by' => $this->admin->id,
        ]);

        TaskMaterial::query()->create([
            'task_id' => $task->id,
            'name' => 'Gasket Flange',
            'quantity' => 3,
            'unit' => 'pcs',
            'unit_cost' => 12000,
            'total_cost' => 36000,
            'added_by' => $this->admin->id,
        ]);

        $this->assertSame(1, TaskMaterial::query()->count());

        $this->actingAs($this->admin)
            ->post(route('system.reset-database'), [
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(0, TaskMaterial::query()->count());
    }
}
