<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    /**
     * @var list<string>
     */
    private const BADGE_COLORS = [
        'purple',
        'blue',
        'teal',
        'emerald',
        'amber',
        'rose',
        'indigo',
        'slate',
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->when(
                $request->filled('search'),
                function ($query) use ($request): void {
                    $term = '%'.$request->string('search')->toString().'%';
                    $query->where(function ($q) use ($term): void {
                        $q->where('name', 'like', $term)
                            ->orWhere('slug', 'like', $term)
                            ->orWhere('description', 'like', $term);
                    });
                }
            )
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('roles.index', [
            'roles' => $roles,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Role::class);

        return view('roles.create', [
            'permissionGroups' => $this->groupedPermissions(),
            'badgeColors' => self::BADGE_COLORS,
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->authorize('create', Role::class);

        $validated = $request->validated();
        $permissionIds = $this->resolvePermissionIds($validated['permissions'] ?? []);

        $role = DB::transaction(function () use ($validated, $permissionIds): Role {
            $role = Role::query()->create([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'badge_color' => $validated['badge_color'],
                'description' => $validated['description'] ?? null,
                'is_system' => false,
            ]);

            $role->permissions()->sync($permissionIds);

            return $role;
        });

        $this->activityLogService->record(
            'role.created',
            "Menambahkan role baru \"{$role->name}\" ({$role->slug}).",
            $role,
            [
                'slug' => $role->slug,
                'permissions_count' => count($permissionIds),
            ],
        );

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role baru berhasil ditambahkan.');
    }

    public function edit(Role $role): View
    {
        $this->authorize('update', $role);

        $role->load('permissions:id,slug');

        return view('roles.edit', [
            'role' => $role,
            'selectedPermissionIds' => $role->permissions->pluck('id')->all(),
            'permissionGroups' => $this->groupedPermissions(),
            'badgeColors' => self::BADGE_COLORS,
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        $validated = $request->validated();
        $permissionIds = $this->resolvePermissionIds($validated['permissions'] ?? []);

        DB::transaction(function () use ($role, $validated, $permissionIds): void {
            $oldSlug = $role->slug;
            $newSlug = $role->is_system ? $role->slug : $validated['slug'];

            $role->update([
                'name' => $validated['name'],
                'slug' => $newSlug,
                'badge_color' => $validated['badge_color'],
                'description' => $validated['description'] ?? null,
            ]);

            if ($oldSlug !== $newSlug) {
                $role->users()->update(['role' => $newSlug]);
            }

            $role->permissions()->sync($permissionIds);
        });

        $this->activityLogService->record(
            'role.updated',
            "Memperbarui role \"{$role->name}\" ({$role->slug}).",
            $role,
            [
                'slug' => $role->slug,
                'permissions_count' => count($permissionIds),
            ],
        );

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('roles.manage') ?? false, 403);

        if ($role->is_system) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'Role sistem bawaan tidak dapat dihapus.');
        }

        if ($role->users()->exists()) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'Role tidak dapat dihapus karena masih digunakan oleh akun pengguna.');
        }

        $this->authorize('delete', $role);

        $roleId = $role->id;
        $roleName = $role->name;
        $roleSlug = $role->slug;

        $role->delete();

        $this->activityLogService->record(
            'role.deleted',
            "Menghapus role \"{$roleName}\" ({$roleSlug}).",
            null,
            [
                'role_id' => $roleId,
                'slug' => $roleSlug,
            ],
        );

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role berhasil dihapus.');
    }

    /**
     * @return Collection<string, Collection<int, Permission>>
     */
    private function groupedPermissions(): Collection
    {
        return Permission::query()
            ->orderBy('group')
            ->orderBy('id')
            ->get()
            ->groupBy('group');
    }

    /**
     * @param  array<int, int|string>  $permissions
     * @return list<int>
     */
    private function resolvePermissionIds(array $permissions): array
    {
        if ($permissions === []) {
            return [];
        }

        $ids = [];
        $slugs = [];

        foreach ($permissions as $item) {
            if (is_numeric($item)) {
                $ids[] = (int) $item;
            } else {
                $slugs[] = (string) $item;
            }
        }

        if ($slugs !== []) {
            $resolvedFromSlugs = Permission::query()
                ->whereIn('slug', $slugs)
                ->pluck('id')
                ->all();

            $ids = [...$ids, ...$resolvedFromSlugs];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }
}
