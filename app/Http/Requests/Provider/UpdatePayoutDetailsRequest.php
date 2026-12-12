<?php

namespace App\Http\Requests\Provider;

use App\Enums\PayoutMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * How the provider wants to be paid (web panel and provider API): `method` plus `details.*` for that method.
 */
class UpdatePayoutDetailsRequest extends FormRequest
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
        $rules = ['method' => ['required', Rule::enum(PayoutMethod::class)], 'details' => ['required', 'array']];

        return $rules + match ($this->payoutMethod()) {
            PayoutMethod::BankAccount => [
                'details.account_holder' => ['required', 'string', 'max:120'],
                'details.bank_name' => ['required', 'string', 'max:120'],
                'details.routing_number' => ['required', 'digits:9'],
                'details.account_number' => ['required', 'digits_between:4,17'],
            ],
            PayoutMethod::Paypal => [
                'details.email' => ['required', 'email', 'max:255'],
            ],
            PayoutMethod::Zelle => [
                'details.account_holder' => ['required', 'string', 'max:120'],
                'details.email_or_phone' => ['required', 'string', 'max:255', 'regex:/^([^@\s]+@[^@\s]+\.[^@\s]+|\+?[0-9\s\-()]{7,20})$/'],
            ],
            null => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $method = $this->payoutMethod() ?? PayoutMethod::BankAccount;

        return collect($method->fields())->mapWithKeys(fn ($label, $field) => ['details.'.$field => strtolower($label)])->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'details.email_or_phone.regex' => 'Enter the email or phone number your Zelle account uses.',
        ];
    }

    public function payoutMethod(): ?PayoutMethod
    {
        return PayoutMethod::tryFrom((string) $this->input('method'));
    }
}
