<?php

namespace App\Services\Provider;

use App\Enums\UserRole;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The provider's technician fleet, shared by the provider web panel and the provider API.
 */
class ProviderTechnicians
{
    public function paginate(User $provider, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = TechnicianProfile::with(['user'])
            ->where('provider_id', $provider->id);

        if ($search = trim((string) $search)) {
            $query->whereHas('user', function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    /**
     * Technicians the provider may assign to a job right now.
     *
     * @return Collection<int, TechnicianProfile>
     */
    public function assignable(User $provider): Collection
    {
        return TechnicianProfile::with('user')
            ->where('provider_id', $provider->id)
            ->where('is_active', true)
            ->where('is_approved', true)
            ->get();
    }

    /**
     * The provider's active, approved technician profile for a technician user, or null.
     */
    public function findAssignable(User $provider, int $technicianUserId): ?TechnicianProfile
    {
        return TechnicianProfile::with('user')
            ->where('provider_id', $provider->id)
            ->where('user_id', $technicianUserId)
            ->where('is_active', true)
            ->where('is_approved', true)
            ->first();
    }

    /**
     * Create a technician login and attach it to the provider (approved, off duty).
     *
     * @param  array{name: string, email: string, phone?: ?string, password: string, qualification?: ?string}  $attributes
     */
    public function create(User $provider, array $attributes): TechnicianProfile
    {
        return DB::transaction(function () use ($provider, $attributes) {
            $technicianUser = User::create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'phone' => $attributes['phone'] ?? null,
                'password' => Hash::make($attributes['password']),
                'role' => UserRole::Technician,
                'is_active' => true,
            ]);

            return TechnicianProfile::create([
                'user_id' => $technicianUser->id,
                'provider_id' => $provider->id,
                'provider_profile_id' => $provider->providerProfile?->id,
                'qualification' => $attributes['qualification'] ?? null,
                'is_active' => true,
                'is_approved' => true,
                'duty_status' => 'off_duty',
            ])->load('user');
        });
    }

    /**
     * Switch one of the provider's technicians between active and inactive.
     */
    public function toggleStatus(User $provider, int $technicianProfileId): TechnicianProfile
    {
        $technician = TechnicianProfile::with('user')
            ->where('provider_id', $provider->id)
            ->findOrFail($technicianProfileId);

        $technician->update(['is_active' => ! $technician->is_active]);

        return $technician;
    }
}
