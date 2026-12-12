<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\SubmitBidRequest;
use App\Http\Resources\ProviderBidResource;
use App\Services\Bidding\BiddingService;
use App\Services\Provider\ProviderRequests;
use Illuminate\Http\JsonResponse;

/**
 * Marketplace bidding (postponed in the current booking flow; kept for broadcast requests).
 */
class ProviderBidController extends Controller
{
    public function __construct(protected BiddingService $biddingService) {}

    /**
     * Submit marketplace bid for a request the provider was invited to.
     */
    public function submitBid(SubmitBidRequest $request, string $requestId, ProviderRequests $requests): JsonResponse
    {
        $bid = $this->biddingService->submitBid(
            $request->user(),
            $requests->findInvolved($request->user(), $requestId),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Bid submitted successfully.',
            'data' => new ProviderBidResource($bid),
        ], 201);
    }
}
