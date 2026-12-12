<?php

namespace App\Http\Resources\Provider;

use App\Enums\PayoutStatus;
use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the provider's money history.
 *
 * @mixin LedgerEntry
 */
class LedgerEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = match (true) {
            $this->payout?->status === PayoutStatus::Paid => 'paid_out',
            $this->payout !== null => 'requested',
            $this->isPending() => 'pending',
            default => 'available',
        };

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'status' => $status,
            'available_at' => $this->available_at?->toIso8601String(),
            'payout_id' => $this->payout_id,
            'request_number' => $this->serviceRequest?->request_number,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
