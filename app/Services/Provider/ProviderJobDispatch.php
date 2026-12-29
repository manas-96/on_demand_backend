<?php

namespace App\Services\Provider;

use App\Enums\JobAssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ProviderJobRequestStatus;
use App\Enums\ServiceRequestStatus;
use App\Exceptions\ProviderActionException;
use App\Models\JobAssignment;
use App\Models\JobPartnerOffer;
use App\Models\ProviderJobRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\EmailNotificationService;
use App\Services\PushNotificationService;
use Illuminate\Support\Facades\DB;

/**
 * Provider-side booking transitions (accept a request, assign a technician), shared by the provider
 * web panel and the provider API so both move a booking through the same states and notifications.
 */
class ProviderJobDispatch
{
    public function __construct(
        private ProviderRequests $requests,
        private ProviderTechnicians $technicians,
        private PushNotificationService $push,
        private EmailNotificationService $email,
    ) {}

    /**
     * Accept an invitation: the provider is selected and the request is awarded to them.
     * Accepting an invitation that is already accepted is a no-op (no repeat notifications).
     *
     * @throws ProviderActionException when the invitation is closed, the request is cancelled or completed,
     *                                 or another provider already has the request.
     */
    public function accept(User $provider, ProviderJobRequest $jobRequest): ServiceRequest
    {
        if ($jobRequest->status === ProviderJobRequestStatus::Selected) {
            return $jobRequest->serviceRequest;
        }

        if (in_array($jobRequest->status, [ProviderJobRequestStatus::Declined, ProviderJobRequestStatus::Expired, ProviderJobRequestStatus::Rejected], true)) {
            throw new ProviderActionException('This invitation is no longer open.');
        }

        $serviceRequest = DB::transaction(function () use ($provider, $jobRequest) {
            // Lock the booking so two providers accepting at once cannot both win it.
            $serviceRequest = ServiceRequest::whereKey($jobRequest->service_request_id)->lockForUpdate()->firstOrFail();

            if ($serviceRequest->status === ServiceRequestStatus::Cancelled) {
                throw new ProviderActionException('This request has been cancelled by the customer.');
            }

            if ($serviceRequest->status === ServiceRequestStatus::Completed) {
                throw new ProviderActionException('This request has already been completed.');
            }

            if ($this->isTakenByAnotherProvider($provider, $serviceRequest)) {
                throw new ProviderActionException('This request has already been accepted by another provider.', 409);
            }

            $jobRequest->update(['status' => ProviderJobRequestStatus::Selected]);
            $serviceRequest->update(['status' => ServiceRequestStatus::Awarded]);

            return $serviceRequest;
        });

        $this->push->send(
            userId: $serviceRequest->customer_id,
            title: 'Job Accepted',
            body: 'Your service request has been accepted by the provider.',
            type: NotificationType::Booking->value,
            data: [
                'type' => 'booking',
                'booking_id' => $serviceRequest->request_number,
                'screen' => 'booking_details',
            ],
            eventId: $serviceRequest->request_number.'_accepted_'.$serviceRequest->customer_id.'_'.now()->timestamp
        );

        $this->email->sendRequestAcceptedOrAssignedToCustomer($serviceRequest, $provider);

        return $serviceRequest;
    }

    /**
     * Assign (or reassign) one of the provider's technicians to a request the provider is involved in.
     *
     * @throws ProviderActionException when assignment is still locked or the technician is not assignable.
     */
    public function assignTechnician(User $provider, ServiceRequest $serviceRequest, int $technicianUserId): JobAssignment
    {
        if (! $this->requests->isInvolved($provider, $serviceRequest)) {
            throw new ProviderActionException('This service request is not assigned to your organization.', 403);
        }

        if (! $serviceRequest->isTechnicianAssignmentAllowed()) {
            $unlockDate = $serviceRequest->preferred_date->format('Y-m-d');

            throw new ProviderActionException(
                "Technician assignment is locked until the scheduled booking date ({$serviceRequest->preferred_date->format('M d, Y')}).",
                422,
                ['unlock_date' => $unlockDate],
            );
        }

        $techProfile = $this->technicians->findAssignable($provider, $technicianUserId);

        if (! $techProfile) {
            throw new ProviderActionException('Selected technician is inactive or does not belong to your organization.');
        }

        return $this->placePrimary($provider, $serviceRequest, $techProfile->user);
    }

