<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Location;
use App\Services\DashboardMonitoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardMonitoringService $monitoringService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('dashboard.view') ?? false, 403);

        $filters = $request->only(['division', 'status', 'location_id', 'search']);

        return view('dashboard.index', [
            'initialPayload' => $this->monitoringService->getDashboardPayload($filters),
            'divisions' => $this->monitoringService->getAvailableDivisions(),
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'assets' => Asset::query()->active()->orderBy('name')->get(['id', 'code', 'name', 'location_id']),
            'filters' => $filters,
        ]);
    }
}
