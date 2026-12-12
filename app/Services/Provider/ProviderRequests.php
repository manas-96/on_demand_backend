<?php

namespace App\Services\Provider;

use App\Models\JobAssignment;
use App\Models\JobInspection;
use App\Models\JobPartnerOffer;
use App\Models\JobProgress;
use App\Models\ProviderBid;
use App\Models\ProviderJobRequest;
use App\Models\Quote;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read side of the provider's job requests, shared by the provider web panel and the provider API.
 * Every lookup is scoped to the signed-in provider; anything else is a 404.
 */
class ProviderRequests
{
    public function __construct(private ProviderTechnicians $technicians) {}

    /**
     * Invitations the provider has not yet acted on (no assignment of theirs on the request).
     */
    public function incoming(User $provider, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = ProviderJobRequest::with(['serviceRequest.category', 'serviceRequest.subCategory', 'serviceRequest.service', 'serviceRequest.customer'])
            ->where('provider_id', $provider->id)
            ->whereIn('status', ['sent', 'viewed'])
            ->whereDoesntHave('serviceRequest.jobAssignments', function (Builder $q) use ($provider) {
                $q->where('provider_id', $provider->id);
            });

        $this->applySearch($query, $search);

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    /**
     * Requests the provider accepted, was selected for, or has an assignment on.
     */
    public function accepted(User $provider, ?string $status = null, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = ProviderJobRequest::with([
            'serviceRequest.category',
            'serviceRequest.subCategory',
            'serviceRequest.service',
            'serviceRequest.customer',
            'serviceRequest.quotes.items',
            'serviceRequest.jobAssignments.technician',
        ])
            ->where('provider_id', $provider->id)
            ->where(function (Builder $q) use ($provider) {
                $q->whereIn('status', ['selected', 'accepted', 'bid_submitted'])
                    ->orWhereHas('serviceRequest.jobAssignments', function (Builder $aQ) use ($provider) {
                        $aQ->where('provider_id', $provider->id);
                    });
            });

        if ($status) {
            if (in_array($status, ['selected', 'accepted'])) {
                $query->whereHas('serviceRequest', function (Builder $q) {
                    $q->whereIn('status', ['awarded', 'selected', 'invited', 'in_negotiation']);
                });
            } else {
                $query->whereHas('serviceRequest', function (Builder $q) use ($status) {
                    $q->where('status', $status);
                });
            }
        }

        $this->applySearch($query, $search);

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    /**
     * The provider's own job request (invitation) by id.
     */
    public function findJobRequest(User $provider, int $jobRequestId): ProviderJobRequest
    {
        return ProviderJobRequest::where('provider_id', $provider->id)->findOrFail($jobRequestId);
    }

    /**
     * Web panel lookup: a service request the provider is involved in, by the provider's job request id first,
     * then by service request id. The API must use findInvolved(), which never reads a job request id.
     */
    public function findServiceRequest(User $provider, int $id): ServiceRequest
    {
        $jobRequest = ProviderJobRequest::with('serviceRequest')
            ->where('provider_id', $provider->id)
            ->find($id);

        if ($jobRequest?->serviceRequest) {
            return $jobRequest->serviceRequest;
        }

        return $this->findInvolved($provider, $id);
    }

    /**
     * A service request the provider is involved in (invited, targeted directly, or assigned),
     * by service request id or request number.
     */
    public function findInvolved(User $provider, int|string $idOrNumber): ServiceRequest
    {
        return ServiceRequest::query()
            ->when(
                ctype_digit((string) $idOrNumber),
                fn (Builder $q) => $q->whereKey((int) $idOrNumber),
                fn (Builder $q) => $q->where('request_number', (string) $idOrNumber),
            )
            ->where(fn (Builder $q) => $this->scopeInvolving($q, $provider))
            ->firstOrFail();
    }

    /**
     * The provider's invitation on a service request, if they were invited.
     */
    public function jobRequestFor(User $provider, ServiceRequest $serviceRequest): ?ProviderJobRequest
    {
        return ProviderJobRequest::where('provider_id', $provider->id)
            ->where('service_request_id', $serviceRequest->id)
            ->latest()
            ->first();
    }

    /**
     * A quotation the provider owns.
     */
    public function findQuote(User $provider, int $quoteId): Quote
    {
        return Quote::where('provider_id', $provider->id)->findOrFail($quoteId);
    }

    /**
     * Everything the web request detail page shows, by the provider's job request id.
     *
     * @return array{jobRequest: ProviderJobRequest, serviceRequest: ServiceRequest, myBid: ?ProviderBid, assignment: ?JobAssignment, technicians: Collection<int, TechnicianProfile>, quote: ?Quote, inspections: Collection<int, JobInspection>, progressUpdates: Collection<int, JobProgress>}
     */
    public function details(User $provider, int $jobRequestId): array
    {
        $jobRequest = $this->findJobRequest($provider, $jobRequestId);

        return $this->detailsFor($provider, $jobRequest->serviceRequest, $jobRequest);
    }

    /**
     * Everything a request detail screen shows for a service request the provider is involved in.
     *
     * @return array{jobRequest: ?ProviderJobRequest, serviceRequest: ServiceRequest, myBid: ?ProviderBid, assignment: ?JobAssignment, technicians: Collection<int, TechnicianProfile>, quote: ?Quote, inspections: Collection<int, JobInspection>, progressUpdates: Collection<int, JobProgress>}
     */
    public function detailsFor(User $provider, ServiceRequest $serviceRequest, ?ProviderJobRequest $jobRequest = null): array
    {
        $serviceRequest->loadMissing(['category', 'subCategory', 'service', 'customer', 'photos']);

        return [
            'jobRequest' => $jobRequest ?? $this->jobRequestFor($provider, $serviceRequest),
            'serviceRequest' => $serviceRequest,
            'myBid' => ProviderBid::with('offers')
                ->where('service_request_id', $serviceRequest->id)
                ->where('provider_id', $provider->id)
                ->first(),
            'assignment' => $this->assignmentFor($provider, $serviceRequest),
            'crew' => $this->crewFor($provider, $serviceRequest),
            'partnerOffers' => JobPartnerOffer::with('pro')
                ->where('service_request_id', $serviceRequest->id)
                ->where('company_id', $provider->id)
                ->latest('id')
                ->get(),
            'technicians' => $this->technicians->assignable($provider),
            'quote' => Quote::with(['items', 'technician'])
                ->where('service_request_id', $serviceRequest->id)
                ->latest()
                ->first(),
            'inspections' => JobInspection::with('technician')
                ->where('service_request_id', $serviceRequest->id)
                ->latest()
                ->get(),
            'progressUpdates' => JobProgress::with('technician')
                ->where('service_request_id', $serviceRequest->id)
                ->latest()
                ->get(),
        ];
    }

    /**
     * The provider's technician assignment on a service request, if any.
     */
    public function assignmentFor(User $provider, ServiceRequest $serviceRequest): ?JobAssignment
    {
        return JobAssignment::with('technician')
            ->where('service_request_id', $serviceRequest->id)
            ->where('provider_id', $provider->id)
            ->primary()
            ->first();
    }

    /**
     * Helpers on the provider's crew for a service request (the primary is assignmentFor()).
     *
     * @return Collection<int, JobAssignment>
     */
    public function crewFor(User $provider, ServiceRequest $serviceRequest): Collection
    {
        return JobAssignment::with('technician')
            ->where('service_request_id', $serviceRequest->id)
            ->where('provider_id', $provider->id)
            ->helpers()
            ->oldest('id')
            ->get();
    }

    /**
     * Live location of the technician assigned to the provider's request, or null when none is assigned.
     *
     * @return array{technician_id: int, technician_name: string, technician_email: ?string, technician_phone: string, duty_status: string, assignment_status: string, latitude: ?float, longitude: ?float, destination_latitude: float, destination_longitude: float, destination_address: string, last_updated: ?string}|null
     */
    public function technicianLocation(User $provider, ServiceRequest $serviceRequest): ?array
    {
        $assignment = JobAssignment::with(['technician.technicianProfile'])
            ->where('service_request_id', $serviceRequest->id)
            ->where('provider_id', $provider->id)
            ->primary()
            ->first();

        if (! $assignment || ! $assignment->technician) {
            return null;
        }

        $techUser = $assignment->technician;
        $profile = $techUser->technicianProfile;

        $destLat = (float) ($serviceRequest->latitude ?? 12.9716);
        $destLng = (float) ($serviceRequest->longitude ?? 77.5946);

        // Null until the technician shares a location: never show an invented position.
        $hasLocation = $profile?->current_latitude !== null && $profile?->current_longitude !== null;
        $techLat = $hasLocation ? (float) $profile->current_latitude : null;
        $techLng = $hasLocation ? (float) $profile->current_longitude : null;

        $statusVal = is_object($assignment->status) ? $assignment->status->value : (string) $assignment->status;

        return [
            'technician_id' => $techUser->id,
            'technician_name' => $techUser->name,
            'technician_email' => $techUser->email,
            'technician_phone' => $techUser->phone ?? 'N/A',
            'duty_status' => $profile?->duty_status ?? 'online',
            'assignment_status' => ucfirst(str_replace('_', ' ', $statusVal)),
            'latitude' => $techLat,
            'longitude' => $techLng,
            'destination_latitude' => $destLat,
            'destination_longitude' => $destLng,
            'destination_address' => $serviceRequest->address_line ?? 'Service Location',
            'last_updated' => $hasLocation ? ($profile->last_location_at?->diffForHumans() ?? 'Just now') : null,
        ];
    }

    /**
     * Recent bookings the provider is involved in (to link from support tickets).
     *
     * @return Collection<int, ServiceRequest>
     */
    public function recentBookings(User $provider, int $limit = 25): Collection
    {
        return ServiceRequest::where(function (Builder $q) use ($provider) {
            $q->where('target_provider_id', $provider->id)
                ->orWhereHas('jobAssignments', fn (Builder $ja) => $ja->where('provider_id', $provider->id))
                ->orWhereHas('quotes', fn (Builder $qq) => $qq->where('provider_id', $provider->id));
        })
            ->with(['category', 'service'])
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * Whether the provider is involved in the service request (invited, targeted directly, or assigned).
     */
    public function isInvolved(User $provider, ServiceRequest $serviceRequest): bool
    {
        return ServiceRequest::whereKey($serviceRequest->id)
            ->where(fn (Builder $q) => $this->scopeInvolving($q, $provider))
            ->exists();
    }

    private function scopeInvolving(Builder $query, User $provider): void
    {
        $query->where('target_provider_id', $provider->id)
            ->orWhereHas('jobAssignments', fn (Builder $aq) => $aq->where('provider_id', $provider->id))
            ->orWhereHas('providerJobRequests', fn (Builder $pq) => $pq->where('provider_id', $provider->id));
    }

    private function applySearch(Builder $query, ?string $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        $query->whereHas('serviceRequest', function (Builder $q) use ($search) {
            $q->where(function (Builder $sub) use ($search) {
                $sub->where('request_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('address_line', 'like', "%{$search}%")
                    ->orWhereHas('customer', function (Builder $cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('category', fn (Builder $catQ) => $catQ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('service', fn (Builder $servQ) => $servQ->where('name', 'like', "%{$search}%"));
            });
        });
    }
}
