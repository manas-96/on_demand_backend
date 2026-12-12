<?php

namespace App\Enums;

/**
 * A company has technicians; an individual is one person who is both the provider and its only technician.
 */
enum ProviderType: string
{
    case Company = 'company';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Company => 'Company',
            self::Individual => 'Independent pro',
        };
    }

    /**
     * Documents a provider of this type uploads when registering.
     *
     * @return list<ProviderDocumentType>
     */
    public function requiredDocuments(): array
    {
        return match ($this) {
            self::Company => [ProviderDocumentType::GovernmentId, ProviderDocumentType::LiabilityInsurance, ProviderDocumentType::BusinessRegistration],
            self::Individual => [ProviderDocumentType::GovernmentId, ProviderDocumentType::Photo],
        };
    }
}
