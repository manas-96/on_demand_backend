<?php

namespace App\Http\Requests\Provider;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTechnicianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isProvider() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->where('role', UserRole::Technician->value)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->where('role', UserRole::Technician->value)],
            'password' => ['required', 'string', 'min:8'],
            'qualification' => ['nullable', 'string', 'max:255'],
        ];
    }
}
