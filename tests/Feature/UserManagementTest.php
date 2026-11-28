<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Manpower;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@example.com',
            'role' => UserRole::Admin,
        ]);
    }

    public function test_guest_is_redirected_to_login_for_user_management_routes(): void
    {
        $targetUser = User::factory()->create();

        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->get(route('users.create'))->assertRedirect(route('login'));
        $this->post(route('users.store'), [])->assertRedirect(route('login'));
        $this->get(route('users.edit', $targetUser))->assertRedirect(route('login'));
        $this->put(route('users.update', $targetUser), [])->assertRedirect(route('login'));
        $this->delete(route('users.destroy', $targetUser))->assertRedirect(route('login'));
    }

    public function test_supervisor_and_manpower_receive_forbidden_for_all_user_management_routes(): void
    {
        $supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $targetUser = User::factory()->create(['role' => UserRole::Supervisor]);

        foreach ([$supervisor, $manpowerUser] as $actor) {
            $this->actingAs($actor)->get(route('users.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('users.create'))->assertForbidden();
            $this->actingAs($actor)->post(route('users.store'), [
                'name' => 'Unauthorized',
                'email' => 'unauth@example.com',
                'role' => UserRole::Manpower->value,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertForbidden();
            $this->actingAs($actor)->get(route('users.edit', $targetUser))->assertForbidden();
            $this->actingAs($actor)->put(route('users.update', $targetUser), [
                'name' => 'Updated Name',
                'email' => $targetUser->email,
                'role' => UserRole::Supervisor->value,
            ])->assertForbidden();
            $this->actingAs($actor)->delete(route('users.destroy', $targetUser))->assertForbidden();
        }
    }

    public function test_admin_can_view_users_index_and_filter_by_search_and_role(): void
    {
        User::factory()->create([
            'name' => 'Budi Supervisor',
            'email' => 'budi.spv@example.com',
            'role' => UserRole::Supervisor,
        ]);

        User::factory()->create([
            'name' => 'Siti Manpower',
            'email' => 'siti.mp@example.com',
            'role' => UserRole::Manpower,
        ]);

        $this->actingAs($this->admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Admin Utama')
            ->assertSee('Budi Supervisor')
            ->assertSee('Siti Manpower');

        $this->actingAs($this->admin)
            ->get(route('users.index', ['search' => 'budi.spv']))
            ->assertOk()
            ->assertSee('Budi Supervisor')
            ->assertDontSee('Siti Manpower');

        $this->actingAs($this->admin)
            ->get(route('users.index', ['role' => UserRole::Manpower->value]))
            ->assertOk()
            ->assertSee('Siti Manpower')
            ->assertDontSee('budi.spv@example.com')
            ->assertDontSee('admin@example.com');
    }

    public function test_admin_can_create_supervisor_and_manpower_user_with_linked_manpower(): void
    {
        $this->actingAs($this->admin)
            ->get(route('users.create'))
            ->assertOk();

        $supervisorResponse = $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Supervisor Baru',
            'email' => 'spv.baru@example.com',
            'role' => UserRole::Supervisor->value,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $supervisorResponse->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'name' => 'Supervisor Baru',
            'email' => 'spv.baru@example.com',
            'role' => UserRole::Supervisor->value,
        ]);

        $manpower = Manpower::factory()->create([
            'name' => 'Teknisi Andi',
            'user_id' => null,
            'is_active' => true,
        ]);

        $manpowerResponse = $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Andi Akun',
            'email' => 'andi.mp@example.com',
            'role' => UserRole::Manpower->value,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'manpower_id' => $manpower->id,
        ]);

        $manpowerResponse->assertRedirect(route('users.index'));

        $createdUser = User::query()->where('email', 'andi.mp@example.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertSame(UserRole::Manpower->value, $createdUser->role);
        $this->assertTrue(Hash::check('secret123', $createdUser->password));

        $this->assertDatabaseHas('manpowers', [
            'id' => $manpower->id,
            'user_id' => $createdUser->id,
        ]);
    }

    public function test_admin_can_update_user_without_changing_password_and_manage_manpower_link(): void
    {
        $managedUser = User::factory()->create([
            'name' => 'Teknisi Lama',
            'email' => 'teknisi.lama@example.com',
            'role' => UserRole::Manpower,
            'password' => 'old-password-123',
        ]);

        $manpowerA = Manpower::factory()->create([
            'user_id' => $managedUser->id,
            'is_active' => true,
        ]);
        $manpowerB = Manpower::factory()->create([
            'user_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('users.edit', $managedUser))
            ->assertOk()
            ->assertSee('Teknisi Lama');

        // Update tanpa mengganti password & pindahkan tautan manpower A -> B
        $response = $this->actingAs($this->admin)->put(route('users.update', $managedUser), [
            'name' => 'Teknisi Baru',
            'email' => 'teknisi.baru@example.com',
            'role' => UserRole::Manpower->value,
            'password' => '',
            'password_confirmation' => '',
            'manpower_id' => $manpowerB->id,
        ]);

        $response->assertRedirect(route('users.index'));

        $managedUser->refresh();
        $this->assertSame('Teknisi Baru', $managedUser->name);
        $this->assertSame('teknisi.baru@example.com', $managedUser->email);
        $this->assertTrue(Hash::check('old-password-123', $managedUser->password));

        $this->assertDatabaseHas('manpowers', [
            'id' => $manpowerA->id,
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('manpowers', [
            'id' => $manpowerB->id,
            'user_id' => $managedUser->id,
        ]);

        // Ganti password & ubah role ke supervisor -> tautan manpower B otomatis dilepas
        $roleChangeResponse = $this->actingAs($this->admin)->put(route('users.update', $managedUser), [
            'name' => 'Naik Jabatan',
            'email' => 'teknisi.baru@example.com',
            'role' => UserRole::Supervisor->value,
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
            'manpower_id' => $manpowerB->id,
        ]);

        $roleChangeResponse->assertRedirect(route('users.index'));

        $managedUser->refresh();
        $this->assertSame(UserRole::Supervisor->value, $managedUser->role);
        $this->assertTrue(Hash::check('new-password-456', $managedUser->password));
        $this->assertDatabaseHas('manpowers', [
            'id' => $manpowerB->id,
            'user_id' => null,
        ]);
    }

    public function test_admin_cannot_delete_self_or_demote_own_role(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('users.destroy', $this->admin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
        ]);

        $demoteResponse = $this->actingAs($this->admin)
            ->from(route('users.edit', $this->admin))
            ->put(route('users.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => UserRole::Supervisor->value,
            ]);

        $demoteResponse->assertRedirect(route('users.edit', $this->admin));
        $demoteResponse->assertSessionHasErrors('role');

        $this->admin->refresh();
        $this->assertSame(UserRole::Admin->value, $this->admin->role);
    }

    public function test_admin_can_delete_other_user_and_unlink_associated_manpower(): void
    {
        $otherUser = User::factory()->create([
            'role' => UserRole::Manpower,
        ]);

        $manpower = Manpower::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('users.destroy', $otherUser));

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', [
            'id' => $otherUser->id,
        ]);
        $this->assertDatabaseHas('manpowers', [
            'id' => $manpower->id,
            'user_id' => null,
        ]);
    }
}
