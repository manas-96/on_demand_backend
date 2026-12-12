<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Address search through Google: Places (New) autocomplete and details, with the Geocoding API as a
 * fallback, plus reverse geocoding for "use my current location". The key never leaves the server.
 */
class PlaceLookupService
{
    private const TIMEOUT_SECONDS = 5;

    /**
     * @return list<array{place_id: string, description: string, main_text: string, secondary_text: string, lat?: float|null, lng?: float|null}>
     */
    public function autocomplete(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return [];
        }

        $suggestions = [];

        try {
            $response = Http::withHeaders([
                'X-Goog-Api-Key' => $this->apiKey(),
                'Content-Type' => 'application/json',
            ])->timeout(self::TIMEOUT_SECONDS)->post('https://places.googleapis.com/v1/places:autocomplete', [
                'input' => $query,
            ]);

            foreach ($response->successful() ? ($response->json('suggestions') ?? []) : [] as $item) {
                $prediction = $item['placePrediction'] ?? null;

                if ($prediction && ! empty($prediction['placeId'])) {
                    $suggestions[] = [
                        'place_id' => $prediction['placeId'],
                        'description' => $prediction['text']['text'] ?? '',
                        'main_text' => $prediction['structuredFormat']['mainText']['text'] ?? ($prediction['text']['text'] ?? ''),
                        'secondary_text' => $prediction['structuredFormat']['secondaryText']['text'] ?? '',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Places autocomplete error: '.$e->getMessage());
        }

        if ($suggestions !== []) {
            return $suggestions;
        }

        // Fallback: the Geocoding API, which also returns coordinates directly.
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'address' => $query,
                'key' => $this->apiKey(),
            ]);

            foreach ($response->successful() ? ($response->json('results') ?? []) : [] as $item) {
                $suggestions[] = [
                    'place_id' => $item['place_id'] ?? '',
                    'description' => $item['formatted_address'] ?? '',
                    'main_text' => $item['formatted_address'] ?? '',
                    'secondary_text' => '',
                    'lat' => $item['geometry']['location']['lat'] ?? null,
                    'lng' => $item['geometry']['location']['lng'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Geocoding fallback error: '.$e->getMessage());
        }

        return $suggestions;
    }

    /**
     * Formatted address and coordinates for a place id, or null when Google can't resolve it.
     *
     * @return array{formatted_address: string, lat: float|null, lng: float|null}|null
     */
    public function details(string $placeId): ?array
    {
        $placeId = trim($placeId);

        if ($placeId === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'X-Goog-Api-Key' => $this->apiKey(),
                'X-Goog-FieldMask' => 'id,formattedAddress,location',
            ])->timeout(self::TIMEOUT_SECONDS)->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId));

            if ($response->successful() && $response->json('location')) {
                return [
                    'formatted_address' => $response->json('formattedAddress') ?? '',
                    'lat' => $response->json('location.latitude'),
                    'lng' => $response->json('location.longitude'),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Place details error: '.$e->getMessage());
        }

        return $this->geocode(['place_id' => $placeId]);
    }

    /**
     * The street address at a point, for "use my current location".
     *
     * @return array{formatted_address: string, lat: float|null, lng: float|null}|null
     */
    public function reverse(float $latitude, float $longitude): ?array
    {
        $result = $this->geocode(['latlng' => $latitude.','.$longitude]);

        // Keep the exact point the device reported rather than the address's centre.
        return $result ? ['lat' => $latitude, 'lng' => $longitude] + $result : null;
    }

    /**
     * @param  array<string, string>  $query
     * @return array{formatted_address: string, lat: float|null, lng: float|null}|null
     */
    private function geocode(array $query): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get('https://maps.googleapis.com/maps/api/geocode/json', $query + [
                'key' => $this->apiKey(),
            ]);

            $result = $response->successful() ? $response->json('results.0') : null;

            if ($result) {
                return [
                    'formatted_address' => $result['formatted_address'] ?? '',
                    'lat' => $result['geometry']['location']['lat'] ?? null,
                    'lng' => $result['geometry']['location']['lng'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Geocoding error: '.$e->getMessage());
        }

        return null;
    }

    private function apiKey(): string
    {
        return (string) config('services.google.map_key');
    }
}
