<?php

declare(strict_types=1);

namespace App\Http\Requests\FixedSchedule;

use App\Enums\ScheduleFrequency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFixedScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('schedules.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'manpower_id' => ['required', 'integer', Rule::exists('manpowers', 'id')->whereNull('deleted_at')],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'frequency' => ['required', Rule::enum(ScheduleFrequency::class)],
            'monthly_mode' => ['nullable', Rule::in(['date', 'weekday'])],
            'day_of_week' => [
                Rule::requiredIf(fn (): bool => $this->input('frequency') === ScheduleFrequency::Weekly->value || $this->isMonthlyWeekdayMode()),
                'nullable',
                'integer',
                'between:1,7',
            ],
            'day_of_month' => [
                Rule::requiredIf(fn (): bool => $this->isMonthlyBasedFrequency() && ! $this->isMonthlyWeekdayMode()),
                'nullable',
                'integer',
                'between:1,31',
            ],
            'week_of_month' => [
                Rule::requiredIf(fn (): bool => $this->isMonthlyWeekdayMode()),
                'nullable',
                'integer',
                'between:1,5',
            ],
            'month_of_year' => [
                Rule::requiredIf(fn (): bool => $this->requiresMonthOfYear()),
                'nullable',
                'integer',
                'between:1,12',
            ],
            'start_time' => ['required', 'date_format:H:i,H:i:s'],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'is_active' => ['sometimes', 'boolean'],
            'checklists' => ['nullable', 'array', 'max:30'],
            'checklists.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    private function isMonthlyBasedFrequency(): bool
    {
        return in_array($this->input('frequency'), [
            ScheduleFrequency::Monthly->value,
            ScheduleFrequency::Bimonthly->value,
            ScheduleFrequency::Quarterly->value,
            ScheduleFrequency::Semiannual->value,
            ScheduleFrequency::Yearly->value,
        ], true);
    }

    private function requiresMonthOfYear(): bool
    {
        return in_array($this->input('frequency'), [
            ScheduleFrequency::Bimonthly->value,
            ScheduleFrequency::Quarterly->value,
            ScheduleFrequency::Semiannual->value,
            ScheduleFrequency::Yearly->value,
        ], true);
    }

    private function isMonthlyWeekdayMode(): bool
    {
        if (! $this->isMonthlyBasedFrequency()) {
            return false;
        }

        $monthlyMode = $this->input('monthly_mode');

        return $monthlyMode === 'weekday'
            || ($monthlyMode === null && $this->filled('week_of_month'));
    }
}
