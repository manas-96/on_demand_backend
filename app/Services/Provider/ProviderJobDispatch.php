<?php

namespace App\Services\Provider;

use App\Enums\JobAssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ProviderJobRequestStatus;
use App\Enums\ServiceRequestStatus;
use App\Exceptions\ProviderActionException;
use App\Models\JobAssignment;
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

        $assignment = DB::transaction(function () use ($provider, $serviceRequest, $technicianUserId) {
            $assignment = JobAssignment::updateOrCreate(
                [
                    'service_request_id' => $serviceRequest->id,
                    'provider_id' => $provider->id,
                ],
                [
                    'technician_id' => $technicianUserId,
                    'assigned_at' => now(),
                    'status' => JobAssignmentStatus::Assigned,
                ]
            );

            $serviceRequest->update(['status' => ServiceRequestStatus::Assigned]);

            ProviderJobRequest::where('service_request_id', $serviceRequest->id)
                ->where('provider_id', $provider->id)
                ->update(['status' => ProviderJobRequestStatus::Selected]);

            return $assignment;
        });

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

        $this->email->sendRequestAcceptedOrAssignedToCustomer($serviceRequest, $provider, $techProfile->user);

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

            $this->email->sendTechnicianAssignedToTechnician($serviceRequest, $techProfile->user, $provider);
        }

        return $assignment;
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
