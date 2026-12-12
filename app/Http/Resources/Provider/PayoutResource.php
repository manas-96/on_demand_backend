<?php

namespace App\Http\Resources\Provider;

use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A payout request as the provider sees it.
 *
 * @mixin Payout
 */
class PayoutResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'method' => $this->method->value,
            'method_label' => $this->method->label(),
            'requested_at' => $this->requested_at?->toIso8601String(),
            'paid_on' => $this->paid_on?->toDateString(),
            'reference' => $this->reference,
            'rejection_reason' => $this->rejection_reason,
        ];
    }
}
