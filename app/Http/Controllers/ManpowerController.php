<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Manpower\StoreManpowerRequest;
use App\Http\Requests\Manpower\UpdateManpowerRequest;
use App\Models\Manpower;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ManpowerController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Manpower::class);

        $manpowers = Manpower::query()
            ->with('user')
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(function ($q) use ($request): void {
                    $term = '%'.$request->string('search')->toString().'%';
                    $q->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('division', 'like', $term);
                })
            )
            ->when(
                $request->filled('division'),
                fn ($query) => $query->where('division', $request->string('division')->toString())
            )
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('manpowers.index', [
            'manpowers' => $manpowers,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Manpower::class);

        return view('manpowers.create');
    }

    public function store(StoreManpowerRequest $request): RedirectResponse
    {
        $this->authorize('create', Manpower::class);

        $validated = $request->validated();
        $manpowerData = Arr::except($validated, ['account_email', 'account_password']);
        $manpowerData['avatar_color'] = $manpowerData['avatar_color'] ?? '#3B82F6';
        $manpowerData['is_active'] = $request->boolean('is_active', true);

        $accountEmail = trim((string) ($validated['account_email'] ?? ''));
        $accountPassword = (string) ($validated['account_password'] ?? '');

        DB::transaction(function () use ($manpowerData, $accountEmail, $accountPassword): void {
            if ($accountEmail !== '') {
                $user = User::query()->create([
                    'name' => $manpowerData['name'],
                    'email' => $accountEmail,
                    'password' => $accountPassword,
                    'role' => UserRole::Manpower,
                    'email_verified_at' => now(),
                ]);

                $manpowerData['user_id'] = $user->id;
            }

            Manpower::query()->create($manpowerData);
        });

        return redirect()
            ->route('manpowers.index')
            ->with('success', 'Data manpower berhasil ditambahkan.');
    }

    public function show(Manpower $manpower): View
    {
        $this->authorize('view', $manpower);

        $manpower->load([
            'user',
            'fixedSchedules' => fn ($q) => $q->orderBy('start_time'),
            'tasks' => fn ($q) => $q->latest('scheduled_date')->limit(20),
        ]);

        return view('manpowers.show', [
            'manpower' => $manpower,
        ]);
    }

    public function edit(Manpower $manpower): View
    {
        $this->authorize('update', $manpower);

        $manpower->load('user');

        return view('manpowers.edit', [
            'manpower' => $manpower,
        ]);
    }

    public function update(UpdateManpowerRequest $request, Manpower $manpower): RedirectResponse
    {
        $this->authorize('update', $manpower);

        $validated = $request->validated();
        $manpowerData = Arr::except($validated, ['account_email', 'account_password', 'unlink_account']);
        $manpowerData['is_active'] = $request->boolean('is_active');

        $accountEmail = trim((string) ($validated['account_email'] ?? ''));
        $accountPassword = (string) ($validated['account_password'] ?? '');
        $unlinkAccount = $request->boolean('unlink_account');

        DB::transaction(function () use ($manpower, $manpowerData, $accountEmail, $accountPassword, $unlinkAccount): void {
            $manpower->load('user');

            if ($unlinkAccount) {
                $manpowerData['user_id'] = null;
            } elseif ($manpower->user !== null) {
                if ($accountEmail !== '') {
                    $userUpdate = [
                        'name' => $manpowerData['name'],
                        'email' => $accountEmail,
                    ];

                    if ($accountPassword !== '') {
                        $userUpdate['password'] = $accountPassword;
                    }

                    $manpower->user->update($userUpdate);
                }
            } elseif ($accountEmail !== '') {
                $user = User::query()->create([
                    'name' => $manpowerData['name'],
                    'email' => $accountEmail,
                    'password' => $accountPassword,
                    'role' => UserRole::Manpower,
                    'email_verified_at' => now(),
                ]);

                $manpowerData['user_id'] = $user->id;
            }

            $manpower->update($manpowerData);
        });

        return redirect()
            ->route('manpowers.index')
            ->with('success', 'Data manpower berhasil diperbarui.');
    }

    public function destroy(Manpower $manpower): RedirectResponse
    {
        $this->authorize('delete', $manpower);

        $manpower->delete();

        return redirect()
            ->route('manpowers.index')
            ->with('success', 'Data manpower berhasil dihapus.');
    }
}