    /**
     * Put one of the provider's own technicians on the job as primary (hired partner pros only help).
     * A partner pro who led the job under the earlier rules is released from their offer (call-out fee if they had arrived).
     */
    private function placePrimary(User $provider, ServiceRequest $serviceRequest, User $technician): JobAssignment
    {
        $technicianUserId = $technician->id;

        $assignment = DB::transaction(function () use ($provider, $serviceRequest, $technicianUserId) {
            $current = JobAssignment::where('service_request_id', $serviceRequest->id)
                ->where('provider_id', $provider->id)
                ->primary()
                ->lockForUpdate()
                ->first();

            if ($current?->partner_offer_id && $current->technician_id !== $technicianUserId) {
                app(PartnerOffers::class)->release($current, 'replaced as lead technician');
            }

            // A helper promoted to primary leaves the helper list.
            JobAssignment::where('service_request_id', $serviceRequest->id)
                ->where('technician_id', $technicianUserId)
                ->where('is_primary', false)
                ->delete();

            $assignment = JobAssignment::updateOrCreate(
                [
                    'service_request_id' => $serviceRequest->id,
                    'provider_id' => $provider->id,
                    'is_primary' => true,
                ],
                [
                    'technician_id' => $technicianUserId,
                    'partner_offer_id' => null,
                    'assigned_at' => now(),
                    'accepted_at' => null,
                    'arrived_at' => null,
                    'status' => JobAssignmentStatus::Assigned,
                ]
            );

            if ($serviceRequest->status !== ServiceRequestStatus::InProgress) {
                $serviceRequest->update(['status' => ServiceRequestStatus::Assigned]);
            }

            ProviderJobRequest::where('service_request_id', $serviceRequest->id)
                ->where('provider_id', $provider->id)
                ->update(['status' => ProviderJobRequestStatus::Selected]);

            return $assignment;
        });

        // Callers may wrap this in a transaction: tell people only once it is saved.
        DB::afterCommit(function () use ($provider, $serviceRequest, $technician, $technicianUserId) {
            $bookingData = [
                'type' => 'booking',
                'booking_id' => $serviceRequest->request_number,
                'screen' => 'booking_details',
            ];

            $this->push->send(
                userId: $serviceRequest->customer_id,
                title: 'Technician Assigned',
                body: 'A technician has been assigned to your service request.',
                type: NotificationType::Booking->value,
                data: $bookingData,
                eventId: $serviceRequest->request_number.'_tech_assigned_cust_'.$technicianUserId.'_'.now()->timestamp
            );

            $this->email->sendRequestAcceptedOrAssignedToCustomer($serviceRequest, $provider, $technician);

            // A provider who assigns the job to themselves needs no "new assignment" alert.
            if ($technicianUserId !== $provider->id) {
                $this->push->send(
                    userId: $technicianUserId,
                    title: 'New Job Assignment',
                    body: 'You have been assigned to a new service request.',
                    type: NotificationType::Booking->value,
                    data: $bookingData,
                    eventId: $serviceRequest->request_number.'_tech_assigned_tech_'.$technicianUserId.'_'.now()->timestamp
                );

                $this->email->sendTechnicianAssignedToTechnician($serviceRequest, $technician, $provider);
            }
        });

        return $assignment;
    }

