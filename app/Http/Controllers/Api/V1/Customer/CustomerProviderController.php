<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Models\ServiceCategory;
use App\Services\NearbyProviders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerProviderController extends Controller
{
    public function __construct(private NearbyProviders $nearbyProviders) {}

    /**
     * Approved providers accepting jobs, optionally for a category and covering a location, nearest first.
     * `user_id` is the value to send as `target_provider_id` when booking a provider directly.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'category_id' => ['nullable', 'integer'],
            'sub_category_id' => ['nullable', 'integer'],
            'service_id' => ['nullable', 'integer'],
            'radius' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
        ]);

        $latitude = isset($validated['latitude'], $validated['longitude']) ? (float) $validated['latitude'] : null;
        $longitude = $latitude !== null ? (float) $validated['longitude'] : null;
        $categoryIds = array_values(array_filter([$validated['sub_category_id'] ?? null, $validated['category_id'] ?? null]));
        $categoryName = $categoryIds ? ServiceCategory::whereKey($categoryIds[0])->value('name') : null;

        // The route is public; a signed-in customer never sees their own provider company.
        $customer = $request->user('sanctum');

        $profiles = $this->nearbyProviders->search(
            $categoryIds,
            isset($validated['service_id']) ? (int) $validated['service_id'] : null,
            $latitude,
            $longitude,
            isset($validated['radius']) ? (float) $validated['radius'] : null,
            $customer?->isCustomer() ? $customer : null,
        );
        $stats = $this->nearbyProviders->stats($profiles);

        $providers = $profiles->map(function (ProviderProfile $provider) use ($stats, $latitude, $categoryName): array {
            $distanceKm = $latitude !== null ? round((float) $provider->distance_km, 1) : null;
            $stat = $stats[$provider->user_id] ?? ['rating' => null, 'reviews' => 0, 'jobs_done' => 0];

            return [
                'id' => 'PRV-'.$provider->id,
                'provider_id' => $provider->id,
                'user_id' => $provider->user_id,
                'name' => $provider->user?->name ?? 'Service Specialist',
                'company_name' => $provider->company_name,
                // An independent pro does the job themselves (shown as "Independent pro").
                'provider_type' => $provider->provider_type?->value ?? 'company',
                'is_independent' => $provider->isIndividual(),
                'address' => $provider->address,
                'rating' => $stat['rating'],
                'reviews_count' => $stat['reviews'],
                'jobs_count' => $stat['jobs_done'],
                'distance' => $distanceKm !== null ? NearbyProviders::distanceLabel($distanceKm) : null,
                'distance_km' => $distanceKm,
                'eta' => $distanceKm !== null ? '~'.(int) max(5, round(($distanceKm / 30) * 60 + 10)).' mins arrival' : null,
                'category' => $categoryName,
                'latitude' => $provider->latitude !== null ? (float) $provider->latitude : null,
                'longitude' => $provider->longitude !== null ? (float) $provider->longitude : null,
                'service_radius_km' => (float) $provider->service_radius_km,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Active providers retrieved successfully.',
            'data' => $providers,
        ]);
    }
}
