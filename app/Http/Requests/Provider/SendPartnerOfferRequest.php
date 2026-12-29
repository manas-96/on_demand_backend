<?php

namespace App\Http\Requests\Provider;

use App\Models\JobPartnerOffer;
use App\Services\Provider\PartnerOffers;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A company offers a helper spot on a job to independent pros: who, for how much, and for how long.
 */
class SendPartnerOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isProvider() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pro_ids' => ['required', 'array', 'min:1', 'max:'.PartnerOffers::MAX_PROS_PER_OFFER],
            'pro_ids.*' => ['integer', 'distinct'],
            // Optional: pros can only be helpers. 'primary' passes here so PartnerOffers can explain the refusal.
            'role' => ['nullable', Rule::in([JobPartnerOffer::ROLE_PRIMARY, JobPartnerOffer::ROLE_HELPER])],
            'fee' => ['required', 'numeric', 'min:1', 'max:100000'],
            'callout_fee' => ['nullable', 'numeric', 'min:0', 'lte:fee'],
            'expires_in_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pro_ids.required' => 'Choose at least one pro.',
            'pro_ids.max' => 'Offer to at most '.PartnerOffers::MAX_PROS_PER_OFFER.' pros at a time.',
            'callout_fee.lte' => 'The call-out fee cannot be more than the job fee.',
        ];
    }

    /**
     * @return array{role?: ?string, fee: string, callout_fee: ?string, expires_in_hours: int, message: ?string}
     */
    public function terms(): array
    {
        return $this->safe()->only(['role', 'fee', 'callout_fee', 'expires_in_hours', 'message']);
    }
}
