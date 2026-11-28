<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrScannerAndLocationQrTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUser;

    private Manpower $manpower;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $this->manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $this->manpower = Manpower::factory()->create([
            'user_id' => $this->manpowerUser->id,
            'is_active' => true,
        ]);
    }

    public function test_location_qr_page_allows_admin_and_supervisor_and_rejects_manpower_and_guest(): void
    {
        $location = Location::query()->firstOrFail();

        $this->get(route('locations.qr', $location))
            ->assertRedirect(route('login'));

        $this->actingAs($this->manpowerUser)
            ->get(route('locations.qr', $location))
            ->assertForbidden();

        $expectedPayload = "LOC:{$location->qr_token}";

        $this->actingAs($this->admin)
            ->get(route('locations.qr', $location))
            ->assertOk()
            ->assertSee($expectedPayload);

        $this->actingAs($this->supervisor)
            ->get(route('locations.qr', $location))
            ->assertOk()
            ->assertSee($expectedPayload);
    }

    public function test_qr_lookup_rejects_guest_and_non_manpower_users(): void
    {
        $location = Location::query()->firstOrFail();

        $this->postJson(route('ajax.my-tasks.qr-lookup'), [
            'qr_code' => "LOC:{$location->qr_token}",
        ])->assertUnauthorized();

        foreach ([$this->admin, $this->supervisor] as $nonManpower) {
            $this->actingAs($nonManpower)
                ->postJson(route('ajax.my-tasks.qr-lookup'), [
                    'qr_code' => "LOC:{$location->qr_token}",
                ])
                ->assertForbidden();
        }
    }

    public function test_qr_lookup_with_location_qr_returns_location_and_matching_task_ids(): void
    {
        $locations = Location::query()->take(2)->get();
        $targetLocation = $locations[0];
        $otherLocation = $locations[1];

        $otherManpower = Manpower::factory()->create(['is_active' => true]);

        $matchingPendingTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $targetLocation->id,
            'status' => TaskStatus::Pending,
        ]);

        $matchingRevisionTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $targetLocation->id,
            'status' => TaskStatus::Revision,
        ]);

        // Tugas di lokasi lain, status approved, atau milik manpower lain tidak boleh masuk matching_task_ids
        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $otherLocation->id,
            'status' => TaskStatus::Pending,
        ]);

        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $targetLocation->id,
            'status' => TaskStatus::Completed,
        ]);

        Task::factory()->create([
            'manpower_id' => $otherManpower->id,
            'location_id' => $targetLocation->id,
            'status' => TaskStatus::Pending,
        ]);

        $response = $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => "LOC:{$targetLocation->qr_token}",
            ]);

        $response->assertOk()
            ->assertJsonPath('type', 'location')
            ->assertJsonPath('location.id', $targetLocation->id)
            ->assertJsonPath('location.name', $targetLocation->name)
            ->assertJsonPath('location.qr_code', "LOC:{$targetLocation->qr_token}");

        $matchingIds = $response->json('matching_task_ids');
        $this->assertEqualsCanonicalizing(
            [$matchingPendingTask->id, $matchingRevisionTask->id],
            $matchingIds
        );
    }

    public function test_qr_lookup_with_asset_code_or_url_returns_asset_type_and_url(): void
    {
        $location = Location::query()->firstOrFail();

        $asset = Asset::query()->create([
            'location_id' => $location->id,
            'code' => 'AST-QR-001',
            'name' => 'Panel Listrik Utama',
            'category' => 'Electrical',
            'status' => AssetStatus::Operational,
            'is_active' => true,
        ]);

        $expectedUrl = "/assets/{$asset->id}";

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => $asset->code,
            ])
            ->assertOk()
            ->assertJsonPath('type', 'asset')
            ->assertJsonPath('asset.id', $asset->id)
            ->assertJsonPath('asset.code', $asset->code)
            ->assertJsonPath('asset.url', $expectedUrl);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => "https://example.test/assets/{$asset->id}",
            ])
            ->assertOk()
            ->assertJsonPath('type', 'asset')
            ->assertJsonPath('asset.id', $asset->id)
            ->assertJsonPath('asset.url', $expectedUrl);
    }

    public function test_qr_lookup_with_invalid_qr_code_returns_404(): void
    {
        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => 'LOC:token-tidak-valid-xyz',
            ])
            ->assertNotFound();

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => 'AST-TIDAK-ADA-999',
            ])
            ->assertNotFound();
    }

    public function test_start_task_with_matching_location_qr_sets_in_progress_and_qr_verified_fields(): void
    {
        $location = Location::query()->firstOrFail();

        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 30,
        ]);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task), [
                'qr_code' => "LOC:{$location->qr_token}",
            ])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::InProgress->value)
            ->assertJsonPath('task.start_qr_verified', true);

        $freshTask = $task->fresh();
        $this->assertSame(TaskStatus::InProgress, $freshTask->status);
        $this->assertTrue($freshTask->start_qr_verified);
        $this->assertNotNull($freshTask->start_qr_scanned_at);
    }

    public function test_start_task_with_mismatched_location_qr_fails_with_422_and_keeps_task_pending(): void
    {
        $locations = Location::query()->take(2)->get();
        $taskLocation = $locations[0];
        $wrongLocation = $locations[1];

        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $taskLocation->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 30,
        ]);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task), [
                'qr_code' => "LOC:{$wrongLocation->qr_token}",
            ])
            ->assertStatus(422);

        $freshTask = $task->fresh();
        $this->assertSame(TaskStatus::Pending, $freshTask->status);
        $this->assertFalse((bool) $freshTask->start_qr_verified);
        $this->assertNull($freshTask->start_qr_scanned_at);
    }

    public function test_my_tasks_approvals_and_task_detail_render_qr_verified_badge_when_start_qr_verified_is_true(): void
    {
        $location = Location::query()->firstOrFail();

        $verifiedInProgressTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::InProgress,
            'scheduled_date' => today()->toDateString(),
            'started_at' => now(),
            'target_finish_at' => now()->addMinutes(30),
            'start_qr_verified' => true,
            'start_qr_scanned_at' => now(),
        ]);

        $myTasksResponse = $this->actingAs($this->manpowerUser)
            ->get(route('my-tasks.index'));

        $myTasksResponse->assertOk()
            ->assertSee('QR Lokasi Terverifikasi')
            ->assertViewHas('initialPayload', function (array $payload) use ($verifiedInProgressTask): bool {
                $activeTask = $payload['active_task'] ?? null;

                return is_array($activeTask)
                    && ($activeTask['id'] ?? null) === $verifiedInProgressTask->id
                    && ($activeTask['start_qr_verified'] ?? false) === true;
            });

        $verifiedWaitingApprovalTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::WaitingApproval,
            'scheduled_date' => today()->toDateString(),
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now(),
            'start_qr_verified' => true,
            'start_qr_scanned_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($this->admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('QR Lokasi Terverifikasi');

        $this->actingAs($this->admin)
            ->getJson(route('approvals.index'))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $verifiedWaitingApprovalTask->id,
                'start_qr_verified' => true,
            ]);

        $this->actingAs($this->admin)
            ->get(route('tasks.show', $verifiedWaitingApprovalTask))
            ->assertOk()
            ->assertSee('QR Lokasi Terverifikasi');

        $unverifiedTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::Pending,
            'start_qr_verified' => false,
            'start_qr_scanned_at' => null,
        ]);

        $this->actingAs($this->admin)
            ->get(route('tasks.show', $unverifiedTask))
            ->assertOk()
            ->assertDontSee('QR Lokasi Terverifikasi');
    }
}
