<?php

declare(strict_types=1);

namespace App\Http\Requests\FixedSchedule;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMatrixTaskRequest extends FormRequest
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
            'manpower_id' => ['sometimes', 'required', 'integer', Rule::exists('manpowers', 'id')->whereNull('deleted_at')],
            'location_id' => ['sometimes', 'nullable', 'integer', 'exists:locations,id'],
            'asset_id' => ['sometimes', 'nullable', 'integer', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'scheduled_date' => ['sometimes', 'required', 'date'],
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'scheduled_start_time' => ['sometimes', 'nullable', 'date_format:H:i,H:i:s'],
            'estimated_minutes' => ['sometimes', 'required', 'integer', 'min:1', 'max:1440'],
        ];
    }
}
