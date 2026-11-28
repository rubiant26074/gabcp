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

class QrCodeCheckInTest extends TestCase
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

    public function test_guest_is_redirected_to_login_on_location_qr_page(): void
    {
        $location = Location::query()->firstOrFail();

        $this->get(route('locations.qr', $location))
            ->assertRedirect(route('login'));
    }

    public function test_manpower_is_forbidden_from_viewing_location_qr_page(): void
    {
        $location = Location::query()->firstOrFail();

        $this->actingAs($this->manpowerUser)
            ->get(route('locations.qr', $location))
            ->assertForbidden();
    }

    public function test_admin_and_supervisor_can_render_location_qr_page_cleanly(): void
    {
        $location = Location::query()->firstOrFail();
        $expectedPayload = "LOC:{$location->qr_token}";

        foreach ([$this->admin, $this->supervisor] as $authorizedUser) {
            $this->actingAs($authorizedUser)
                ->get(route('locations.qr', $location))
                ->assertOk()
                ->assertViewIs('locations.qr')
                ->assertSee($location->name)
                ->assertSee($expectedPayload)
                ->assertSee('Stiker QR Lokasi');
        }
    }

    public function test_qr_lookup_requires_authentication_and_my_tasks_access_permission(): void
    {
        $location = Location::query()->firstOrFail();
        $payload = ['qr_code' => "LOC:{$location->qr_token}"];

        $this->postJson(route('ajax.my-tasks.qr-lookup'), $payload)
            ->assertUnauthorized();

        foreach ([$this->admin, $this->supervisor] as $userWithoutMyTasksAccess) {
            $this->actingAs($userWithoutMyTasksAccess)
                ->postJson(route('ajax.my-tasks.qr-lookup'), $payload)
                ->assertForbidden();
        }
    }

    public function test_manpower_scanning_location_qr_returns_location_and_matching_task_ids(): void
    {
        $locations = Location::query()->take(2)->get();
        $targetLocation = $locations[0];
        $otherLocation = $locations[1];

        $otherManpower = Manpower::factory()->create(['is_active' => true]);

        $matchingPending = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $targetLocation->id,
            'status' => TaskStatus::Pending,
        ]);

        $matchingInProgress = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $targetLocation->id,
            'status' => TaskStatus::InProgress,
        ]);

        // Tugas di lokasi lain, sudah selesai/approved, atau milik manpower lain tidak boleh masuk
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
            ->assertJsonStructure([
                'type',
                'location' => ['id', 'name', 'qr_code'],
                'matching_task_ids',
            ])
            ->assertJsonPath('type', 'location')
            ->assertJsonPath('location.id', $targetLocation->id)
            ->assertJsonPath('location.name', $targetLocation->name);

        $this->assertEqualsCanonicalizing(
            [$matchingPending->id, $matchingInProgress->id],
            $response->json('matching_task_ids')
        );
    }

    public function test_manpower_scanning_asset_code_or_url_returns_asset_payload(): void
    {
        $location = Location::query()->firstOrFail();

        $asset = Asset::query()->create([
            'location_id' => $location->id,
            'code' => 'AST-CHECKIN-001',
            'name' => 'Pompa Hydrant Gedung A',
            'category' => 'Mechanical',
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
            ->assertJsonPath('asset.name', $asset->name)
            ->assertJsonPath('asset.url', $expectedUrl);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => "https://app.example.test/assets/{$asset->id}",
            ])
            ->assertOk()
            ->assertJsonPath('type', 'asset')
            ->assertJsonPath('asset.id', $asset->id)
            ->assertJsonPath('asset.code', $asset->code)
            ->assertJsonPath('asset.name', $asset->name)
            ->assertJsonPath('asset.url', $expectedUrl);
    }

    public function test_qr_lookup_returns_404_for_unknown_or_inactive_qr_code(): void
    {
        $location = Location::query()->firstOrFail();

        $inactiveAsset = Asset::query()->create([
            'location_id' => $location->id,
            'code' => 'AST-INACTIVE-999',
            'name' => 'Aset Nonaktif',
            'category' => 'General',
            'status' => AssetStatus::Retired,
            'is_active' => false,
        ]);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => 'LOC:unknown-token-12345',
            ])
            ->assertNotFound();

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => 'UNKNOWN-QR-CODE',
            ])
            ->assertNotFound();

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.qr-lookup'), [
                'qr_code' => $inactiveAsset->code,
            ])
            ->assertNotFound();
    }

    public function test_start_task_with_matching_location_qr_marks_qr_verified_and_records_timestamp(): void
    {
        $location = Location::query()->firstOrFail();

        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 45,
        ]);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task), [
                'qr_code' => "LOC:{$location->qr_token}",
            ])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::InProgress->value)
            ->assertJsonPath('task.start_qr_verified', true);

        $fresh = $task->fresh();
        $this->assertSame(TaskStatus::InProgress, $fresh->status);
        $this->assertTrue($fresh->start_qr_verified);
        $this->assertNotNull($fresh->start_qr_scanned_at);
    }

    public function test_start_task_with_mismatched_location_qr_returns_422_unprocessable(): void
    {
        $locations = Location::query()->take(2)->get();
        $taskLocation = $locations[0];
        $wrongLocation = $locations[1];

        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $taskLocation->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 45,
        ]);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $task), [
                'qr_code' => "LOC:{$wrongLocation->qr_token}",
            ])
            ->assertUnprocessable();

        $fresh = $task->fresh();
        $this->assertSame(TaskStatus::Pending, $fresh->status);
        $this->assertFalse((bool) $fresh->start_qr_verified);
        $this->assertNull($fresh->start_qr_scanned_at);
    }

    public function test_manpower_cannot_start_another_manpowers_task_with_qr_code(): void
    {
        $location = Location::query()->firstOrFail();
        $otherManpower = Manpower::factory()->create(['is_active' => true]);

        $othersTask = Task::factory()->create([
            'manpower_id' => $otherManpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($this->manpowerUser)
            ->postJson(route('ajax.my-tasks.start', $othersTask), [
                'qr_code' => "LOC:{$location->qr_token}",
            ])
            ->assertForbidden();
    }

    public function test_my_tasks_approvals_and_task_detail_show_qr_verified_badge(): void
    {
        $location = Location::query()->firstOrFail();

        Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::InProgress,
            'scheduled_date' => today()->toDateString(),
            'started_at' => now(),
            'target_finish_at' => now()->addMinutes(30),
            'start_qr_verified' => true,
            'start_qr_scanned_at' => now(),
        ]);

        $this->actingAs($this->manpowerUser)
            ->get(route('my-tasks.index'))
            ->assertOk()
            ->assertSee('QR Lokasi Terverifikasi');

        $waitingApprovalTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $location->id,
            'status' => TaskStatus::WaitingApproval,
            'scheduled_date' => today()->toDateString(),
            'started_at' => now()->subMinutes(15),
            'submitted_at' => now(),
            'start_qr_verified' => true,
            'start_qr_scanned_at' => now()->subMinutes(15),
        ]);

        $this->actingAs($this->admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('QR Lokasi Terverifikasi');

        $this->actingAs($this->admin)
            ->get(route('tasks.show', $waitingApprovalTask))
            ->assertOk()
            ->assertSee('QR Lokasi Terverifikasi');
    }
}
