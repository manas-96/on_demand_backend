<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Services\Provider\ProviderRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Support chats themselves live in Firestore; this lists the bookings a provider can link a ticket to.
 */
class ProviderSupportController extends Controller
{
    public function bookings(Request $request, ProviderRequests $requests): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Recent bookings retrieved.',
            'data' => $requests->recentBookings($request->user())->map(fn (ServiceRequest $booking) => [
                'id' => $booking->id,
                'request_number' => $booking->request_number,
                'status' => $booking->status?->value,
                'category' => $booking->category?->name,
                'service' => $booking->service?->name,
                'created_at' => $booking->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}
