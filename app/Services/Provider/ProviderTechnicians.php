<?php

namespace App\Services\Provider;

use App\Enums\JobAssignmentStatus;
use App\Enums\ProviderType;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Exceptions\ProviderActionException;
use App\Models\JobAssignment;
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
        if ($provider->providerProfile?->isIndividual()) {
            throw new ProviderActionException('Independent pros do the jobs themselves. Switch your account to a company to add technicians.', 403, ['code' => 'individual_provider']);
        }

        // Someone registered as an independent pro can't also join a company's team.
        $isIndependentPro = User::where('role', UserRole::Provider->value)
            ->where(fn ($query) => $query->where('email', $attributes['email'])
                ->when(filled($attributes['phone'] ?? null), fn ($q) => $q->orWhere('phone', $attributes['phone'])))
            ->whereHas('providerProfile', fn ($query) => $query->where('provider_type', ProviderType::Individual->value))
            ->exists();

        if ($isIndependentPro) {
            throw new ProviderActionException('This person is registered as an independent pro and can\'t also join a company\'s team.');
        }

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

    /**
     * The provider's own technician profile ("I also do jobs"), if switched on.
     */
    public function selfProfile(User $provider): ?TechnicianProfile
    {
        return TechnicianProfile::with('user')
            ->where('user_id', $provider->id)
            ->where('provider_id', $provider->id)
            ->first();
    }

    /**
     * Switch "I also do jobs" on: the provider becomes an approved technician of their own fleet, so they can
     * be assigned and use the technician job API with their provider login. Switching back on restores the
     * earlier profile (duty status and location history included).
     */
    public function enableSelf(User $provider): TechnicianProfile
    {
        $profile = TechnicianProfile::withTrashed()
            ->where('user_id', $provider->id)
            ->where('provider_id', $provider->id)
            ->first();

        if ($profile) {
            if ($profile->trashed()) {
                $profile->restore();
                $profile->update(['is_active' => true, 'is_approved' => true]);
            }

            return $profile->load('user');
        }

        return TechnicianProfile::create([
            'user_id' => $provider->id,
            'provider_id' => $provider->id,
            'provider_profile_id' => $provider->providerProfile?->id,
            'is_active' => true,
            'is_approved' => true,
            'duty_status' => 'off_duty',
        ])->load('user');
    }

    /**
     * Switch "I also do jobs" off. Refused while the provider still has open jobs assigned to themselves.
     *
     * @throws ProviderActionException
     */
    public function disableSelf(User $provider): void
    {
        if ($provider->providerProfile?->isIndividual()) {
            throw new ProviderActionException('Independent pros always do their own jobs, so this stays on.', 403, ['code' => 'individual_provider']);
        }

        $profile = $this->selfProfile($provider);

        if (! $profile) {
            return;
        }

        $hasOpenJobs = JobAssignment::where('technician_id', $provider->id)
            ->whereNotIn('status', [JobAssignmentStatus::Completed, JobAssignmentStatus::Declined])
            ->whereHas('serviceRequest', fn (Builder $q) => $q->whereNotIn('status', [ServiceRequestStatus::Cancelled, ServiceRequestStatus::Completed]))
            ->exists();

        if ($hasOpenJobs) {
            throw new ProviderActionException('Finish or reassign the jobs assigned to you before turning this off.');
        }

        $profile->update(['duty_status' => 'off_duty']);
        $profile->delete();
    }
}
