<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\SendPartnerOfferRequest;
use App\Http\Resources\Provider\PartnerOfferResource;
use App\Http\Resources\Provider\ProviderBookingDetailResource;
use App\Models\User;
use App\Services\Provider\PartnerOffers;
use App\Services\Provider\ProviderRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Partner jobs over the API: companies offer jobs to independent pros; pros answer in their job-offer inbox.
 */
class PartnerOfferController extends Controller
{
    public function __construct(
        private readonly PartnerOffers $offers,
        private readonly ProviderRequests $requests,
    ) {}

    /**
     * Independent pros the company can offer this job to.
     */
    public function candidates(Request $request, string $id): JsonResponse
    {
        $serviceRequest = $this->requests->findInvolved($request->user(), $id);
        $pros = $this->offers->candidates($request->user(), $serviceRequest, $request->string('search')->trim()->value() ?: null);

        return response()->json([
            'success' => true,
            'message' => 'Pros retrieved.',
            'data' => $pros->map(fn (User $pro) => [
                'id' => $pro->id,
                'name' => $pro->name,
                'offers_this_service' => (int) $pro->offers_this_service > 0,
            ])->values(),
        ]);
    }

    public function store(SendPartnerOfferRequest $request, string $id): JsonResponse
    {
        $provider = $request->user();
        $serviceRequest = $this->requests->findInvolved($provider, $id);
        $sent = $this->offers->send($provider, $serviceRequest, $request->validated('pro_ids'), $request->terms());

        return response()->json([
            'success' => true,
            'message' => $sent->count() === 1 ? 'Offer sent.' : "Offer sent to {$sent->count()} pros. The first to accept gets the job.",
            'data' => new ProviderBookingDetailResource($this->requests->detailsFor($provider, $serviceRequest)),
        ], 201);
    }

    public function withdraw(Request $request, int $offer): JsonResponse
    {
        $withdrawn = $this->offers->withdraw($request->user(), $offer);

        return response()->json([
            'success' => true,
            'message' => 'Offer withdrawn.',
            'data' => new ProviderBookingDetailResource($this->requests->detailsFor($request->user(), $withdrawn->serviceRequest)),
        ]);
    }

    /**
     * The pro's job-offer inbox.
     */
    public function inbox(Request $request): JsonResponse
    {
        $page = $this->offers->inbox($request->user(), min(max($request->integer('per_page', 20), 1), 50));
        $page->getCollection()->each->setRelation('pro', $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Job offers retrieved.',
            'data' => PartnerOfferResource::collection($page->items()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'open_count' => $this->offers->openCount($request->user()),
            ],
        ]);
    }

    public function accept(Request $request, int $offer): JsonResponse
    {
        $accepted = $this->offers->accept($request->user(), $offer);

        return response()->json([
            'success' => true,
            'message' => 'Job accepted. It is in your jobs list now.',
            'data' => new PartnerOfferResource($accepted->load(['serviceRequest.category', 'serviceRequest.service', 'company.providerProfile'])),
        ]);
    }

    public function decline(Request $request, int $offer): JsonResponse
    {
        $declined = $this->offers->decline($request->user(), $offer);

        return response()->json([
            'success' => true,
            'message' => 'Offer declined.',
            'data' => new PartnerOfferResource($declined->load(['serviceRequest.category', 'serviceRequest.service', 'company.providerProfile'])),
        ]);
    }
}
