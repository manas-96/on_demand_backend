<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Exceptions\ProviderActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\AssignTechnicianRequest;
use App\Http\Requests\Provider\SetCrewRequest;
use App\Http\Resources\Provider\ProviderBookingDetailResource;
use App\Http\Resources\Provider\ProviderBookingResource;
use App\Models\ProviderJobRequest;
use App\Services\Provider\ProviderInvoicePdf;
use App\Services\Provider\ProviderJobDispatch;
use App\Services\Provider\ProviderRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * The provider's bookings for the mobile app. `{id}` is a service request id or request number.
 */
class ProviderRequestController extends Controller
{
    public function __construct(private ProviderRequests $requests) {}

    /**
     * Incoming invitations or accepted bookings (`tab`), with optional `status` and `search` filters.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tab' => ['nullable', Rule::in(['incoming', 'accepted'])],
            'status' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $provider = $request->user();
        $perPage = (int) ($validated['per_page'] ?? 15);

        $jobRequests = ($validated['tab'] ?? 'incoming') === 'accepted'
            ? $this->requests->accepted($provider, $validated['status'] ?? null, $validated['search'] ?? null, $perPage)
            : $this->requests->incoming($provider, $validated['search'] ?? null, $perPage);

        $bookings = collect($jobRequests->items())->map(function (ProviderJobRequest $jobRequest) use ($provider) {
            $serviceRequest = $jobRequest->serviceRequest;
            $serviceRequest->setRelation('providerInvitation', $jobRequest);

            if ($serviceRequest->relationLoaded('jobAssignments')) {
                $serviceRequest->setRelation(
                    'providerAssignment',
                    $serviceRequest->jobAssignments->where('is_primary', true)->firstWhere('provider_id', $provider->id),
                );
            }

            return $serviceRequest;
        });

        return response()->json([
            'success' => true,
            'message' => 'Provider requests retrieved.',
            'data' => ProviderBookingResource::collection($bookings),
            'meta' => [
                'current_page' => $jobRequests->currentPage(),
                'last_page' => $jobRequests->lastPage(),
                'total' => $jobRequests->total(),
            ],
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->detailResponse($request, $id, 'Provider request retrieved.');
    }

    /**
     * Accept the provider's invitation on a booking.
     */
    public function accept(Request $request, string $id, ProviderJobDispatch $dispatch): JsonResponse
    {
        $provider = $request->user();
        $serviceRequest = $this->requests->findInvolved($provider, $id);
        $jobRequest = $this->requests->jobRequestFor($provider, $serviceRequest);

        if (! $jobRequest) {
            throw new ProviderActionException('There is no invitation for your organization on this request.', 403);
        }

        $dispatch->accept($provider, $jobRequest);

        return $this->detailResponse($request, $id, 'Job request accepted successfully. You can now assign a technician.');
    }

    public function assignTechnician(AssignTechnicianRequest $request, string $id, ProviderJobDispatch $dispatch): JsonResponse
    {
        $assignment = $dispatch->assignTechnician(
            $request->user(),
            $this->requests->findInvolved($request->user(), $id),
            (int) $request->validated('technician_id'),
        );

        return response()->json([
            'success' => true,
            'message' => 'Technician assigned successfully.',
            'data' => $assignment,
        ]);
    }

    /**
     * Set the whole crew (one primary, the rest helpers); returns the booking detail.
     */
    public function setCrew(SetCrewRequest $request, string $id, ProviderJobDispatch $dispatch): JsonResponse
    {
        $dispatch->setCrew(
            $request->user(),
            $this->requests->findInvolved($request->user(), $id),
            $request->primaryId(),
            $request->helperIds(),
        );

        return $this->detailResponse($request, $id, 'Crew saved.');
    }

    /**
     * Add a helper to the job's crew; returns the booking detail.
     */
    public function addHelper(AssignTechnicianRequest $request, string $id, ProviderJobDispatch $dispatch): JsonResponse
    {
        $dispatch->addHelper(
            $request->user(),
            $this->requests->findInvolved($request->user(), $id),
            (int) $request->validated('technician_id'),
        );

        return $this->detailResponse($request, $id, 'Helper added to the crew.');
    }

    /**
     * Take a helper off the job's crew; returns the booking detail.
     */
    public function removeHelper(Request $request, string $id, int $technician, ProviderJobDispatch $dispatch): JsonResponse
    {
        $dispatch->removeHelper($request->user(), $this->requests->findInvolved($request->user(), $id), $technician);

        return $this->detailResponse($request, $id, 'Helper removed from the crew.');
    }

    public function technicianLocation(Request $request, string $id): JsonResponse
    {
        $location = $this->requests->technicianLocation(
            $request->user(),
            $this->requests->findInvolved($request->user(), $id),
        );

        return response()->json([
            'success' => true,
            'message' => $location ? 'Technician location retrieved.' : 'No technician assigned yet.',
            'data' => $location ? ['assigned' => true, ...$location] : ['assigned' => false],
        ]);
    }

    /**
     * Invoice PDF (attachment, or inline with `?inline=1`).
     */
    public function downloadInvoice(Request $request, string $id, ProviderInvoicePdf $invoicePdf): Response
    {
        $serviceRequest = $this->requests->findInvolved($request->user(), $id);

        $pdf = $invoicePdf->render($serviceRequest, $request->user());
        $filename = $invoicePdf->filename($serviceRequest);

        return $request->boolean('inline') ? $pdf->stream($filename) : $pdf->download($filename);
    }

    private function detailResponse(Request $request, string $id, string $message): JsonResponse
    {
        $provider = $request->user();
        $serviceRequest = $this->requests->findInvolved($provider, $id);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => new ProviderBookingDetailResource($this->requests->detailsFor($provider, $serviceRequest)),
        ]);
    }
}
