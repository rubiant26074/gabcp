<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskEvidence;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUserA;

    private Manpower $manpowerA;

    private User $manpowerUserB;

    private Manpower $manpowerB;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->supervisor = User::factory()->create(['role' => UserRole::Supervisor]);

        $this->manpowerUserA = User::factory()->create(['role' => UserRole::Manpower]);
        $this->manpowerA = Manpower::factory()->create([
            'user_id' => $this->manpowerUserA->id,
            'name' => 'Andi Teknisi',
            'is_active' => true,
        ]);

        $this->manpowerUserB = User::factory()->create(['role' => UserRole::Manpower]);
        $this->manpowerB = Manpower::factory()->create([
            'user_id' => $this->manpowerUserB->id,
            'name' => 'Budi Teknisi',
            'is_active' => true,
        ]);

        $this->location = Location::query()->create([
            'name' => 'Area Produksi A',
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login_when_exporting_task_pdf(): void
    {
        $task = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->location->id,
        ]);

        $this->get(route('tasks.pdf', $task))
            ->assertRedirect(route('login'));
    }

    public function test_manpower_cannot_export_other_manpowers_task_pdf_but_can_export_own_task_pdf(): void
    {
        $ownTask = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->location->id,
            'title' => 'Tugas Milik Andi',
        ]);

        $otherTask = Task::factory()->create([
            'manpower_id' => $this->manpowerB->id,
            'location_id' => $this->location->id,
            'title' => 'Tugas Milik Budi',
        ]);

        $this->actingAs($this->manpowerUserA)
            ->get(route('tasks.pdf', $otherTask))
            ->assertForbidden();

        $response = $this->actingAs($this->manpowerUserA)
            ->get(route('tasks.pdf', $ownTask));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            "laporan-tugas-{$ownTask->id}.pdf",
            (string) $response->headers->get('content-disposition')
        );
        $this->assertTrue(str_starts_with((string) $response->getContent(), '%PDF-'));
    }

    public function test_admin_and_supervisor_can_export_task_detail_pdf_with_checklists_and_before_after_photos(): void
    {
        Storage::fake('local');

        $task = Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->location->id,
            'approved_by' => $this->supervisor->id,
            'title' => 'Perawatan Panel Utama',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-26',
            'estimated_minutes' => 45,
            'started_at' => Carbon::parse('2026-11-26 08:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-26 08:45:00'),
            'submitted_at' => Carbon::parse('2026-11-26 08:35:00'),
            'completed_at' => Carbon::parse('2026-11-26 08:40:00'),
        ]);

        TaskChecklist::query()->create([
            'task_id' => $task->id,
            'label' => 'Periksa tegangan panel',
            'is_checked' => true,
            'checked_at' => Carbon::parse('2026-11-26 08:15:00'),
            'checked_by' => $this->manpowerUserA->id,
            'sort_order' => 0,
        ]);

        TaskChecklist::query()->create([
            'task_id' => $task->id,
            'label' => 'Bersihkan filter ventilasi',
            'is_checked' => true,
            'checked_at' => Carbon::parse('2026-11-26 08:30:00'),
            'checked_by' => $this->manpowerUserA->id,
            'sort_order' => 1,
        ]);

        $beforePath = "evidences/{$task->id}/before-1.jpg";
        $afterPath = "evidences/{$task->id}/after-1.jpg";

        Storage::disk('local')->put(
            $beforePath,
            UploadedFile::fake()->image('before.jpg', 400, 300)->getContent()
        );
        Storage::disk('local')->put(
            $afterPath,
            UploadedFile::fake()->image('after.jpg', 400, 300)->getContent()
        );

        TaskEvidence::query()->create([
            'task_id' => $task->id,
            'uploaded_by' => $this->manpowerUserA->id,
            'type' => EvidenceType::Before,
            'file_path' => $beforePath,
            'description' => 'Kondisi panel berdebu sebelum dibersihkan',
            'latitude' => -6.2087634,
            'longitude' => 106.845599,
            'captured_at' => Carbon::parse('2026-11-26 08:05:00'),
        ]);

        TaskEvidence::query()->create([
            'task_id' => $task->id,
            'uploaded_by' => $this->manpowerUserA->id,
            'type' => EvidenceType::After,
            'file_path' => $afterPath,
            'description' => 'Kondisi panel bersih setelah perawatan',
            'latitude' => -6.2087634,
            'longitude' => 106.845599,
            'captured_at' => Carbon::parse('2026-11-26 08:33:00'),
        ]);

        foreach ([$this->admin, $this->supervisor] as $actor) {
            $response = $this->actingAs($actor)
                ->get(route('tasks.pdf', $task));

            $response->assertOk();
            $response->assertHeader('content-type', 'application/pdf');
            $this->assertStringContainsString(
                "laporan-tugas-{$task->id}.pdf",
                (string) $response->headers->get('content-disposition')
            );
            $this->assertTrue(str_starts_with((string) $response->getContent(), '%PDF-'));
        }
    }

    public function test_guest_is_redirected_to_login_when_exporting_kpi_report_pdf(): void
    {
        $this->get(route('reports.pdf'))
            ->assertRedirect(route('login'));
    }

    public function test_manpower_receives_forbidden_when_exporting_kpi_report_pdf(): void
    {
        $this->actingAs($this->manpowerUserA)
            ->get(route('reports.pdf'))
            ->assertForbidden();
    }

    public function test_admin_and_supervisor_can_export_kpi_report_pdf_with_filters(): void
    {
        $otherLocation = Location::query()->create([
            'name' => 'Area Gudang B',
            'is_active' => true,
        ]);

        Task::factory()->create([
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->location->id,
            'title' => 'Tugas Masuk Filter KPI',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-11-15',
            'estimated_minutes' => 30,
            'started_at' => Carbon::parse('2026-11-15 08:00:00'),
            'target_finish_at' => Carbon::parse('2026-11-15 08:30:00'),
            'submitted_at' => Carbon::parse('2026-11-15 08:25:00'),
            'completed_at' => Carbon::parse('2026-11-15 08:28:00'),
        ]);

        Task::factory()->create([
            'manpower_id' => $this->manpowerB->id,
            'location_id' => $otherLocation->id,
            'title' => 'Tugas Di Luar Filter KPI',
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
            'manpower_id' => $this->manpowerA->id,
            'location_id' => $this->location->id,
        ];

        foreach ([$this->admin, $this->supervisor] as $actor) {
            $response = $this->actingAs($actor)
                ->get(route('reports.pdf', $query));

            $response->assertOk();
            $response->assertHeader('content-type', 'application/pdf');
            $this->assertStringContainsString(
                'laporan-kpi-',
                (string) $response->headers->get('content-disposition')
            );
            $this->assertTrue(str_starts_with((string) $response->getContent(), '%PDF-'));
        }
    }
}
