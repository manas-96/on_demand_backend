<?php

namespace App\Http\Resources\Provider;

use App\Enums\PartnerOfferStatus;
use App\Models\JobPartnerOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A partner offer, for the company that sent it or the pro who received it.
 * The job's address is shown to the pro only once they accepted.
 *
 * @mixin JobPartnerOffer
 */
class PartnerOfferResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $booking = $this->serviceRequest;
        $isPro = $request->user()?->id === $this->pro_id;
        $accepted = $this->status === PartnerOfferStatus::Accepted;

        return [
            'id' => $this->id,
            'role' => $this->role,
            'role_label' => $this->roleLabel(),
            'fee' => (float) $this->fee,
            'callout_fee' => (float) $this->callout_fee,
            'message' => $this->message,
            'status' => $this->displayStatus(),
            'status_label' => $this->displayStatusLabel(),
            'can_respond' => $isPro && $this->isOpen(),
            'can_withdraw' => ! $isPro && $this->isOpen(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'pro' => $this->whenLoaded('pro', fn () => ['id' => $this->pro->id, 'name' => $this->pro->name]),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name' => $this->company->providerProfile?->company_name ?? $this->company->name,
            ]),
            'job' => $booking ? [
                'id' => $booking->id,
                'request_number' => $booking->request_number,
                'category' => $booking->category?->name,
                'service' => $booking->service?->name ?? $booking->subCategory?->name,
                'description' => $booking->description,
                'preferred_date' => $booking->preferred_date?->toDateString(),
                'preferred_start_time' => $booking->preferred_start_time,
                'address_line' => ! $isPro || $accepted ? $booking->address_line : null,
                'status' => $booking->status?->value,
            ] : null,
        ];
    }
}
