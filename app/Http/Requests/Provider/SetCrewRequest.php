<?php

namespace App\Http\Requests\Provider;

use Illuminate\Foundation\Http\FormRequest;

class SetCrewRequest extends FormRequest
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
            'primary_id' => ['required', 'integer'],
            'helper_ids' => ['nullable', 'array', 'max:50'],
            'helper_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['primary_id.required' => 'Choose which technician is the primary.'];
    }

    public function primaryId(): int
    {
        return (int) $this->validated('primary_id');
    }

    /**
     * @return list<int>
     */
    public function helperIds(): array
    {
        return array_map('intval', array_values($this->validated('helper_ids') ?? []));
    }
}
