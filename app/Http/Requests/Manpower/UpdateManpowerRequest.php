<?php

declare(strict_types=1);

namespace App\Http\Requests\Manpower;

use App\Models\Manpower;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateManpowerRequest extends FormRequest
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
        /** @var Manpower $manpower */
        $manpower = $this->route('manpower');

        $passwordRules = ['nullable', 'string', 'min:8'];
        if ($manpower->user_id === null && $this->filled('account_email')) {
            $passwordRules[] = 'required';
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', Rule::unique('manpowers', 'code')->ignore($manpower->id)],
            'division' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:25'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
            'avatar_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'account_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($manpower->user_id)],
            'account_password' => $passwordRules,
            'unlink_account' => ['sometimes', 'boolean'],
        ];
    }
}
