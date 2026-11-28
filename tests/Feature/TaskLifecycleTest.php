<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskLifecycleTest extends TestCase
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

    public function test_create_adhoc_task_with_auto_start_false_creates_pending_task(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('ajax.tasks.adhoc'), [
            'manpower_id' => $this->manpower->id,
            'title' => 'Perbaikan Lampu Lobby',
            'description' => 'Lampu berkedip di pintu masuk',
            'estimated_minutes' => 45,
            'auto_start' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('task.status', TaskStatus::Pending->value)
            ->assertJsonPath('warning', null);

        $this->assertDatabaseHas('tasks', [
            'manpower_id' => $this->manpower->id,
            'title' => 'Perbaikan Lampu Lobby',
            'status' => TaskStatus::Pending->value,
            'started_at' => null,
            'target_finish_at' => null,
        ]);
    }

    public function test_create_adhoc_task_with_auto_start_true_starts_task_and_computes_target_finish_at(): void
    {
        Carbon::setTestNow('2026-05-10 09:00:00');

        try {
            $response = $this->actingAs($this->user)->postJson(route('ajax.tasks.adhoc'), [
                'manpower_id' => $this->manpower->id,
                'title' => 'Perbaikan AC Ruang Meeting',
                'estimated_minutes' => 30,
                'auto_start' => true,
            ]);

            $response->assertCreated()
                ->assertJsonPath('task.status', TaskStatus::InProgress->value)
                ->assertJsonPath('warning', null);

            $task = Task::query()->firstOrFail();
            $this->assertNotNull($task->started_at);
            $this->assertNotNull($task->target_finish_at);
            $this->assertSame(
                $task->started_at->copy()->addMinutes(30)->toIso8601String(),
                $task->target_finish_at->toIso8601String()
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pending_task_can_be_started_and_second_concurrent_start_returns_409_conflict(): void
    {
        $firstTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 20,
        ]);

        $secondTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 25,
        ]);

        // Start tugas pertama -> sukses
        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.start', $firstTask))
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::InProgress->value);

        // Start tugas kedua untuk manpower yang sama -> 409 Conflict
        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.start', $secondTask))
            ->assertStatus(409);

        $this->assertSame(TaskStatus::Pending, $secondTask->fresh()->status);
    }

    public function test_task_complete_and_cancel_transitions_and_invalid_transition_409(): void
    {
        $task = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::Pending,
            'estimated_minutes' => 15,
        ]);

        // Complete saat masih pending -> 409 Conflict
        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.complete', $task), ['notes' => 'Coba paksa selesai'])
            ->assertStatus(409);

        // Start -> in_progress
        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.start', $task))
            ->assertOk();

        // Complete saat in_progress -> sukses
        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.complete', $task), ['notes' => 'Sudah beres'])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::Completed->value)
            ->assertJsonPath('task.notes', 'Sudah beres');

        // Start atau Cancel setelah completed -> 409 Conflict
        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.start', $task))
            ->assertStatus(409);

        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.cancel', $task), ['notes' => 'Batal'])
            ->assertStatus(409);

        // Task baru status pending dapat di-cancel
        $pendingTask = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.cancel', $pendingTask), ['notes' => 'Tidak jadi dikerjakan'])
            ->assertOk()
            ->assertJsonPath('task.status', TaskStatus::Cancelled->value);

        // Cancel ulang -> 409 Conflict
        $this->actingAs($this->user)
            ->postJson(route('ajax.tasks.cancel', $pendingTask))
            ->assertStatus(409);
    }
}
