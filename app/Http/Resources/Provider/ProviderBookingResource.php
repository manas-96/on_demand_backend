<?php

namespace App\Http\Resources\Provider;

use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A booking as the provider sees it in lists. `id` is the service request id used by every
 * /api/v1/provider/requests/{id} route; the provider's invitation is nested under `invitation`.
 * Load the provider's invitation as the `providerInvitation` relation and their assignment as `providerAssignment`.
 *
 * @mixin ServiceRequest
 */
class ProviderBookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $assignmentAllowed = $this->isTechnicianAssignmentAllowed();

        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'status' => $this->status?->value,
            'request_type' => $this->request_type?->value,
            'description' => $this->description,
            'address_line' => $this->address_line,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            // The person the technician meets on site (the booker, or someone they booked for).
            'is_for_other' => (bool) $this->is_for_other,
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'preferred_date' => $this->preferred_date?->format('Y-m-d'),
            'preferred_start_time' => $this->preferred_start_time,
            'preferred_end_time' => $this->preferred_end_time,
            'timezone' => $this->localTimezone(),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ] : null),
            'sub_category' => $this->whenLoaded('subCategory', fn () => $this->subCategory ? [
                'id' => $this->subCategory->id,
                'name' => $this->subCategory->name,
            ] : null),
            'service' => $this->whenLoaded('service', fn () => $this->service ? [
                'id' => $this->service->id,
                'name' => $this->service->name,
            ] : null),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
                'email' => $this->customer->email,
            ] : null),
            'invitation' => $this->whenLoaded('providerInvitation', fn () => $this->providerInvitation ? [
                'id' => $this->providerInvitation->id,
                'status' => $this->providerInvitation->status?->value,
                'sent_at' => $this->providerInvitation->sent_at?->toIso8601String(),
                'expires_at' => $this->providerInvitation->expires_at?->toIso8601String(),
            ] : null),
            'assignment' => $this->whenLoaded('providerAssignment', fn () => $this->providerAssignment ? [
                'id' => $this->providerAssignment->id,
                'status' => $this->providerAssignment->status?->value,
                'assigned_at' => $this->providerAssignment->assigned_at?->toIso8601String(),
                'technician' => $this->providerAssignment->technician ? [
                    'id' => $this->providerAssignment->technician->id,
                    'name' => $this->providerAssignment->technician->name,
                    'phone' => $this->providerAssignment->technician->phone,
                ] : null,
            ] : null),
            'can_assign_technician' => $assignmentAllowed,
            'assignment_unlock_date' => $assignmentAllowed ? null : $this->preferred_date?->format('Y-m-d'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
