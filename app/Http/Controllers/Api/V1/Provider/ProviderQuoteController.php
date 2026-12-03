<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateQuoteRequest;
use App\Http\Resources\QuoteResource;
use App\Services\Provider\ProviderRequests;
use App\Services\Quote\QuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderQuoteController extends Controller
{
    public function __construct(private ProviderRequests $requests, private QuoteService $quoteService) {}

    /**
     * Provider approves a technician-submitted quotation, which sends it to the customer.
     */
    public function approve(Request $request, int $quoteId): JsonResponse
    {
        $provider = $request->user();
        $approvedQuote = $this->quoteService->approveByProvider($provider, $this->requests->findQuote($provider, $quoteId));

        return response()->json([
            'success' => true,
            'message' => 'Quotation approved successfully and sent to customer.',
            'data' => new QuoteResource($approvedQuote->load('items')),
        ]);
    }

    /**
     * Provider edits a quotation's lines (and optionally approves it in the same step).
     */
    public function update(UpdateQuoteRequest $request, int $quoteId): JsonResponse
    {
        $provider = $request->user();
        $validated = $request->validated();
        $shouldApprove = (bool) ($validated['approve'] ?? false);

        $updatedQuote = $this->quoteService->updateQuoteByProvider(
            provider: $provider,
            quote: $this->requests->findQuote($provider, $quoteId),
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
