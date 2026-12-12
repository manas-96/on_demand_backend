<?php

namespace App\Services\Booking;

use App\Enums\ServiceRequestStatus;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * A customer's review of a completed booking (app API and web portal). One review per booking;
 * submitting again updates it. It credits the booking's provider and technician.
 */
class BookingReviewService
{
    /**
     * @throws ValidationException when the booking isn't completed yet
     */
    public function submit(ServiceRequest $serviceRequest, User $customer, int $rating, ?string $comment): Review
    {
        if ($serviceRequest->status !== ServiceRequestStatus::Completed) {
            throw ValidationException::withMessages(['rating' => 'Reviews can only be submitted for completed service requests.']);
        }

        $assignment = $serviceRequest->jobAssignments()->primary()->oldest()->first();

        return Review::updateOrCreate(
            [
                'service_request_id' => $serviceRequest->id,
                'customer_id' => $customer->id,
            ],
            [
                'provider_id' => $serviceRequest->target_provider_id ?? $assignment?->provider_id ?? $customer->id,
                'technician_id' => $assignment?->technician_id,
                'rating' => $rating,
                'comment' => $comment,
            ]
        );
    }
}