    /**
     * Set the provider's own technicians on a job in one go: one primary, the rest helpers.
     *
     * Only what changed is touched, so technicians who stay in the same role keep their check-in state. A primary
     * who becomes a helper keeps theirs too. Helpers the provider could not pick here (partner pros, deactivated
     * technicians) stay on the job until removed one by one. The current primary may stay even if they are one of those.
     *
     * @param  list<int>  $helperUserIds  the primary is ignored if listed here too
     *
     * @throws ProviderActionException
     */
    public function setCrew(User $provider, ServiceRequest $serviceRequest, int $primaryUserId, array $helperUserIds): void
    {
        DB::transaction(function () use ($provider, $serviceRequest, $primaryUserId, $helperUserIds) {
            // Lock the booking so a double submit cannot add the same helper twice.
            $serviceRequest = ServiceRequest::whereKey($serviceRequest->id)->lockForUpdate()->firstOrFail();

            if (in_array($serviceRequest->status, [ServiceRequestStatus::Completed, ServiceRequestStatus::Cancelled], true)) {
                throw new ProviderActionException('The crew cannot change on a closed job.');
            }

            $current = $this->requests->assignmentFor($provider, $serviceRequest);
            $keepsPrimary = $current?->technician_id === $primaryUserId && $current->status !== JobAssignmentStatus::Declined;
            $assignableIds = $this->technicians->assignable($provider)->pluck('user_id')->all();
            $helperUserIds = array_values(array_diff(array_unique($helperUserIds), [$primaryUserId]));
            $pickedIds = $keepsPrimary ? $helperUserIds : [$primaryUserId, ...$helperUserIds];

            if (array_diff($pickedIds, $assignableIds) !== []) {
                throw new ProviderActionException('Selected technician is inactive or does not belong to your organization.');
            }

            $currentHelperIds = $this->requests->crewFor($provider, $serviceRequest)->pluck('technician_id')->all();

            foreach (array_intersect($currentHelperIds, $assignableIds) as $helperId) {
                if ($helperId !== $primaryUserId && ! in_array($helperId, $helperUserIds, true)) {
                    $this->removeHelper($provider, $serviceRequest, $helperId);
                }
            }

            if (! $keepsPrimary) {
                $this->assignTechnician($provider, $serviceRequest, $primaryUserId);
            }

            foreach (array_diff($helperUserIds, $currentHelperIds) as $helperId) {
                $helper = $this->addHelper($provider, $serviceRequest, $helperId);

                if ($helperId === $current?->technician_id && $current->status !== JobAssignmentStatus::Declined) {
                    $helper->update($current->only(['status', 'accepted_at', 'arrived_at']));
                }
            }
        });
    }

    /**
     * Add one of the provider's technicians to the job's crew as a helper. The job needs a primary first.
     *
     * @throws ProviderActionException
     */
    public function addHelper(User $provider, ServiceRequest $serviceRequest, int $technicianUserId): JobAssignment
    {
        $primary = $this->assertCrewCanChange($provider, $serviceRequest);

        if ($primary->technician_id === $technicianUserId) {
            throw new ProviderActionException('This technician is already the primary technician on this job.');
        }

        $techProfile = $this->technicians->findAssignable($provider, $technicianUserId);

        if (! $techProfile) {
            throw new ProviderActionException('Selected technician is inactive or does not belong to your organization.');
        }

        return $this->placeHelper($provider, $serviceRequest, $techProfile->user, $primary);
    }

    /**
     * Put a technician on the job's crew as a helper (the company's own, or a partner pro hired through an offer).
     *
     * @throws ProviderActionException when they are already on the crew.
     */
    public function placeHelper(User $provider, ServiceRequest $serviceRequest, User $technician, JobAssignment $primary, ?JobPartnerOffer $offer = null): JobAssignment
    {
        $technicianUserId = $technician->id;

        $existing = JobAssignment::where('service_request_id', $serviceRequest->id)
            ->where('technician_id', $technicianUserId)
            ->where('is_primary', false)
            ->first();

        if ($existing && $existing->status !== JobAssignmentStatus::Declined) {
            throw new ProviderActionException('This technician is already on the crew.');
        }

        $helper = $existing ?? new JobAssignment([
            'service_request_id' => $serviceRequest->id,
            'provider_id' => $provider->id,
            'technician_id' => $technicianUserId,
            'is_primary' => false,
        ]);
        $helper->fill([
            'partner_offer_id' => $offer?->id,
            'assigned_at' => now(),
            'accepted_at' => $offer ? now() : null,
            'arrived_at' => null,
            'status' => $offer ? JobAssignmentStatus::Accepted : JobAssignmentStatus::Assigned,
        ])->save();

        if ($technicianUserId !== $provider->id && ! $offer) {
            DB::afterCommit(fn () => $this->push->send(
                userId: $technicianUserId,
                title: 'Added to a crew',
                body: "You are helping on {$serviceRequest->request_number}. {$primary->technician?->name} leads the job.",
                type: NotificationType::Booking->value,
                data: ['type' => 'booking', 'booking_id' => $serviceRequest->request_number, 'screen' => 'booking_details'],
                eventId: $serviceRequest->request_number.'_crew_added_'.$technicianUserId.'_'.now()->timestamp
            ));
        }

        return $helper;
    }

