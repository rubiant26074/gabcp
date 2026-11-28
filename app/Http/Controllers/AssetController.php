<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Http\Requests\Asset\StoreAssetRequest;
use App\Http\Requests\Asset\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\Location;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Asset::class);

        $assets = Asset::query()
            ->with('location')
            ->withCount('tasks')
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(function ($q) use ($request): void {
                    $term = '%'.$request->string('search')->toString().'%';
                    $q->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('serial_number', 'like', $term);
                })
            )
            ->when(
                $request->filled('location_id'),
                fn ($query) => $query->where('location_id', $request->integer('location_id'))
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')->toString())
            )
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Asset::class);

        return view('assets.create', [
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $this->authorize('create', Asset::class);

        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        Asset::query()->create($validated);

        return redirect()
            ->route('assets.index')
            ->with('success', 'Data aset berhasil ditambahkan.');
    }

    public function show(Asset $asset): View
    {
        $this->authorize('view', $asset);

        $asset->load([
            'location',
            'tasks' => fn ($q) => $q->with(['manpower', 'location'])->latest('scheduled_date')->latest('id')->limit(20),
            'fixedSchedules' => fn ($q) => $q->with(['manpower', 'location'])->orderBy('start_time'),
        ]);

        return view('assets.show', [
            'asset' => $asset,
            'qrUrl' => route('assets.show', $asset),
        ]);
    }

    public function edit(Asset $asset): View
    {
        $this->authorize('update', $asset);

        return view('assets.edit', [
            'asset' => $asset,
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', false);

        $asset->update($validated);

        return redirect()
            ->route('assets.index')
            ->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $this->authorize('delete', $asset);

        $asset->delete();

        return redirect()
            ->route('assets.index')
            ->with('success', 'Data aset berhasil dihapus.');
    }

    public function qr(Asset $asset): View
    {
        $this->authorize('view', $asset);

        $asset->loadMissing('location');

        return view('assets.qr', [
            'asset' => $asset,
            'qrUrl' => route('assets.show', $asset),
        ]);
    }
}
