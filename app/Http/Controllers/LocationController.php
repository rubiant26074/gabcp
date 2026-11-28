<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Models\Location;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LocationController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Location::class);

        $locations = Location::query()
            ->withCount(['tasks', 'fixedSchedules'])
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(
                    'name',
                    'like',
                    '%'.$request->string('search')->toString().'%'
                )
            )
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('locations.index', [
            'locations' => $locations,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Location::class);

        return view('locations.create');
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $this->authorize('create', Location::class);

        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        Location::query()->create($validated);

        return redirect()
            ->route('locations.index')
            ->with('success', 'Data lokasi berhasil ditambahkan.');
    }

    public function edit(Location $location): View
    {
        $this->authorize('update', $location);

        return view('locations.edit', [
            'location' => $location,
        ]);
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $this->authorize('update', $location);

        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', false);

        $location->update($validated);

        return redirect()
            ->route('locations.index')
            ->with('success', 'Data lokasi berhasil diperbarui.');
    }

    public function qr(Location $location): View
    {
        $this->authorize('view', $location);

        if (empty($location->qr_token)) {
            $location->forceFill([
                'qr_token' => (string) Str::uuid(),
            ])->save();
        }

        return view('locations.qr', [
            'location' => $location,
            'qrPayload' => "LOC:{$location->qr_token}",
        ]);
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);

        $location->delete();

        return redirect()
            ->route('locations.index')
            ->with('success', 'Data lokasi berhasil dihapus.');
    }
}
