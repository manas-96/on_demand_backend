<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\PlaceLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Address search for signed-in customers adding an address (Google stays server-side).
 */
class CustomerPlaceController extends Controller
{
    public function __construct(private PlaceLookupService $places) {}

    public function autocomplete(Request $request): JsonResponse
    {
        $validated = $request->validate(['query' => ['required', 'string', 'max:200']]);

        return response()->json($this->places->autocomplete($validated['query']));
    }

    public function details(Request $request): JsonResponse
    {
        $validated = $request->validate(['place_id' => ['required', 'string', 'max:300']]);

        $details = $this->places->details($validated['place_id']);

        return $details
            ? response()->json($details)
            : response()->json(['message' => 'We couldn’t find that address. Try another one.'], 404);
    }

    public function reverse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $details = $this->places->reverse((float) $validated['lat'], (float) $validated['lng']);

        return $details
            ? response()->json($details)
            : response()->json(['message' => 'We couldn’t find an address for your location.'], 404);
    }
}
