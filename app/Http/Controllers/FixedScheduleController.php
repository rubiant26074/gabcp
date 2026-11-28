<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ScheduleFrequency;
use App\Http\Requests\FixedSchedule\StoreFixedScheduleRequest;
use App\Http\Requests\FixedSchedule\UpdateFixedScheduleRequest;
use App\Models\Asset;
use App\Models\FixedSchedule;
use App\Models\Location;
use App\Models\Manpower;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FixedScheduleController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', FixedSchedule::class);

        $schedules = FixedSchedule::query()
            ->with(['manpower', 'location', 'asset'])
            ->when(
                $request->filled('frequency'),
                fn ($query) => $query->where('frequency', $request->string('frequency')->toString())
            )
            ->when(
                $request->filled('manpower_id'),
                fn ($query) => $query->where('manpower_id', $request->integer('manpower_id'))
            )
            ->when(
                $request->filled('location_id'),
                fn ($query) => $query->where('location_id', $request->integer('location_id'))
            )
            ->when(
                $request->filled('asset_id'),
                fn ($query) => $query->where('asset_id', $request->integer('asset_id'))
            )
            ->orderByDesc('is_active')
            ->orderBy('start_time')
            ->paginate(15)
            ->withQueryString();

        return view('fixed-schedules.index', [
            'fixedSchedules' => $schedules,
            'manpowers' => Manpower::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'assets' => Asset::query()->active()->orderBy('name')->get(['id', 'code', 'name', 'location_id']),
            'frequencies' => ScheduleFrequency::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', FixedSchedule::class);

        return view('fixed-schedules.create', [
            'manpowers' => Manpower::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'assets' => Asset::query()->active()->orderBy('name')->get(['id', 'code', 'name', 'location_id']),
            'frequencies' => ScheduleFrequency::cases(),
        ]);
    }

    public function store(StoreFixedScheduleRequest $request): RedirectResponse
    {
        $this->authorize('create', FixedSchedule::class);

        $validated = $request->validated();
        $checklists = is_array($validated['checklists'] ?? null) ? $validated['checklists'] : [];
        $data = $this->normalizeScheduleData($validated, $request);

        DB::transaction(function () use ($data, $checklists): void {
            $fixedSchedule = FixedSchedule::query()->create($data);
            $this->syncChecklists($fixedSchedule, $checklists);
        });

        return redirect()
            ->route('fixed-schedules.index')
            ->with('success', 'Jadwal tetap berhasil ditambahkan.');
    }

    public function show(FixedSchedule $fixedSchedule): View
    {
        $this->authorize('view', $fixedSchedule);

        $fixedSchedule->load([
            'manpower',
            'location',
            'asset',
            'checklists',
            'tasks' => fn ($q) => $q->with(['location', 'asset'])->latest('scheduled_date')->limit(20),
        ]);

        return view('fixed-schedules.show', [
            'schedule' => $fixedSchedule,
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(FixedSchedule $fixedSchedule): View
    {
        $this->authorize('update', $fixedSchedule);

        $fixedSchedule->load('checklists');

        return view('fixed-schedules.edit', [
            'fixedSchedule' => $fixedSchedule,
            'manpowers' => Manpower::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'assets' => Asset::query()->active()->orderBy('name')->get(['id', 'code', 'name', 'location_id']),
            'frequencies' => ScheduleFrequency::cases(),
        ]);
    }

    public function update(UpdateFixedScheduleRequest $request, FixedSchedule $fixedSchedule): RedirectResponse
    {
        $this->authorize('update', $fixedSchedule);

        $validated = $request->validated();
        $checklists = is_array($validated['checklists'] ?? null) ? $validated['checklists'] : [];
        $data = $this->normalizeScheduleData($validated, $request);

        DB::transaction(function () use ($fixedSchedule, $data, $checklists): void {
            $fixedSchedule->update($data);
            $this->syncChecklists($fixedSchedule, $checklists);
        });

        return redirect()
            ->route('fixed-schedules.index')
            ->with('success', 'Jadwal tetap berhasil diperbarui.');
    }

    public function destroy(FixedSchedule $fixedSchedule): RedirectResponse
    {
        $this->authorize('delete', $fixedSchedule);

        $fixedSchedule->delete();

        return redirect()
            ->route('fixed-schedules.index')
            ->with('success', 'Jadwal tetap berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeScheduleData(array $data, Request $request): array
    {
        $frequency = (string) $data['frequency'];
        $monthlyMode = $data['monthly_mode'] ?? null;
        unset($data['monthly_mode'], $data['checklists']);

        if ($frequency === ScheduleFrequency::Daily->value) {
            $data['day_of_week'] = null;
            $data['day_of_month'] = null;
            $data['week_of_month'] = null;
            $data['month_of_year'] = null;
        } elseif ($frequency === ScheduleFrequency::Weekly->value) {
            $data['day_of_month'] = null;
            $data['week_of_month'] = null;
            $data['month_of_year'] = null;
        } elseif (in_array($frequency, [
            ScheduleFrequency::Monthly->value,
            ScheduleFrequency::Bimonthly->value,
            ScheduleFrequency::Quarterly->value,
            ScheduleFrequency::Semiannual->value,
            ScheduleFrequency::Yearly->value,
        ], true)) {
            if ($frequency === ScheduleFrequency::Monthly->value) {
                $data['month_of_year'] = null;
            }

            $isWeekdayMode = $monthlyMode === 'weekday'
                || ($monthlyMode === null && ! empty($data['week_of_month']));

            if ($isWeekdayMode) {
                $data['day_of_month'] = null;
            } else {
                $data['day_of_week'] = null;
                $data['week_of_month'] = null;
            }
        }

        if (strlen((string) $data['start_time']) === 5) {
            $data['start_time'] .= ':00';
        }

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    /**
     * @param  array<int, mixed>  $rawChecklists
     */
    private function syncChecklists(FixedSchedule $fixedSchedule, array $rawChecklists): void
    {
        $fixedSchedule->checklists()->delete();

        $items = [];
        $sortOrder = 0;

        foreach ($rawChecklists as $rawLabel) {
            if (! is_string($rawLabel)) {
                continue;
            }

            $label = trim($rawLabel);

            if ($label === '') {
                continue;
            }

            $items[] = [
                'label' => $label,
                'sort_order' => $sortOrder++,
            ];
        }

        if ($items !== []) {
            $fixedSchedule->checklists()->createMany($items);
        }
    }
}
