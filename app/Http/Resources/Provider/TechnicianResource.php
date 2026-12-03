<?php

namespace App\Http\Resources\Provider;

use App\Models\TechnicianProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One technician of the provider's fleet. `id` is the technician profile id (used by toggle-status);
 * `user_id` is what assign-technician takes. `is_self` marks the provider's own profile ("I also do jobs").
 *
 * @mixin TechnicianProfile
 */
class TechnicianResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'is_self' => $this->user_id === $this->provider_id,
            'name' => $this->user?->name,
            'email' => $this->user?->email,
            'phone' => $this->user?->phone,
            'qualification' => $this->qualification,
            'is_active' => (bool) $this->is_active,
            'is_approved' => (bool) $this->is_approved,
            'duty_status' => $this->duty_status,
            'last_location_at' => $this->last_location_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
