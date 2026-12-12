<?php

namespace App\Services\Provider;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The provider's own account and company profile, shared by the provider web panel and the provider API.
 */
class ProviderAccount
{
    public function profile(User $provider): ?ProviderProfile
    {
        return ProviderProfile::where('user_id', $provider->id)->first();
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string, company_name?: ?string, business_registration?: ?string, address: string, service_radius_km: numeric}  $attributes
     */
    public function update(User $provider, array $attributes): void
    {
        $providerProfile = $this->profile($provider);

        DB::transaction(function () use ($attributes, $provider, $providerProfile) {
            $provider->update([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'phone' => $attributes['phone'] ?? null,
            ]);

            $providerProfile?->update([
                // An independent pro is shown to customers under their own name.
                'company_name' => $providerProfile->isIndividual() ? $attributes['name'] : $attributes['company_name'],
                'business_registration' => $attributes['business_registration'] ?? null,
                'address' => $attributes['address'],
                'service_radius_km' => $attributes['service_radius_km'],
            ]);
        });
    }

    public function updatePassword(User $provider, string $password): void
    {
        $provider->update(['password' => Hash::make($password)]);
    }
}
