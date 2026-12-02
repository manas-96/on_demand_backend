<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PlaceLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPlaceController extends Controller
{
    public function __construct(private PlaceLookupService $places) {}

    /**
     * Fetch address suggestions using Google Places API (New) with Geocoding fallback.
     */
    public function autocomplete(Request $request): JsonResponse
    {
        return response()->json($this->places->autocomplete((string) $request->query('query', $request->query('input', ''))));
    }

    /**
     * Fetch place details (formatted address, lat, lng) by place_id.
     */
    public function details(Request $request): JsonResponse
    {
        $placeId = trim((string) $request->query('place_id', ''));

        if ($placeId === '') {
            return response()->json(['error' => 'place_id is required'], 422);
        }

        $details = $this->places->details($placeId);

        return $details
            ? response()->json($details)
            : response()->json(['error' => 'Place details not found'], 404);
    }
}
