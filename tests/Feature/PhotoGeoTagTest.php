<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EvidenceType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\TaskEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoGeoTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploading_evidence_with_geo_tag_metadata_stamps_valid_image_and_returns_formatted_response(): void
    {
        Storage::fake('local');

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'name' => 'Budi Santoso',
            'is_active' => true,
        ]);
        $location = Location::query()->create([
            'name' => 'Lobby Utama',
            'is_active' => true,
        ]);

        $task = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $location->id,
            'title' => 'Pembersihan Kaca Lobby',
        ]);

        $photo = UploadedFile::fake()->image('before.jpg', 800, 600);
        $capturedAt = '2026-11-26T09:15:30+07:00';

        $response = $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::Before->value,
                'photos' => [$photo],
                'descriptions' => ['Kondisi sebelum dibersihkan'],
                'latitude' => -6.2087634,
                'longitude' => 106.845599,
                'captured_at' => $capturedAt,
                'is_geotagged' => 0,
            ]);

        $response->assertCreated()
            ->assertJsonCount(1, 'evidences')
            ->assertJsonStructure([
                'message',
                'evidences' => [
                    [
                        'id',
                        'type',
                        'image_url',
                        'description',
                        'latitude',
                        'longitude',
                        'captured_at_formatted',
                        'created_at',
                    ],
                ],
            ]);

        $evidenceData = $response->json('evidences.0');
        $this->assertEqualsWithDelta(-6.2087634, (float) $evidenceData['latitude'], 0.000001);
        $this->assertEqualsWithDelta(106.845599, (float) $evidenceData['longitude'], 0.000001);
        $this->assertNotNull($evidenceData['captured_at_formatted']);
        $this->assertStringEndsWith(' WIB', (string) $evidenceData['captured_at_formatted']);

        /** @var TaskEvidence $evidence */
        $evidence = TaskEvidence::query()->findOrFail($evidenceData['id']);
        $this->assertEqualsWithDelta(-6.2087634, (float) $evidence->latitude, 0.000001);
        $this->assertEqualsWithDelta(106.845599, (float) $evidence->longitude, 0.000001);
        $this->assertNotNull($evidence->captured_at);
        $this->assertTrue(
            Carbon::parse($capturedAt)->equalTo($evidence->captured_at)
        );

        Storage::disk('local')->assertExists($evidence->file_path);

        $storedBinary = Storage::disk('local')->get($evidence->file_path);
        $this->assertNotNull($storedBinary);

        $imageInfo = @getimagesizefromstring($storedBinary);
        $this->assertIsArray($imageInfo);
        $this->assertSame(800, $imageInfo[0]);
        $this->assertSame(600, $imageInfo[1]);
    }

    public function test_uploading_evidence_without_is_geotagged_flag_also_stamps_and_stores_metadata(): void
    {
        Storage::fake('local');

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $task = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
        ]);

        $photo = UploadedFile::fake()->image('after.png', 640, 480);

        $response = $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::After->value,
                'photos' => [$photo],
                'latitude' => -6.21462,
                'longitude' => 106.84513,
                'captured_at' => '2026-11-26T10:30:00+07:00',
            ]);

        $response->assertCreated();

        $evidence = TaskEvidence::query()->firstOrFail();
        Storage::disk('local')->assertExists($evidence->file_path);

        $imageInfo = @getimagesizefromstring((string) Storage::disk('local')->get($evidence->file_path));
        $this->assertIsArray($imageInfo);
        $this->assertSame(640, $imageInfo[0]);
        $this->assertSame(480, $imageInfo[1]);

        $this->assertEqualsWithDelta(-6.21462, (float) $evidence->latitude, 0.000001);
        $this->assertEqualsWithDelta(106.84513, (float) $evidence->longitude, 0.000001);
        $this->assertNotNull($evidence->captured_at);
    }

    public function test_uploading_evidence_with_is_geotagged_true_saves_metadata_without_error(): void
    {
        Storage::fake('local');

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $task = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
        ]);

        $photo = UploadedFile::fake()->image('already-geotagged.jpg', 800, 600);
        $capturedAt = '2026-11-26T11:00:00+07:00';

        $response = $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::Before->value,
                'photos' => [$photo],
                'latitude' => -6.175392,
                'longitude' => 106.827153,
                'captured_at' => $capturedAt,
                'is_geotagged' => 1,
            ]);

        $response->assertCreated();

        $evidenceData = $response->json('evidences.0');
        $this->assertEqualsWithDelta(-6.175392, (float) $evidenceData['latitude'], 0.000001);
        $this->assertEqualsWithDelta(106.827153, (float) $evidenceData['longitude'], 0.000001);
        $this->assertStringEndsWith(' WIB', (string) $evidenceData['captured_at_formatted']);

        $evidence = TaskEvidence::query()->findOrFail($evidenceData['id']);
        $this->assertEqualsWithDelta(-6.175392, (float) $evidence->latitude, 0.000001);
        $this->assertEqualsWithDelta(106.827153, (float) $evidence->longitude, 0.000001);
        $this->assertTrue(Carbon::parse($capturedAt)->equalTo($evidence->captured_at));

        Storage::disk('local')->assertExists($evidence->file_path);
        $imageInfo = @getimagesizefromstring((string) Storage::disk('local')->get($evidence->file_path));
        $this->assertIsArray($imageInfo);
    }

    public function test_uploading_evidence_fails_validation_when_coordinates_are_out_of_range(): void
    {
        Storage::fake('local');

        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $task = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
        ]);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::Before->value,
                'photos' => [UploadedFile::fake()->image('invalid-lat-high.jpg')],
                'latitude' => 90.0001,
                'longitude' => 106.845599,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::Before->value,
                'photos' => [UploadedFile::fake()->image('invalid-lat-low.jpg')],
                'latitude' => -90.0001,
                'longitude' => 106.845599,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::After->value,
                'photos' => [UploadedFile::fake()->image('invalid-lng-high.jpg')],
                'latitude' => -6.2,
                'longitude' => 180.0001,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['longitude']);

        $this->actingAs($manpowerUser)
            ->postJson(route('ajax.my-tasks.evidences.store', $task), [
                'type' => EvidenceType::After->value,
                'photos' => [UploadedFile::fake()->image('invalid-lng-low.jpg')],
                'latitude' => -6.2,
                'longitude' => -180.0001,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['longitude']);

        $this->assertSame(0, TaskEvidence::query()->count());
    }

    public function test_views_render_google_maps_link_and_wib_timestamp_for_geotagged_evidences(): void
    {
        $admin = User::factory()->admin()->create();
        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $manpower = Manpower::factory()->create([
            'user_id' => $manpowerUser->id,
            'is_active' => true,
        ]);

        $capturedAt = Carbon::parse('2026-11-26 14:25:10', 'Asia/Jakarta');
        $expectedFormattedTime = $capturedAt->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s').' WIB';

        // 1. Task InProgress untuk GET /my-tasks
        $inProgressTask = Task::factory()->inProgress()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Tugas Aktif Geo-Tag',
            'scheduled_date' => now()->toDateString(),
        ]);

        TaskEvidence::query()->create([
            'task_id' => $inProgressTask->id,
            'uploaded_by' => $manpowerUser->id,
            'type' => EvidenceType::Before,
            'file_path' => 'task-evidences/'.$inProgressTask->id.'/before.jpg',
            'description' => 'Before GPS',
            'latitude' => -6.2087634,
            'longitude' => 106.845599,
            'captured_at' => $capturedAt,
        ]);

        $this->actingAs($manpowerUser)
            ->get(route('my-tasks.index'))
            ->assertOk()
            ->assertSee('maps.google.com/?q=', false)
            ->assertSee($expectedFormattedTime, false);

        // 2. Task WaitingApproval untuk GET /approvals dan GET /tasks/{task}
        $waitingTask = Task::factory()->create([
            'manpower_id' => $manpower->id,
            'title' => 'Tugas Menunggu Approval Geo-Tag',
            'status' => TaskStatus::WaitingApproval,
            'started_at' => now()->subMinutes(40),
            'submitted_at' => now()->subMinutes(5),
        ]);

        $beforeEv = TaskEvidence::query()->create([
            'task_id' => $waitingTask->id,
            'uploaded_by' => $manpowerUser->id,
            'type' => EvidenceType::Before,
            'file_path' => 'task-evidences/'.$waitingTask->id.'/before.jpg',
            'description' => 'Foto before approval',
            'latitude' => -6.2087634,
            'longitude' => 106.845599,
            'captured_at' => $capturedAt,
        ]);

        $afterEv = TaskEvidence::query()->create([
            'task_id' => $waitingTask->id,
            'uploaded_by' => $manpowerUser->id,
            'type' => EvidenceType::After,
            'file_path' => 'task-evidences/'.$waitingTask->id.'/after.jpg',
            'description' => 'Foto after approval',
            'latitude' => -6.21462,
            'longitude' => 106.84513,
            'captured_at' => $capturedAt->copy()->addMinutes(20),
        ]);

        $expectedAfterTime = $afterEv->captured_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s').' WIB';

        $this->actingAs($admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('maps.google.com/?q=', false)
            ->assertSee($expectedFormattedTime, false)
            ->assertSee($expectedAfterTime, false);

        $this->actingAs($admin)
            ->get(route('tasks.show', $waitingTask))
            ->assertOk()
            ->assertSee('https://maps.google.com/?q='.$beforeEv->latitude.','.$beforeEv->longitude, false)
            ->assertSee('https://maps.google.com/?q='.$afterEv->latitude.','.$afterEv->longitude, false)
            ->assertSee($expectedFormattedTime, false)
            ->assertSee($expectedAfterTime, false);
    }
}
