<?php

namespace App\Services;

use App\Enums\JobAssignmentStatus;
use App\Models\JobAssignment;
use App\Models\ProviderProfile;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Providers a customer can book: approved, accepting jobs, offering the category, and (with a location)
 * covering it within their service radius, nearest first. Never a company owned by the customer
 * (same email). Shared by the app's provider list (API) and the web booking form, with real ratings
 * and completed-job counts. Same rules as ProviderMatchingService uses for direct requests.
 */
class NearbyProviders
{
    /**
     * Pros for one service at an address, shaped for the web booking form.
     *
     * @return Collection<int, array{id: int, name: string, owner: string, is_independent: bool, initials: string, distance_km: float, distance: string, rating: ?string, reviews: int, jobs_done: int}>
     */
    public function for(ServiceCategory $service, float $latitude, float $longitude, ?User $customer = null): Collection
    {
        $profiles = $this->search([$service->id, $service->parent_id], null, $latitude, $longitude, null, $customer);
        $stats = $this->stats($profiles);

        return $profiles->map(function (ProviderProfile $profile) use ($stats): array {
            $name = $profile->company_name ?: ($profile->user?->name ?? 'Service provider');

            return [
                'id' => $profile->user_id,
                'name' => $name,
                'owner' => $profile->user?->name ?? '',
                'is_independent' => $profile->isIndividual(),
                'initials' => Str::upper(collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn (string $word): string => mb_substr($word, 0, 1))->implode('')),
                'distance_km' => round((float) $profile->distance_km, 1),
                'distance' => self::distanceLabel((float) $profile->distance_km),
                'rating' => $stats[$profile->user_id]['rating'],
                'reviews' => $stats[$profile->user_id]['reviews'],
                'jobs_done' => $stats[$profile->user_id]['jobs_done'],
            ];
        })->values();
    }

    /**
     * Whether a provider (their user id) may be booked directly for this service at this address.
     */
    public function canBook(int $providerUserId, ServiceCategory $service, float $latitude, float $longitude, ?User $customer = null): bool
    {
        return $this->query([$service->id, $service->parent_id], null, $latitude, $longitude, null, $customer)
            ->where('provider_profiles.user_id', $providerUserId)
            ->exists();
    }

    /**
     * Matching provider profiles. With coordinates each has `distance_km` and must cover the point
     * (within $radiusKm when given, otherwise within the provider's own service radius).
     *
     * @param  list<int|null>  $categoryIds  categories/services to match (their parents and children count too)
     * @return EloquentCollection<int, ProviderProfile>
     */
    public function search(array $categoryIds, ?int $serviceId, ?float $latitude, ?float $longitude, ?float $radiusKm, ?User $customer): EloquentCollection
    {
        return $this->query($categoryIds, $serviceId, $latitude, $longitude, $radiusKm, $customer)->get();
    }

    /**
     * Average rating (one decimal, null when unrated), review count and completed jobs per provider user id.
     *
     * @param  EloquentCollection<int, ProviderProfile>  $profiles
     * @return array<int, array{rating: ?string, reviews: int, jobs_done: int}>
     */
    public function stats(EloquentCollection $profiles): array
    {
        $userIds = $profiles->pluck('user_id')->unique()->values();

        if ($userIds->isEmpty()) {
            return [];
        }

        $ratings = Review::whereIn('provider_id', $userIds)
            ->groupBy('provider_id')
            ->selectRaw('provider_id, avg(rating) as average, count(*) as total')
            ->get()
            ->keyBy('provider_id');
        $jobsDone = JobAssignment::whereIn('provider_id', $userIds)
            ->where('status', JobAssignmentStatus::Completed)
            ->groupBy('provider_id')
            ->selectRaw('provider_id, count(distinct service_request_id) as total')
            ->pluck('total', 'provider_id');

        return $userIds->mapWithKeys(fn (int $userId): array => [$userId => [
            'rating' => isset($ratings[$userId]) ? number_format((float) $ratings[$userId]->average, 1) : null,
            'reviews' => (int) ($ratings[$userId]->total ?? 0),
            'jobs_done' => (int) ($jobsDone[$userId] ?? 0),
        ]])->all();
    }

    public static function distanceLabel(float $distanceKm): string
    {
        $distanceKm = round($distanceKm, 1);

        return ($distanceKm < 1 ? 'Under 1' : $distanceKm).' km away';
    }

    /**
     * @param  list<int|null>  $categoryIds
     */
    private function query(array $categoryIds, ?int $serviceId, ?float $latitude, ?float $longitude, ?float $radiusKm, ?User $customer): Builder
    {
        $categoryIds = $this->withRelatedCategories(array_values(array_filter($categoryIds)));
        $hasLocation = $latitude !== null && $longitude !== null;

        $query = ProviderProfile::query()
            ->with('user')
            ->select('provider_profiles.*')
            ->where('is_approved', true)
            ->where('is_accepting_jobs', true)
            ->whereHas('user', fn ($user) => $user->where('is_active', true))
            // No self-dealing: never a company owned by the customer (same email).
            ->when($customer?->email, fn ($query, string $email) => $query->whereDoesntHave('user', fn ($user) => $user->where('email', $email)));

        if ($categoryIds !== []) {
            $query->whereHas('services', fn ($services) => $services->whereIn('service_category_id', $categoryIds));
        } elseif ($serviceId) {
            $query->whereHas('services', fn ($services) => $services->where('services.id', $serviceId)->where('provider_services.is_offered', true));
        }

        if (! $hasLocation) {
            return $query->orderByDesc('id');
        }

        $least = DB::connection()->getDriverName() === 'sqlite' ? 'min' : 'least';
        $distance = "(6371 * acos({$least}(1.0, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))))";
        $bindings = [$latitude, $longitude, $latitude];

        return $query
            ->selectRaw("{$distance} as distance_km", $bindings)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when(
                $radiusKm,
                fn ($query) => $query->whereRaw("{$distance} <= ?", [...$bindings, $radiusKm]),
                fn ($query) => $query->whereRaw("{$distance} <= service_radius_km", $bindings),
            )
            ->orderByRaw("{$distance} asc", $bindings);
    }

    /**
     * Providers register per category, so a category also matches its parent and its other services.
     *
     * @param  list<int>  $categoryIds
     * @return list<int>
     */
    private function withRelatedCategories(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $parentIds = ServiceCategory::whereIn('id', $categoryIds)->whereNotNull('parent_id')->pluck('parent_id')->all();
        $familyIds = array_unique([...$categoryIds, ...$parentIds]);
        $childIds = ServiceCategory::whereIn('parent_id', $familyIds)->pluck('id')->all();

        return array_values(array_unique([...$familyIds, ...$childIds]));
    }
}
