<?php

namespace App\Services\Booking;

use App\Enums\JobAssignmentStatus;
use App\Enums\NotificationType;
use App\Enums\ServiceRequestStatus;
use App\Models\JobStatusHistory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\EmailNotificationService;
use App\Services\Provider\PartnerOffers;
use App\Services\PushNotificationService;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

/**
 * A customer cancelling their own booking (app API and web portal): allowed until the work is in
 * progress; any active assignment is declined, the change is recorded, and the provider, technician
 * and customer are told. No deposit refund happens here.
 */
class BookingCancellationService
{
    public static function canCancel(ServiceRequest $serviceRequest): bool
    {
        return ! in_array($serviceRequest->status, [
            ServiceRequestStatus::Cancelled,
            ServiceRequestStatus::Completed,
            ServiceRequestStatus::InProgress,
        ], true);
    }

    /**
     * @throws ValidationException when the booking can no longer be cancelled
     */
    public function cancel(ServiceRequest $serviceRequest, User $customer, ?string $reason = null): ServiceRequest
    {
        $message = match ($serviceRequest->status) {
            ServiceRequestStatus::Cancelled => 'Service request is already cancelled.',
            ServiceRequestStatus::Completed => 'Cannot cancel a completed service request.',
            ServiceRequestStatus::InProgress => 'Cannot cancel a service request that is already in progress. Please contact support.',
            default => null,
        };

        if ($message) {
            throw ValidationException::withMessages(['booking' => $message]);
        }

        $serviceRequest->loadMissing(['customer', 'category', 'targetProvider', 'jobAssignments.technician', 'jobAssignments.provider']);
        $oldStatus = $serviceRequest->status->value;

        $serviceRequest->update(['status' => ServiceRequestStatus::Cancelled]);

        $activeAssignments = $serviceRequest->jobAssignments
            ->whereNotIn('status', [JobAssignmentStatus::Declined, JobAssignmentStatus::Completed]);
        $activeAssignment = $activeAssignments->firstWhere('is_primary', true) ?? $activeAssignments->first();

        // Partner pros are released first (call-out fee if they had arrived); open offers are withdrawn.
        app(PartnerOffers::class)->closeBooking($serviceRequest, cancelled: true);

        // The whole crew comes off a cancelled job.
        $activeAssignments->each->update(['status' => JobAssignmentStatus::Declined]);

        JobStatusHistory::create([
            'service_request_id' => $serviceRequest->id,
            'job_assignment_id' => $activeAssignment?->id,
            'changed_by_type' => 'customer',
            'changed_by_id' => $customer->id,
            'old_status' => $oldStatus,
            'new_status' => ServiceRequestStatus::Cancelled->value,
            'reason' => $reason ?: 'Cancelled by customer',
        ]);

        // Notifications go out after the response so cancelling never waits on FCM or the mail server.
        $helperIds = $activeAssignments->where('is_primary', false)->pluck('technician_id')->all();
        defer(fn () => $this->notify($serviceRequest, $activeAssignment?->provider_id ?? null, $activeAssignment?->technician_id, $reason, $helperIds));

        return $serviceRequest;
    }

    /**
     * @param  list<int>  $helperIds  crew helpers who were on the job
     */
    private function notify(ServiceRequest $serviceRequest, ?int $assignedProviderId, ?int $technicianId, ?string $reason, array $helperIds = []): void
    {
        $push = app(PushNotificationService::class);
        $recipients = array_filter([
            'provider' => $serviceRequest->target_provider_id ?? $assignedProviderId,
            'tech' => $technicianId,
        ]);
        foreach ($helperIds as $helperId) {
            $recipients['helper_'.$helperId] = $helperId;
        }

        foreach ($recipients as $role => $userId) {
            $push->send(
                userId: $userId,
                title: 'Booking Cancelled',
                body: "Booking #{$serviceRequest->request_number} was cancelled by the customer.",
                type: NotificationType::Booking->value,
                data: [
                    'type' => 'booking',
                    'booking_id' => (string) $serviceRequest->request_number,
                    'screen' => 'booking_details',
                ],
                eventId: $serviceRequest->request_number.'_cancelled_'.$role.'_'.now()->timestamp
            );
        }

        app(EmailNotificationService::class)->sendBookingCancelled($serviceRequest, 'customer', $reason);
    }
}
