<?php

namespace App\Enums;

enum ProviderDocumentType: string
{
    case GovernmentId = 'government_id';
    case Photo = 'photo';
    case LiabilityInsurance = 'liability_insurance';
    case BusinessRegistration = 'business_registration';

    public function label(): string
    {
        return match ($this) {
            self::GovernmentId => 'Government-issued photo ID',
            self::Photo => 'Your photo',
            self::LiabilityInsurance => 'General liability insurance certificate (COI)',
            self::BusinessRegistration => 'Business registration / EIN proof',
        };
    }

    /**
     * The upload field name used by the registration forms (web and API).
     */
    public function field(): string
    {
        return 'documents_'.$this->value;
    }

    /**
     * A photo of the person must be an image; the other documents may also be PDFs.
     *
     * @return list<string>
     */
    public function allowedMimes(): array
    {
        return $this === self::Photo ? ['jpg', 'jpeg', 'png', 'webp'] : ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    }
}
