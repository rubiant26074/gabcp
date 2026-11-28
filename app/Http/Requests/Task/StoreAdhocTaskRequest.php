<?php

declare(strict_types=1);

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdhocTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageOperations() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'manpower_id' => [
                'required',
                'integer',
                Rule::exists('manpowers', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'scheduled_date' => ['nullable', 'date'],
            'scheduled_start_time' => ['nullable', 'date_format:H:i,H:i:s'],
            'auto_start' => ['sometimes', 'boolean'],
            'checklists' => ['nullable', 'array', 'max:30'],
            'checklists.*' => ['nullable', 'string', 'max:200'],
        ];
    }
}
