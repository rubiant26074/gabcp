<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Manpower;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManpowerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_manpower_index_displays_manpowers_and_supports_search(): void
    {
        Manpower::factory()->create([
            'name' => 'Budi Santoso',
            'code' => 'GA-101',
            'division' => 'Teknisi Listrik',
        ]);

        Manpower::factory()->create([
            'name' => 'Siti Aminah',
            'code' => 'GA-102',
            'division' => 'Kebersihan',
        ]);

        $this->actingAs($this->user)
            ->get(route('manpowers.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah');

        $this->actingAs($this->user)
            ->get(route('manpowers.index', ['search' => 'GA-101']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');
    }

    public function test_user_can_create_manpower(): void
    {
        $response = $this->actingAs($this->user)->post(route('manpowers.store'), [
            'name' => 'Andi Wijaya',
            'code' => 'GA-201',
            'division' => 'Teknisi AC',
            'phone' => '081234567890',
            'avatar_color' => '#10B981',
            'is_active' => '1',
            'notes' => 'Shift pagi',
        ]);

        $response->assertRedirect(route('manpowers.index'));
        $this->assertDatabaseHas('manpowers', [
            'name' => 'Andi Wijaya',
            'code' => 'GA-201',
            'division' => 'Teknisi AC',
            'is_active' => 1,
        ]);
    }

    public function test_user_can_view_edit_form_and_update_manpower(): void
    {
        $manpower = Manpower::factory()->create([
            'name' => 'Nama Lama',
            'code' => 'GA-301',
            'division' => 'Kurir',
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->get(route('manpowers.edit', $manpower))
            ->assertOk()
            ->assertSee('Nama Lama');

        $response = $this->actingAs($this->user)->put(route('manpowers.update', $manpower), [
            'name' => 'Nama Baru',
            'code' => 'GA-301',
            'division' => 'Teknisi Listrik',
            'phone' => '089876543210',
            'avatar_color' => '#3B82F6',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('manpowers.index'));
        $this->assertDatabaseHas('manpowers', [
            'id' => $manpower->id,
            'name' => 'Nama Baru',
            'division' => 'Teknisi Listrik',
            'is_active' => 0,
        ]);
    }

    public function test_user_can_delete_manpower(): void
    {
        $manpower = Manpower::factory()->create();

        $response = $this->actingAs($this->user)->delete(route('manpowers.destroy', $manpower));

        $response->assertRedirect(route('manpowers.index'));
        $this->assertSoftDeleted('manpowers', [
            'id' => $manpower->id,
        ]);
    }
}
