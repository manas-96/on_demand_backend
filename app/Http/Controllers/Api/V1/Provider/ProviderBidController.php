<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\AssignTechnicianRequest;
use App\Http\Requests\Provider\SubmitBidRequest;
use App\Http\Requests\Provider\UpdateQuoteRequest;
use App\Http\Resources\ProviderBidResource;
use App\Http\Resources\QuoteResource;
use App\Models\ProviderEarning;
use App\Models\ProviderJobRequest;
use App\Models\ServiceRequest;
use App\Services\Bidding\BiddingService;
use App\Services\Provider\ProviderJobDispatch;
use App\Services\Provider\ProviderRequests;
use App\Services\Quote\QuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderBidController extends Controller
{
    public function __construct(protected BiddingService $biddingService) {}

    /**
     * Get incoming requests dispatched to this provider.
     */
    public function incomingRequests(Request $request): JsonResponse
    {
        $provider = $request->user();
        if (! $provider->isProvider()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized actor.'], 403);
        }

        $invitations = ProviderJobRequest::with(['serviceRequest.category', 'serviceRequest.service', 'serviceRequest.customer'])
            ->where('provider_id', $provider->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Incoming job requests retrieved.',
            'data' => $invitations,
        ]);
    }

    /**
     * Submit marketplace bid for a request.
     */
    public function submitBid(SubmitBidRequest $request, int $requestId): JsonResponse
    {
        $serviceRequest = ServiceRequest::findOrFail($requestId);

        $bid = $this->biddingService->submitBid(
            $request->user(),
            $serviceRequest,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Bid submitted successfully.',
            'data' => new ProviderBidResource($bid),
        ], 201);
    }

    /**
     * Assign employed technician to awarded request.
     */
    public function assignTechnician(AssignTechnicianRequest $request, int $requestId, ProviderRequests $requests, ProviderJobDispatch $dispatch): JsonResponse
    {
        $assignment = $dispatch->assignTechnician(
            $request->user(),
            $requests->findServiceRequest($request->user(), $requestId),
            (int) $request->validated('technician_id'),
        );

        return response()->json([
            'success' => true,
            'message' => 'Technician assigned successfully.',
            'data' => $assignment,
        ]);
    }

    /**
     * View provider earnings.
     */
    public function earnings(Request $request): JsonResponse
    {
        if (! $request->user()->isProvider()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized actor.'], 403);
        }

        $earnings = ProviderEarning::with('serviceRequest')
            ->where('provider_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Earnings ledger retrieved.',
            'data' => $earnings,
        ]);
    }

    /**
     * Provider approves technician-submitted quotation.
     */
    public function approveQuote(Request $request, int $quoteId, QuoteService $quoteService, ProviderRequests $requests): JsonResponse
    {
        $provider = $request->user();
        if (! $provider->isProvider()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized actor.'], 403);
        }

        $approvedQuote = $quoteService->approveByProvider($provider, $requests->findQuote($provider, $quoteId));

        return response()->json([
            'success' => true,
            'message' => 'Quotation approved successfully and sent to customer.',
            'data' => new QuoteResource($approvedQuote->load('items')),
        ]);
    }

    /**
     * Provider updates technician-submitted quotation details.
     */
    public function updateQuote(UpdateQuoteRequest $request, int $quoteId, QuoteService $quoteService, ProviderRequests $requests): JsonResponse
    {
        $provider = $request->user();
        $validated = $request->validated();
        $shouldApprove = (bool) ($validated['approve'] ?? false);

        $updatedQuote = $quoteService->updateQuoteByProvider(
            provider: $provider,
            quote: $requests->findQuote($provider, $quoteId),
            items: $validated['items'],
            taxRate: (float) ($validated['tax_rate'] ?? 0.05),
            discount: (float) ($validated['discount'] ?? 0.00),
            notes: $validated['notes'] ?? null,
            approve: $shouldApprove
        );

        return response()->json([
            'success' => true,
            'message' => $shouldApprove
                ? 'Quotation updated and approved successfully! Sent to customer.'
                : 'Quotation updated successfully.',
            'data' => new QuoteResource($updatedQuote),
        ]);
    }
}
