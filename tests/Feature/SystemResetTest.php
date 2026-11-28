<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\FixedSchedule;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_reset_database(): void
    {
        $response = $this->post(route('system.reset-database'), [
            'confirmation' => 'RESET',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_supervisor_is_forbidden_from_resetting_database(): void
    {
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $manpower = Manpower::factory()->create();

        $response = $this->actingAs($supervisor)->post(route('system.reset-database'), [
            'confirmation' => 'RESET',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('manpowers', ['id' => $manpower->id]);
    }

    public function test_admin_must_provide_exact_reset_confirmation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $manpower = Manpower::factory()->create();

        $response = $this->actingAs($admin)->post(route('system.reset-database'), [
            'confirmation' => 'reset',
        ]);

        $response->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('manpowers', ['id' => $manpower->id]);
    }

    public function test_admin_can_reset_database_back_to_zero_while_preserving_users(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $manpower = Manpower::factory()->create();
        $schedule = FixedSchedule::factory()->create(['manpower_id' => $manpower->id]);
        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'fixed_schedule_id' => $schedule->id,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post(route('system.reset-database'), [
            'confirmation' => 'RESET',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertSame(0, Task::query()->count());
        $this->assertSame(0, FixedSchedule::withTrashed()->count());
        $this->assertSame(0, Manpower::withTrashed()->count());
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_artisan_reset_command_clears_operational_data_back_to_zero(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $manpower = Manpower::factory()->create();
        $schedule = FixedSchedule::factory()->create(['manpower_id' => $manpower->id]);
        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'fixed_schedule_id' => $schedule->id,
            'created_by' => $admin->id,
        ]);

        $this->artisan('app:reset-data', ['--force' => true])
            ->assertExitCode(0);

        $this->assertSame(0, Task::query()->count());
        $this->assertSame(0, FixedSchedule::withTrashed()->count());
        $this->assertSame(0, Manpower::withTrashed()->count());
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