    /**
     * Take a helper off the job's crew.
     *
     * @throws ProviderActionException
     */
    public function removeHelper(User $provider, ServiceRequest $serviceRequest, int $technicianUserId): void
    {
        $this->assertCrewCanChange($provider, $serviceRequest);

        $helper = JobAssignment::where('service_request_id', $serviceRequest->id)
            ->where('provider_id', $provider->id)
            ->where('technician_id', $technicianUserId)
            ->helpers()
            ->first();

        if (! $helper) {
            throw new ProviderActionException('This technician is not on the crew.', 404);
        }

        if ($helper->partner_offer_id) {
            app(PartnerOffers::class)->release($helper, 'removed from the crew');
        }

        $helper->update(['status' => JobAssignmentStatus::Declined]);

        if ($technicianUserId !== $provider->id) {
            DB::afterCommit(fn () => $this->push->send(
                userId: $technicianUserId,
                title: 'Removed from a crew',
                body: "You are no longer helping on {$serviceRequest->request_number}.",
                type: NotificationType::Booking->value,
                data: ['type' => 'booking', 'booking_id' => $serviceRequest->request_number],
                eventId: $serviceRequest->request_number.'_crew_removed_'.$technicianUserId.'_'.now()->timestamp
            ));
        }
    }

    /**
     * The primary assignment, when the crew may still change: the provider is on the job, it has a primary, and it is not closed.
     *
     * @throws ProviderActionException
     */
    private function assertCrewCanChange(User $provider, ServiceRequest $serviceRequest): JobAssignment
    {
        if (! $this->requests->isInvolved($provider, $serviceRequest)) {
            throw new ProviderActionException('This service request is not assigned to your organization.', 403);
        }

        if (in_array($serviceRequest->status, [ServiceRequestStatus::Completed, ServiceRequestStatus::Cancelled], true)) {
            throw new ProviderActionException('The crew cannot change on a closed job.');
        }

        $primary = $this->requests->assignmentFor($provider, $serviceRequest);

        if (! $primary) {
            throw new ProviderActionException('Assign a primary technician first.');
        }

        return $primary;
    }

    /**
     * Whether the provider can accept now (what accept() would allow, without the lock).
     */
    public function canAccept(User $provider, ServiceRequest $serviceRequest, ?ProviderJobRequest $jobRequest): bool
    {
        return $jobRequest !== null
            && in_array($jobRequest->status, [ProviderJobRequestStatus::Sent, ProviderJobRequestStatus::Viewed, ProviderJobRequestStatus::BidSubmitted], true)
            && ! in_array($serviceRequest->status, [ServiceRequestStatus::Cancelled, ServiceRequestStatus::Completed], true)
            && ! $this->isTakenByAnotherProvider($provider, $serviceRequest);
    }

    /**
     * Whether the booking already belongs to a different provider: targeted at them, assigned by them,
     * or their invitation was selected.
     */
    private function isTakenByAnotherProvider(User $provider, ServiceRequest $serviceRequest): bool
    {
        if ($serviceRequest->target_provider_id && $serviceRequest->target_provider_id !== $provider->id) {
            return true;
        }

        if (JobAssignment::where('service_request_id', $serviceRequest->id)->where('provider_id', '!=', $provider->id)->exists()) {
            return true;
        }

        return ProviderJobRequest::where('service_request_id', $serviceRequest->id)
            ->where('provider_id', '!=', $provider->id)
            ->where('status', ProviderJobRequestStatus::Selected)
            ->exists();
    }
}
