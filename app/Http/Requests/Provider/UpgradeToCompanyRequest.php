<?php

namespace App\Http\Requests\Provider;

use App\Enums\ProviderDocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;

/**
 * An independent pro switching to a company account (web panel and provider API): the company name plus
 * the company documents they did not upload as an individual (their photo ID is already on file).
 */
class UpgradeToCompanyRequest extends FormRequest
{
    /**
     * @var list<ProviderDocumentType>
     */
    public const DOCUMENTS = [ProviderDocumentType::LiabilityInsurance, ProviderDocumentType::BusinessRegistration];

    public function authorize(): bool
    {
        return (bool) $this->user()?->providerProfile?->isIndividual();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'company_name' => ['required', 'string', 'max:255'],
            'business_registration' => ['nullable', 'string', 'max:100'],
        ];

        foreach (self::DOCUMENTS as $document) {
            $rules[$document->field()] = ['required', File::types($document->allowedMimes())->max(RegisterProviderRequest::MAX_DOCUMENT_KB)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return collect(self::DOCUMENTS)
            ->mapWithKeys(fn ($document) => [$document->field().'.required' => 'Upload your '.lcfirst($document->label()).'.'])
            ->all();
    }

    /**
     * @return array<string, UploadedFile>
     */
    public function documents(): array
    {
        return collect(self::DOCUMENTS)
            ->mapWithKeys(fn ($document) => [$document->value => $this->file($document->field())])
            ->filter()
            ->all();
    }
}
