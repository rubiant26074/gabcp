<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manpower\StoreManpowerLeaveRequest;
use App\Models\ManpowerLeave;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManpowerLeaveController extends Controller
{
    public function store(StoreManpowerLeaveRequest $request): JsonResponse
    {
        $data = $request->validated();
        $leaveDate = CarbonImmutable::parse((string) $data['leave_date'])->toDateString();

        $leave = ManpowerLeave::query()
            ->where('manpower_id', (int) $data['manpower_id'])
            ->whereDate('leave_date', $leaveDate)
            ->first();

        if ($leave !== null) {
            $leave->update([
                'type' => (string) $data['type'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()?->id,
            ]);
        } else {
            $leave = ManpowerLeave::query()->create([
                'manpower_id' => (int) $data['manpower_id'],
                'leave_date' => $leaveDate,
                'type' => (string) $data['type'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()?->id,
            ]);
        }

        return response()->json([
            'message' => 'Status ketersediaan manpower berhasil disimpan.',
            'leave' => [
                'id' => $leave->id,
                'manpower_id' => $leave->manpower_id,
                'leave_date' => $leave->leave_date?->toDateString(),
                'type' => $leave->type->value,
                'type_label' => $leave->type->label(),
                'notes' => $leave->notes,
            ],
        ]);
    }

    public function destroy(Request $request, ManpowerLeave $manpowerLeave): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('manpowers.manage') ?? false, 403);

        $manpowerLeave->delete();

        return response()->json([
            'message' => 'Status ketersediaan manpower berhasil dihapus.',
        ]);
    }
}
