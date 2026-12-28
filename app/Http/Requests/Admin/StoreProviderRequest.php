<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProviderDocumentType;
use App\Http\Requests\Provider\RegisterProviderRequest;

/**
 * An admin adding a provider: the same rules per provider type as self-registration, plus the commission.
 */
class StoreProviderRequest extends RegisterProviderRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'commission' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function commission(): ?float
    {
        return $this->filled('commission') ? (float) $this->validated('commission') : null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'latitude.required' => 'Pick the address from the suggestions, or enter its coordinates.',
            'longitude.required' => 'Pick the address from the suggestions, or enter its coordinates.',
            'categories.required' => 'Select at least one service category the provider offers.',
            'company_name.required' => 'Enter the company name.',
        ];

        foreach ($this->providerType()->requiredDocuments() as $document) {
            $label = $document === ProviderDocumentType::Photo ? 'photo' : lcfirst($document->label());
            $messages[$document->field().'.required'] = "Upload the provider's {$label}.";
        }

        return array_merge(parent::messages(), $messages);
    }
}
