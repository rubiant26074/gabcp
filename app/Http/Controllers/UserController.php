<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Manpower;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly ActivityLogService $activityLogService = new ActivityLogService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with(['manpower', 'rbacRole'])
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(function ($q) use ($request): void {
                    $term = '%'.$request->string('search')->toString().'%';
                    $q->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                })
            )
            ->when(
                $request->filled('role'),
                fn ($query) => $query->where('role', $request->string('role')->toString())
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => $this->availableRoles(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $availableManpowers = Manpower::query()
            ->active()
            ->whereNull('user_id')
            ->orderBy('name')
            ->get();

        return view('users.create', [
            'roles' => $this->availableRoles(),
            'availableManpowers' => $availableManpowers,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'password' => $validated['password'],
                'email_verified_at' => now(),
            ]);

            if ($validated['role'] === UserRole::Manpower->value && ! empty($validated['manpower_id'])) {
                Manpower::query()
                    ->whereKey((int) $validated['manpower_id'])
                    ->whereNull('user_id')
                    ->update(['user_id' => $user->id]);
            }

            return $user;
        });

        $this->activityLogService->record(
            'user.created',
            "Menambahkan pengguna baru \"{$user->name}\" ({$user->email}).",
            $user,
            ['role' => $user->role],
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $availableManpowers = Manpower::query()
            ->active()
            ->where(function ($query) use ($user): void {
                $query->whereNull('user_id')
                    ->orWhere('user_id', $user->id);
            })
            ->orderBy('name')
            ->get();

        return view('users.edit', [
            'managedUser' => $user->load(['manpower', 'rbacRole']),
            'roles' => $this->availableRoles(),
            'availableManpowers' => $availableManpowers,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();

        if ($request->user()?->id === $user->id && $validated['role'] !== UserRole::Admin->value) {
            return back()
                ->withInput()
                ->withErrors([
                    'role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.',
                ]);
        }

        DB::transaction(function () use ($request, $user, $validated): void {
            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ];

            if ($request->filled('password')) {
                $payload['password'] = $validated['password'];
            }

            $user->update($payload);

            if ($validated['role'] !== UserRole::Manpower->value) {
                Manpower::query()
                    ->where('user_id', $user->id)
                    ->update(['user_id' => null]);

                return;
            }

            $manpowerId = isset($validated['manpower_id']) ? (int) $validated['manpower_id'] : null;

            Manpower::query()
                ->where('user_id', $user->id)
                ->when($manpowerId !== null, fn ($query) => $query->where('id', '!=', $manpowerId))
                ->update(['user_id' => null]);

            if ($manpowerId !== null) {
                Manpower::query()
                    ->whereKey($manpowerId)
                    ->where(function ($query) use ($user): void {
                        $query->whereNull('user_id')
                            ->orWhere('user_id', $user->id);
                    })
                    ->update(['user_id' => $user->id]);
            }
        });

        $this->activityLogService->record(
            'user.updated',
            "Memperbarui akun pengguna \"{$user->name}\" ({$user->email}).",
            $user,
            ['role' => $user->role],
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $userId = $user->id;
        $userName = $user->name;
        $userEmail = $user->email;

        DB::transaction(function () use ($user): void {
            Manpower::query()
                ->where('user_id', $user->id)
                ->update(['user_id' => null]);

            $user->delete();
        });

        $this->activityLogService->record(
            'user.deleted',
            "Menghapus akun pengguna \"{$userName}\" ({$userEmail}).",
            null,
            [
                'deleted_user_id' => $userId,
                'email' => $userEmail,
            ],
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

    /**
     * @return Collection<int, Role>
     */
    private function availableRoles(): Collection
    {
        return Role::query()
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }
}
