<?php

declare(strict_types=1);

namespace App\Http\Requests\Location;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('locations.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Location $location */
        $location = $this->route('location');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('locations', 'name')->ignore($location->id)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
