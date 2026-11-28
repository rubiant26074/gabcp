<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAndRbacTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->supervisor = User::factory()->create(['role' => 'supervisor']);
        $this->manpowerUser = User::factory()->create(['role' => 'manpower']);
    }

    public function test_guest_is_redirected_to_login_for_role_routes(): void
    {
        $role = Role::query()->where('slug', 'supervisor')->firstOrFail();

        $this->get(route('roles.index'))->assertRedirect(route('login'));
        $this->get(route('roles.create'))->assertRedirect(route('login'));
        $this->post(route('roles.store'), [])->assertRedirect(route('login'));
        $this->get(route('roles.edit', $role))->assertRedirect(route('login'));
        $this->put(route('roles.update', $role), [])->assertRedirect(route('login'));
        $this->delete(route('roles.destroy', $role))->assertRedirect(route('login'));
    }

    public function test_supervisor_and_manpower_are_forbidden_from_role_routes(): void
    {
        $role = Role::query()->where('slug', 'supervisor')->firstOrFail();

        foreach ([$this->supervisor, $this->manpowerUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('roles.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('roles.create'))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('roles.store'), [
                'name' => 'Unauthorized Role',
                'badge_color' => 'slate',
            ])->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('roles.edit', $role))->assertForbidden();
            $this->actingAs($nonAdmin)->put(route('roles.update', $role), [
                'name' => 'Modified Role',
                'badge_color' => 'slate',
            ])->assertForbidden();
            $this->actingAs($nonAdmin)->delete(route('roles.destroy', $role))->assertForbidden();
        }
    }

    public function test_role_and_user_views_render_without_blade_errors(): void
    {
        $role = Role::query()->where('slug', 'supervisor')->firstOrFail();

        $this->actingAs($this->admin)->get(route('roles.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('roles.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('roles.edit', $role))->assertOk();

        $this->actingAs($this->admin)->get(route('users.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('users.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('users.edit', $this->supervisor))->assertOk();
    }

    public function test_admin_can_crud_custom_role_with_search_auto_slug_and_permissions(): void
    {
        $dashboardPerm = Permission::query()->where('slug', 'dashboard.view')->firstOrFail();
        $reportsPerm = Permission::query()->where('slug', 'reports.view')->firstOrFail();
        $approvalsPerm = Permission::query()->where('slug', 'approvals.view')->firstOrFail();

        // Store with empty slug -> auto-slug generated from name
        $storeResponse = $this->actingAs($this->admin)->post(route('roles.store'), [
            'name' => 'Auditor Lapangan',
            'slug' => '',
            'badge_color' => 'teal',
            'description' => 'Memantau dashboard dan laporan operasional.',
            'permissions' => [$dashboardPerm->id, $reportsPerm->id],
        ]);

        $storeResponse->assertRedirect(route('roles.index'));

        $customRole = Role::query()->where('slug', 'auditor-lapangan')->first();
        $this->assertNotNull($customRole);
        $this->assertFalse($customRole->is_system);
        $this->assertSame('Auditor Lapangan', $customRole->name);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'reports.view'],
            $customRole->permissions()->pluck('slug')->all()
        );

        // Index + search
        $this->actingAs($this->admin)
            ->get(route('roles.index', ['search' => 'Auditor']))
            ->assertOk()
            ->assertSee('Auditor Lapangan')
            ->assertViewHas('roles', fn ($roles) => $roles->count() === 1 && $roles->first()->slug === 'auditor-lapangan');

        // Edit & Update permissions
        $this->actingAs($this->admin)
            ->get(route('roles.edit', $customRole))
            ->assertOk()
            ->assertSee('Auditor Lapangan');

        $updateResponse = $this->actingAs($this->admin)->put(route('roles.update', $customRole), [
            'name' => 'Auditor Senior',
            'slug' => 'auditor-senior',
            'badge_color' => 'indigo',
            'description' => 'Updated description',
            'permissions' => [$dashboardPerm->id, $reportsPerm->id, $approvalsPerm->id],
        ]);

        $updateResponse->assertRedirect(route('roles.index'));

        $customRole->refresh();
        $this->assertSame('Auditor Senior', $customRole->name);
        $this->assertSame('auditor-senior', $customRole->slug);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'reports.view', 'approvals.view'],
            $customRole->permissions()->pluck('slug')->all()
        );

        // Delete unused custom role
        $deleteResponse = $this->actingAs($this->admin)->delete(route('roles.destroy', $customRole));
        $deleteResponse->assertRedirect(route('roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_system_roles_and_roles_assigned_to_users_cannot_be_deleted(): void
    {
        $systemRole = Role::query()->where('slug', 'supervisor')->firstOrFail();

        $systemDeleteResponse = $this->actingAs($this->admin)->delete(route('roles.destroy', $systemRole));
        $systemDeleteResponse->assertRedirect(route('roles.index'));
        $systemDeleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);

        // Custom role assigned to a user cannot be deleted
        $customRole = Role::query()->create([
            'name' => 'Koordinator Shift',
            'slug' => 'koordinator-shift',
            'badge_color' => 'amber',
            'is_system' => false,
        ]);
        User::factory()->create(['role' => 'koordinator-shift']);

        $assignedDeleteResponse = $this->actingAs($this->admin)->delete(route('roles.destroy', $customRole));
        $assignedDeleteResponse->assertRedirect(route('roles.index'));
        $assignedDeleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['id' => $customRole->id]);
    }

    public function test_dynamic_rbac_enforcement_for_custom_hrd_viewer_role(): void
    {
        $dashboardPerm = Permission::query()->where('slug', 'dashboard.view')->firstOrFail();
        $reportsPerm = Permission::query()->where('slug', 'reports.view')->firstOrFail();
        $approvalsPerm = Permission::query()->where('slug', 'approvals.view')->firstOrFail();

        // 1. Buat role kustom HRD Viewer hanya dengan dashboard.view & reports.view
        $this->actingAs($this->admin)->post(route('roles.store'), [
            'name' => 'HRD Viewer',
            'slug' => '',
            'badge_color' => 'emerald',
            'description' => 'Hanya melihat dashboard dan laporan.',
            'permissions' => [$dashboardPerm->id, $reportsPerm->id],
        ])->assertRedirect(route('roles.index'));

        $hrdRole = Role::query()->where('slug', 'hrd-viewer')->firstOrFail();

        // 2. Buat user baru dengan role hrd-viewer via POST /users
        $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Staf HRD',
            'email' => 'hrd.viewer@example.com',
            'role' => 'hrd-viewer',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('users.index'));

        $hrdUser = User::query()->where('email', 'hrd.viewer@example.com')->firstOrFail();
        $this->assertSame('hrd-viewer', $hrdUser->role);
        $this->assertSame($hrdRole->id, $hrdUser->role_id);

        // 3. Login sebagai user hrd-viewer -> diarahkan ke /dashboard
        $this->post(route('logout'));

        $loginResponse = $this->post(route('login.store'), [
            'email' => 'hrd.viewer@example.com',
            'password' => 'secret123',
        ]);
        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($hrdUser);

        // 4. Dapat mengakses /dashboard & /reports (200 OK)
        $this->actingAs($hrdUser)->get(route('dashboard'))->assertOk();
        $this->actingAs($hrdUser)->get(route('reports.index'))->assertOk();

        // 5. Mendapat 403 Forbidden pada endpoint di luar permission-nya
        $this->actingAs($hrdUser)->get(route('manpowers.index'))->assertForbidden();
        $this->actingAs($hrdUser)->get(route('locations.index'))->assertForbidden();
        $this->actingAs($hrdUser)->get(route('assets.index'))->assertForbidden();
        $this->actingAs($hrdUser)->get(route('approvals.index'))->assertForbidden();
        $this->actingAs($hrdUser)->get(route('users.index'))->assertForbidden();
        $this->actingAs($hrdUser)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($hrdUser)->get(route('settings.notifications.edit'))->assertForbidden();

        // 6. Perbarui permission role hrd-viewer (tambah approvals.view)
        $this->actingAs($this->admin)->put(route('roles.update', $hrdRole), [
            'name' => 'HRD Viewer',
            'slug' => 'hrd-viewer',
            'badge_color' => 'emerald',
            'description' => 'Melihat dashboard, laporan, dan approval.',
            'permissions' => [$dashboardPerm->id, $reportsPerm->id, $approvalsPerm->id],
        ])->assertRedirect(route('roles.index'));

        // Pastikan user yang di-refresh / request baru kini bisa mengakses /approvals (200 OK)
        $freshHrdUser = $hrdUser->fresh();
        $this->assertNotNull($freshHrdUser);
        $this->actingAs($freshHrdUser)->get(route('approvals.index'))->assertOk();
    }
}
