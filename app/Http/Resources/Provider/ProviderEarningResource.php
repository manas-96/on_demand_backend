<?php

namespace App\Http\Resources\Provider;

use App\Models\ProviderEarning;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProviderEarning
 */
class ProviderEarningResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service_request_id' => $this->service_request_id,
            'request_number' => $this->serviceRequest?->request_number,
            'customer_name' => $this->serviceRequest?->customer?->name,
            'invoice_id' => $this->invoice_id,
            'invoice_number' => $this->invoice?->invoice_number,
            'gross_amount' => (float) $this->gross_amount,
            'platform_fee' => (float) $this->platform_fee,
            'net_amount' => (float) $this->net_amount,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
