<?php

declare(strict_types=1);

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_cost' => ['required', 'integer', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
