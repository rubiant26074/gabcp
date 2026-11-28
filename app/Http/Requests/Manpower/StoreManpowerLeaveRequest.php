<?php

declare(strict_types=1);

namespace App\Http\Requests\Manpower;

use App\Enums\ManpowerLeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManpowerLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manpowers.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'manpower_id' => ['required', 'integer', 'exists:manpowers,id'],
            'leave_date' => ['required', 'date'],
            'type' => ['required', Rule::enum(ManpowerLeaveType::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
