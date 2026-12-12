<?php

namespace Database\Factories;

use App\Enums\PartnerOfferStatus;
use App\Models\JobPartnerOffer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobPartnerOffer>
 */
class JobPartnerOfferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slot' => (string) Str::uuid(),
            'role' => JobPartnerOffer::ROLE_PRIMARY,
            'fee' => 120,
            'callout_fee' => 40,
            'status' => PartnerOfferStatus::Sent,
            'expires_at' => now()->addDay(),
        ];
    }

    public function helper(): static
    {
        return $this->state(['role' => JobPartnerOffer::ROLE_HELPER]);
    }
}
