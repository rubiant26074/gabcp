<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Services\DashboardMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardSummaryController extends Controller
{
    public function __invoke(Request $request, DashboardMonitoringService $monitoringService): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('dashboard.view') ?? false, 403);

        $filters = $request->only(['division', 'status', 'location_id', 'search']);

        return response()->json(
            $monitoringService->getDashboardPayload($filters)
        );
    }
}
