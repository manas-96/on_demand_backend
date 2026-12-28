<?php

namespace App\Http\Requests\Provider;

use App\Enums\ProviderType;
use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Password;

/**
 * Provider self-registration, shared by the web form and the technician app (POST /api/v1/provider/register).
 * A company uploads photo ID, liability insurance (COI) and business registration / EIN proof; an
 * individual uploads photo ID and a photo of themselves.
 */
class RegisterProviderRequest extends FormRequest
{
    public const MAX_DOCUMENT_KB = 10240;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Older clients don't send a type: they register companies.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('provider_type')) {
            $this->merge(['provider_type' => ProviderType::Company->value]);
        }
    }

    public function providerType(): ProviderType
    {
        return ProviderType::tryFrom((string) $this->input('provider_type')) ?? ProviderType::Company;
    }

    /**
     * The uploaded documents for the chosen type, keyed by ProviderDocumentType value.
     *
     * @return array<string, UploadedFile>
     */
    public function documents(): array
    {
        return collect($this->providerType()->requiredDocuments())
            ->mapWithKeys(fn ($document) => [$document->value => $this->file($document->field())])
            ->filter()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->providerType();
        $isIndividual = $type === ProviderType::Individual;

        $rules = [
            'provider_type' => ['required', new Enum(ProviderType::class)],
            'company_name' => [Rule::requiredIf(! $isIndividual), 'nullable', 'string', 'max:255'],
            'business_registration' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'service_radius_km' => ['required', 'numeric', 'min:1', 'max:500'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->where('role', UserRole::Provider->value),
                self::notACompanyTechnician('email', $isIndividual),
            ],
            // The pro is called by customers on the day, so an individual must give a phone number.
            'phone' => [
                Rule::requiredIf($isIndividual), 'nullable', 'string', 'max:50',
                Rule::unique('users', 'phone')->where('role', UserRole::Provider->value),
                self::notACompanyTechnician('phone', $isIndividual),
            ],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', 'exists:service_categories,id'],
        ];

        foreach ($type->requiredDocuments() as $document) {
            $rules[$document->field()] = ['required', File::types($document->allowedMimes())->max(self::MAX_DOCUMENT_KB)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'latitude.required' => 'Please pin your business location on the map.',
            'longitude.required' => 'Please pin your business location on the map.',
            'categories.required' => 'Select at least one service category you offer.',
            'company_name.required' => 'Enter your company name.',
            'phone.required' => 'Enter a phone number customers can reach you on.',
        ];

        foreach ($this->providerType()->requiredDocuments() as $document) {
            $messages[$document->field().'.required'] = 'Upload your '.lcfirst($document->label()).'.';
            $messages[$document->field().'.max'] = 'Each document must be 10 MB or smaller.';
        }

        return $messages;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect($this->providerType()->requiredDocuments())
            ->mapWithKeys(fn ($document) => [$document->field() => lcfirst($document->label())])
            ->all();
    }

    /**
     * A technician on a company's team may not also register as an independent pro (also checked when an admin edits one).
     */
    public static function notACompanyTechnician(string $field, bool $isIndividual): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($field, $isIndividual): void {
            if (! $isIndividual || blank($value)) {
                return;
            }

            $isTechnician = User::where('role', UserRole::Technician->value)
                ->where($field, $value)
                ->whereHas('technicianProfile', fn ($query) => $query->whereColumn('provider_id', '!=', 'user_id'))
                ->exists();

            if ($isTechnician) {
                $fail('This '.$field.' belongs to a technician on a company\'s team. Company technicians can\'t also register as independent pros.');
            }
        };
    }
}
