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
     */
    public function accept(User $provider, ProviderJobRequest $jobRequest): ServiceRequest
    {
        $serviceRequest = $jobRequest->serviceRequest;

        DB::transaction(function () use ($jobRequest, $serviceRequest) {
            $jobRequest->update(['status' => ProviderJobRequestStatus::Selected]);
            $serviceRequest->update(['status' => ServiceRequestStatus::Awarded]);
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

        $this->push->send(
            userId: $technicianUserId,
            title: 'New Job Assignment',
            body: 'You have been assigned to a new service request.',
            type: NotificationType::Booking->value,
            data: $bookingData,
            eventId: $serviceRequest->request_number.'_tech_assigned_tech_'.$technicianUserId.'_'.now()->timestamp
        );

        $this->email->sendRequestAcceptedOrAssignedToCustomer($serviceRequest, $provider, $techProfile->user);
        $this->email->sendTechnicianAssignedToTechnician($serviceRequest, $techProfile->user, $provider);

        return $assignment;
    }
}
