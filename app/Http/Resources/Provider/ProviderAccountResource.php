<?php

namespace App\Http\Resources\Provider;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in provider's login account and company profile.
 *
 * @mixin User
 */
class ProviderAccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->providerProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'email_verified' => $this->hasVerifiedEmail(),
            'does_jobs' => $this->hasSelfTechnicianProfile(),
            // company: has a team; individual: an independent pro who does every job themselves.
            'provider_type' => $profile?->provider_type?->value ?? 'company',
            'can_manage_team' => $profile !== null && ! $profile->isIndividual(),
            'company' => $profile ? [
                'company_name' => $profile->company_name,
                'business_registration' => $profile->business_registration,
                'address' => $profile->address,
                'service_radius_km' => $profile->service_radius_km !== null ? (float) $profile->service_radius_km : null,
                'commission_percent' => $profile->commission !== null ? (float) $profile->commission : null,
                'is_approved' => (bool) $profile->is_approved,
                'is_accepting_jobs' => (bool) $profile->is_accepting_jobs,
            ] : null,
        ];
    }
}
