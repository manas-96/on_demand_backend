<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role?->value,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'is_active' => $this->is_active,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'provider' => $this->when($this->isProvider(), fn () => [
                'company_name' => $this->providerProfile?->company_name,
                'provider_type' => $this->providerProfile?->provider_type?->value ?? 'company',
                'email_verified' => $this->hasVerifiedEmail(),
                'is_approved' => (bool) $this->providerProfile?->is_approved,
                'can_use_panel' => $this->hasVerifiedEmail() && (bool) $this->providerProfile?->is_approved,
                'can_do_jobs' => $this->canWorkJobs(),
            ]),
        ];
    }
}
