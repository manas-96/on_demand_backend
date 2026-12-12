<?php

namespace Database\Factories;

use App\Enums\ProviderDocumentType;
use App\Models\ProviderDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderDocument>
 */
class ProviderDocumentFactory extends Factory
{
    /**
     * Pass provider_profile_id (or use for()) when creating.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ProviderDocumentType::GovernmentId,
            'file_path' => 'provider-documents/'.fake()->uuid().'.pdf',
            'original_name' => 'id.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}
