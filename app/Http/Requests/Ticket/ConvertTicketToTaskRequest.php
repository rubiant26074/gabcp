<?php

declare(strict_types=1);

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class ConvertTicketToTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('tickets.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'manpower_id' => ['required', 'integer', 'exists:manpowers,id'],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'auto_start' => ['sometimes', 'boolean'],
        ];
    }
}
