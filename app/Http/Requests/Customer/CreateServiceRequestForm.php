<?php

namespace App\Http\Requests\Customer;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CreateServiceRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('preferred_date') && is_string($this->preferred_date)) {
            $val = trim($this->preferred_date);
            // Convert DD/MM/YYYY or DD-MM-YYYY to YYYY-MM-DD
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $matches)) {
                $day = (int) $matches[1];
                $month = (int) $matches[2];
                $year = (int) $matches[3];
                if (checkdate($month, $day, $year)) {
                    $this->merge([
                        'preferred_date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
                    ]);
                }
            }
        }
    }

    public function rules(): array
    {
        return [
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'sub_category_id' => ['nullable', 'exists:service_categories,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'request_type' => ['required', 'in:broadcast,direct'],
            'target_provider_id' => [
                'required_if:request_type,direct', 'nullable', 'exists:users,id',
                // No self-dealing: a customer cannot book their own provider company (same email).
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value && User::whereKey($value)->value('email') === $this->user()?->email) {
                        $fail('You cannot book your own company.');
                    }
                },
            ],
            'description' => ['required', 'string', 'max:2000'],
            'address_line' => ['required', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            ...self::onSiteContactRules(),
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'preferred_start_time' => ['nullable', 'date_format:H:i'],
            'preferred_end_time' => ['nullable', 'date_format:H:i'],
            'priority' => ['nullable', 'string', 'in:low,normal,high,urgent'],
            'timezone' => ['nullable', 'string', 'timezone:all_with_bc'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['nullable'],
        ];
    }

    /**
     * Booking for someone else: that person's name and phone are required. Shared with the web portal form.
     *
     * @return array<string, list<string>>
     */
    public static function onSiteContactRules(): array
    {
        return [
            'is_for_other' => ['nullable', 'boolean'],
            'contact_name' => ['nullable', 'required_if_accepted:is_for_other', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'required_if_accepted:is_for_other', 'string', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function onSiteContactMessages(): array
    {
        return [
            'contact_name.required_if_accepted' => 'Enter the name of the person the pro will meet.',
            'contact_phone.required_if_accepted' => 'Enter a phone number the pro can call on the day.',
            'contact_phone.regex' => 'Enter a valid phone number.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::onSiteContactMessages();
    }
}
