<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\MyTaskPortalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyTaskController extends Controller
{
    public function __construct(
        private readonly MyTaskPortalService $portalService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $manpower = $user?->manpower;

        abort_unless($user !== null && $user->hasPermission('my_tasks.access') && $manpower !== null && $manpower->is_active, 403);

        return view('my-tasks.index', [
            'initialPayload' => $this->portalService->getPayload($manpower),
        ]);
    }
}
