<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ajax;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use App\Http\Controllers\Controller;
use App\Models\FixedSchedule;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ScheduleGenerateController extends Controller
{
    use AuthorizesRequests;

    public function __invoke(GenerateDailyFixedTasksAction $action): JsonResponse
    {
        $this->authorize('create', FixedSchedule::class);

        $now = now();
        $result = $action->execute($now);

        Cache::put("daily_tasks_generated:{$now->toDateString()}", true, $now->copy()->endOfDay());

        return response()->json([
            'message' => 'Sinkronisasi jadwal tetap hari ini selesai.',
            'date' => $result['date'],
            'created_count' => $result['created_count'],
            'skipped_count' => $result['skipped_count'],
        ]);
    }
}
