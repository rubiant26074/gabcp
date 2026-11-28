<?php

declare(strict_types=1);

namespace App\Http\Requests\Role;

use App\Models\Permission;
use App\Models\Role;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('roles.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        /** @var Role|null $role */
        $role = $this->route('role');

        if ($role !== null && $role->is_system) {
            $this->merge([
                'slug' => $role->slug,
            ]);

            return;
        }

        $slug = trim((string) $this->input('slug', ''));
        if ($slug === '' && $this->filled('name')) {
            $slug = Str::slug((string) $this->input('name'));
        }

        $this->merge([
            'slug' => Str::lower($slug),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Role|null $role */
        $role = $this->route('role');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role)],
            'slug' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('roles', 'slug')->ignore($role),
            ],
            'badge_color' => [
                'required',
                'string',
                Rule::in(['purple', 'blue', 'teal', 'emerald', 'amber', 'rose', 'indigo', 'slate']),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $exists = is_numeric($value)
                        ? Permission::query()->whereKey((int) $value)->exists()
                        : Permission::query()->where('slug', (string) $value)->exists();

                    if (! $exists) {
                        $fail('Permission yang dipilih tidak valid.');
                    }
                },
            ],
        ];
    }
}
