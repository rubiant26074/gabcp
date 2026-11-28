<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpower;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $this->manpower = User::factory()->create(['role' => UserRole::Manpower]);
    }

    public function test_guest_is_redirected_to_login_for_location_management_routes(): void
    {
        $location = Location::query()->firstOrFail();

        $this->get(route('locations.index'))->assertRedirect(route('login'));
        $this->get(route('locations.create'))->assertRedirect(route('login'));
        $this->post(route('locations.store'), [])->assertRedirect(route('login'));
        $this->get(route('locations.edit', $location))->assertRedirect(route('login'));
        $this->put(route('locations.update', $location), [])->assertRedirect(route('login'));
        $this->delete(route('locations.destroy', $location))->assertRedirect(route('login'));
    }

    public function test_manpower_receives_forbidden_for_location_management_routes(): void
    {
        $location = Location::query()->firstOrFail();

        $this->actingAs($this->manpower)
            ->get(route('locations.index'))
            ->assertForbidden();

        $this->actingAs($this->manpower)
            ->get(route('locations.create'))
            ->assertForbidden();

        $this->actingAs($this->manpower)
            ->post(route('locations.store'), [
                'name' => 'Lokasi Tidak Sah',
                'is_active' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($this->manpower)
            ->get(route('locations.edit', $location))
            ->assertForbidden();

        $this->actingAs($this->manpower)
            ->put(route('locations.update', $location), [
                'name' => 'Diubah Manpower',
                'is_active' => 0,
            ])
            ->assertForbidden();

        $this->actingAs($this->manpower)
            ->delete(route('locations.destroy', $location))
            ->assertForbidden();
    }

    public function test_admin_and_supervisor_can_view_and_search_locations(): void
    {
        foreach ([$this->admin, $this->supervisor] as $actor) {
            $this->actingAs($actor)
                ->get(route('locations.index'))
                ->assertOk()
                ->assertSee('Pabrik Deltamas')
                ->assertSee('Gudang MBJ');

            $this->actingAs($actor)
                ->get(route('locations.index', ['search' => 'Deltamas']))
                ->assertOk()
                ->assertSee('Pabrik Deltamas')
                ->assertDontSee('Gudang MBJ');
        }
    }

    public function test_admin_and_supervisor_can_create_location(): void
    {
        foreach ([$this->admin, $this->supervisor] as $index => $actor) {
            $this->actingAs($actor)
                ->get(route('locations.create'))
                ->assertOk();

            $name = 'Gudang Ekspansi '.($index + 1);

            $this->actingAs($actor)
                ->post(route('locations.store'), [
                    'name' => $name,
                    'is_active' => 1,
                ])
                ->assertRedirect(route('locations.index'));

            $this->assertDatabaseHas('locations', [
                'name' => $name,
                'is_active' => true,
            ]);
        }
    }

    public function test_admin_and_supervisor_can_update_and_deactivate_location(): void
    {
        $locationAdmin = Location::query()->create([
            'name' => 'Lokasi Awal Admin',
            'is_active' => true,
        ]);

        $locationSupervisor = Location::query()->create([
            'name' => 'Lokasi Awal Supervisor',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('locations.edit', $locationAdmin))
            ->assertOk();

        $this->actingAs($this->admin)
            ->put(route('locations.update', $locationAdmin), [
                'name' => 'Lokasi Nonaktif Admin',
                'is_active' => 0,
            ])
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('locations', [
            'id' => $locationAdmin->id,
            'name' => 'Lokasi Nonaktif Admin',
            'is_active' => false,
        ]);

        $this->actingAs($this->supervisor)
            ->put(route('locations.update', $locationSupervisor), [
                'name' => 'Lokasi Nonaktif Supervisor',
                'is_active' => 0,
            ])
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('locations', [
            'id' => $locationSupervisor->id,
            'name' => 'Lokasi Nonaktif Supervisor',
            'is_active' => false,
        ]);
    }

    public function test_admin_and_supervisor_can_delete_location_and_linked_tasks_remain_safe_with_null_location_id(): void
    {
        $locationForAdmin = Location::query()->create([
            'name' => 'Lokasi Hapus Admin',
            'is_active' => true,
        ]);
        $taskForAdmin = Task::factory()->create([
            'location_id' => $locationForAdmin->id,
            'title' => 'Tugas Lokasi Admin',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('locations.destroy', $locationForAdmin))
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseMissing('locations', ['id' => $locationForAdmin->id]);
        $this->assertDatabaseHas('tasks', [
            'id' => $taskForAdmin->id,
            'title' => 'Tugas Lokasi Admin',
            'location_id' => null,
        ]);

        $locationForSupervisor = Location::query()->create([
            'name' => 'Lokasi Hapus Supervisor',
            'is_active' => true,
        ]);
        $taskForSupervisor = Task::factory()->create([
            'location_id' => $locationForSupervisor->id,
            'title' => 'Tugas Lokasi Supervisor',
        ]);

        $this->actingAs($this->supervisor)
            ->delete(route('locations.destroy', $locationForSupervisor))
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseMissing('locations', ['id' => $locationForSupervisor->id]);
        $this->assertDatabaseHas('tasks', [
            'id' => $taskForSupervisor->id,
            'title' => 'Tugas Lokasi Supervisor',
            'location_id' => null,
        ]);
    }
}
